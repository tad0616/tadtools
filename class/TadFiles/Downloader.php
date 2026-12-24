<?php

namespace XoopsModules\Tadtools\TadFiles;

defined('XOOPS_ROOT_PATH') || exit('Restricted access');

/**
 * 將實體檔直接輸出給瀏覽器，支援續傳與影音拖曳（HTTP Range）。
 */
final class Downloader
{
    /** 可在瀏覽器內開啟的格式；其他（含 svg、html）一律以附件下載，避免上傳的內容在本站網址下被執行 */
    private const INLINE_TYPES = [
        'pdf'  => 'application/pdf',
        'mp4'  => 'video/mp4',
        'm4v'  => 'video/mp4',
        'webm' => 'video/webm',
        'ogv'  => 'video/ogg',
        'mp3'  => 'audio/mpeg',
        'm4a'  => 'audio/mp4',
        'wav'  => 'audio/wav',
        'ogg'  => 'audio/ogg',
        'oga'  => 'audio/ogg',
        'jpg'  => 'image/jpeg',
        'jpeg' => 'image/jpeg',
        'png'  => 'image/png',
        'gif'  => 'image/gif',
        'webp' => 'image/webp',
        'bmp'  => 'image/bmp',
        'txt'  => 'text/plain',
    ];

    public static function canInline(string $extension): bool
    {
        return isset(self::INLINE_TYPES[strtolower($extension)]);
    }

    /**
     * 是否要累計下載次數：HEAD 請求與續傳的後續片段不重複計算。
     */
    public static function isFirstRequest(): bool
    {
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'HEAD') {
            return false;
        }
        $range = trim((string) ($_SERVER['HTTP_RANGE'] ?? ''));

        return $range === '' || str_starts_with($range, 'bytes=0-');
    }

    /**
     * 輸出檔案後結束程式。
     *
     * @param string $path   實體路徑，必須先確認存在
     * @param string $name   下載時顯示的檔名
     * @param string $mime   以附件下載時的內容格式
     * @param bool   $inline 允許在瀏覽器內開啟（僅限 INLINE_TYPES 的格式）
     */
    public static function send(string $path, string $name, string $mime = 'application/octet-stream', bool $inline = false): never
    {
        $size   = (int) filesize($path);
        $mtime  = (int) filemtime($path);
        $etag   = sprintf('"%x-%x"', $mtime, $size);
        $ext    = Storage::extension($name);
        $inline = $inline && self::canInline($ext);
        if ($inline) {
            $mime = self::INLINE_TYPES[$ext];
        } elseif (!preg_match('#^[\w.+-]+/[\w.+-]+$#', $mime)) {
            $mime = 'application/octet-stream';
        }

        $handle = fopen($path, 'rb');
        if ($handle === false) {
            throw new TadFilesException(_TUF_FILE_DOES_NOT_EXIST, TadFilesException::NOT_FOUND);
        }
        if ($mime === 'text/plain' && self::isUtf8($handle)) {
            $mime .= '; charset=UTF-8';
        }

        self::prepareOutput();
        header('Content-Type: ' . $mime);
        header('Content-Disposition: ' . self::disposition($name, $inline));
        header('X-Content-Type-Options: nosniff');
        header('Cache-Control: private, no-cache');
        header('Accept-Ranges: bytes');
        header('Last-Modified: ' . gmdate('D, d M Y H:i:s', $mtime) . ' GMT');
        header('ETag: ' . $etag);

        $range = self::requestedRange($size, $etag, $mtime);
        if ($range === null) {
            header($_SERVER['SERVER_PROTOCOL'] . ' 416 Range Not Satisfiable', true, 416);
            header("Content-Range: bytes */{$size}");
            exit;
        }

        [$start, $length, $partial] = $range;
        if ($partial) {
            header($_SERVER['SERVER_PROTOCOL'] . ' 206 Partial Content', true, 206);
            header(sprintf('Content-Range: bytes %d-%d/%d', $start, $start + $length - 1, $size));
        } else {
            header($_SERVER['SERVER_PROTOCOL'] . ' 200 OK', true, 200);
        }
        header('Content-Length: ' . $length);

        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'HEAD') {
            fseek($handle, $start);
            while ($length > 0 && !feof($handle) && !connection_aborted()) {
                $chunk = (string) fread($handle, min(65536, $length));
                echo $chunk;
                flush();
                $length -= strlen($chunk);
            }
        }
        fclose($handle);
        exit;
    }

    /**
     * 釋放 session 鎖定、關閉緩衝與壓縮，讓大檔可以邊讀邊送，也不會卡住同一使用者的其他頁面。
     */
    private static function prepareOutput(): void
    {
        if (isset($GLOBALS['xoopsLogger']) && is_object($GLOBALS['xoopsLogger'])) {
            $GLOBALS['xoopsLogger']->activated = false;
        }
        if (session_status() === PHP_SESSION_ACTIVE) {
            session_write_close();
        }
        set_time_limit(0);
        ini_set('zlib.output_compression', '0');
        // 避免 PHP 自動替文字檔加上 UTF-8，Big5 的舊檔案才不會變成亂碼
        ini_set('default_charset', '');
        while (ob_get_level() > 0 && ob_end_clean()) {
            continue;
        }
        header_remove('Pragma');
        header_remove('Expires');
    }

    /**
     * 檔案開頭的內容是否為 UTF-8。瀏覽器不會自動判斷出 UTF-8，要由標頭標明；其他編碼則交給瀏覽器判斷。
     *
     * @param resource $handle 已開啟的檔案
     */
    private static function isUtf8($handle): bool
    {
        $sample = (string) fread($handle, 65536);
        if (!feof($handle)) {
            // 取樣可能切在字元中間，去掉最後一個多位元組字元再判斷
            $sample = (string) preg_replace('/[\xC0-\xFF][\x80-\xBF]*$/D', '', $sample);
        }
        rewind($handle);

        return mb_check_encoding($sample, 'UTF-8');
    }

    /**
     * 中文檔名用 filename* 傳送，另附純 ASCII 檔名給不支援的程式。
     */
    private static function disposition(string $name, bool $inline): string
    {
        $name  = trim((string) preg_replace('/[\x00-\x1f\x7f\/\\\\|?"*:<>]/', '', $name));
        $name  = $name === '' ? 'download' : $name;
        $ascii = (string) preg_replace('/[^\x20-\x7e]+/', '_', $name);

        return ($inline ? 'inline' : 'attachment') . '; filename="' . str_replace('%', '_', $ascii) . "\"; filename*=UTF-8''" . rawurlencode($name);
    }

    /**
     * @return array{0: int, 1: int, 2: bool}|null 起點、長度、是否為部分內容；範圍無效時為 null
     */
    private static function requestedRange(int $size, string $etag, int $mtime): ?array
    {
        $header  = trim((string) ($_SERVER['HTTP_RANGE'] ?? ''));
        $ifRange = trim((string) ($_SERVER['HTTP_IF_RANGE'] ?? ''));
        $changed = $ifRange !== '' && $ifRange !== $etag && strtotime($ifRange) !== $mtime;
        if ($changed || !preg_match('/^bytes=(\d*)-(\d*)$/', $header, $match) || $match[1] . $match[2] === '') {
            return [0, $size, false];
        }

        if ($match[1] === '') {
            $start = max(0, $size - (int) $match[2]);
            $end   = $size - 1;
        } else {
            $start = (int) $match[1];
            $end   = $match[2] === '' ? $size - 1 : min($size - 1, (int) $match[2]);
        }

        return $start > $end ? null : [$start, $end - $start + 1, true];
    }
}
