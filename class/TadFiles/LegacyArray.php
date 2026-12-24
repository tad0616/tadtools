<?php

namespace XoopsModules\Tadtools\TadFiles;

use XoopsModules\Tadtools\TadFiles;

defined('XOOPS_ROOT_PATH') || exit('Restricted access');

/**
 * 組出與 TadUpFiles 相同鍵名的陣列，讓使用這些鍵名的樣板可以先不修改。
 *
 * 純文字、路徑與網址欄位和舊類別相同；含 HTML 的欄位（link、url 等）外觀相同，
 * 但下載改用按鈕與 tad_files.js，不再需要全域的 downloadFile() 函式。
 */
final class LegacyArray
{
    /**
     * 對應 get_file()。
     *
     * @param array<int, FileRecord> $files
     * @return array<int, array<string, mixed>>
     */
    public static function fromFiles(array $files, bool $descriptionAsName, string $keyword, bool $onlyMatched, string $target, bool $keyById, bool $showPath): array
    {
        self::loadAssets($files);
        $result = [];
        foreach ($files as $file) {
            $name    = $descriptionAsName && $file->description !== '' ? $file->description : $file->originalName;
            $matched = $keyword !== '' && mb_strpos($name, $keyword) !== false;
            if ($keyword !== '' && !$matched && $onlyMatched) {
                continue;
            }
            $item = self::fromFile($file, $name, $matched ? $keyword : '', $target, $showPath);
            if ($keyById) {
                $result[$file->id] = $item;
            } else {
                $result[] = $item;
            }
        }

        return $result;
    }

    /** @return array<string, mixed> */
    private static function fromFile(FileRecord $file, string $name, string $keyword, string $target, bool $showPath): array
    {
        $url      = $file->downloadUrl();
        $h_url    = TadFiles::escape($url);
        $h_name   = DisplayRenderer::highlight($name, $keyword);
        $h_desc   = TadFiles::escape($file->description);
        $group    = TadFiles::escape("fancybox_{$file->itemName} fancybox_{$file->itemName}{$file->itemSn}");

        $item = self::basic($file) + [
            // 標示關鍵字時是跳脫過的 HTML，樣板直接輸出；其他情況是純文字，樣板要自行跳脫
            'show_file_name'     => $keyword === '' ? $name : $h_name,
            'hash_filename'      => $file->hashName,
            'upload_date'        => $file->uploadedAt,
            'uid'                => $file->uid,
            'ext'                => Storage::extension($file->originalName),
            'uid_name'           => TadFiles::escape($file->uploaderName()),
            'tag'                => $file->tag,
            'original_file_path' => $file->url(),
            'physical_file_path' => $file->path(),
            'full_dl_url'        => $url,
            'text_link'          => "{$name} : {$url}",
            'html_link'          => "{$h_name} : <a href=\"{$h_url}\">{$h_url}</a>",
        ];

        if ($file->isImage()) {
            $image  = TadFiles::escape($file->url());
            $thumb  = TadFiles::escape($file->thumbUrl());
            $rel    = $file->is360() ? "data-fancybox-type='iframe'" : "rel='f" . TadFiles::escape($file->itemName) . "'";
            $class  = trim($group . ' ' . TadFiles::escape($file->tag));
            $dlPath = $showPath ? "({$h_url})" : '';
            $path   = $showPath ? "({$image})" : '';

            return $item + [
                'link'      => "<a href='{$h_url}' title='{$h_desc}{$dlPath}' {$rel} class='{$class}'><img src='{$image}' alt='{$h_desc}' title='{$h_desc}'></a>",
                'path'      => $file->url(),
                'url'       => "<a href='{$image}' title='{$h_desc}{$path}' {$rel} class='{$class}'>{$h_name}</a>",
                'tb_link'   => "<a href='{$h_url}' title='{$h_desc}{$dlPath}' {$rel} class='{$class}'><img src='{$thumb}' alt='{$h_desc}' title='{$h_desc}'></a>",
                'tb_path'   => $file->thumbUrl(),
                'tb_url'    => "<a href='{$h_url}' title='{$h_desc}{$dlPath}' {$rel} class='{$class}'>{$h_desc}</a>",
                'thumb_pic' => $file->thumbUrl(),
            ];
        }

        // PDF 可直接觀看時使用連結，其他檔案使用下載按鈕，避免下載網址成為頁面上的連結
        $inline = $file->extension() === 'pdf' && $file->lightboxType() !== '';
        $path   = $inline || !Assets::hasTheme() ? $url : 'javascript:void(0)';

        return $item + [
            'thumb_pic' => $file->iconUrl(),
            'url'       => $inline
                ? "<a href='{$h_url}' class='pdf {$group}' title='{$h_desc}' rel='f" . TadFiles::escape($file->itemName) . "' data-fancybox-type='iframe'>{$h_name}</a>"
                : self::downloadButton($file, $h_name, $h_desc),
            'link'      => $inline
                ? "<a href='{$h_url}' class='pdf' target='" . TadFiles::escape($target) . "' title='" . TadFiles::escape(sprintf(_TADFILES_VIEW_ONE, $name)) . "'>{$h_name}</a>"
                : self::downloadButton($file, $h_name, TadFiles::escape(sprintf(_TADFILES_DOWNLOAD_ONE, $name))),
            'path'      => $path,
            'dl_url'    => $path,
        ];
    }

    /**
     * 對應 get_file_for_smarty()。
     *
     * @param array<int, FileRecord> $files
     * @return list<array<string, mixed>>
     */
    public static function forSmarty(array $files): array
    {
        self::loadAssets($files);
        $result = [];
        foreach ($files as $file) {
            $url    = $file->downloadUrl();
            $h_url  = TadFiles::escape($url);
            $h_desc = TadFiles::escape($file->description);
            $h_name = TadFiles::escape($file->originalName);
            if ($file->isImage()) {
                $image    = TadFiles::escape($file->url());
                $thumb    = TadFiles::escape($file->thumbUrl());
                $result[] = self::basic($file) + [
                    'link'    => "<a href='{$h_url}' title='{$h_desc}' rel='lytebox'><img src='{$image}' alt='{$h_desc}' title='{$h_desc}'></a>",
                    'path'    => $file->url(),
                    'url'     => "<a href='{$h_url}' title='{$h_desc}' target='_blank'>{$h_desc}</a>",
                    'tb_link' => "<a href='{$h_url}' title='{$h_desc}' rel='lytebox'><img src='{$thumb}' alt='{$h_desc}' title='{$h_desc}'></a>",
                    'tb_path' => $file->thumbUrl(),
                    'tb_url'  => "<a href='{$h_url}' title='{$h_desc}' rel='lytebox'>{$h_desc}</a>",
                ];
            } else {
                $result[] = self::basic($file) + ['link' => self::downloadButton($file, $h_name, $h_desc), 'path' => $url];
            }
        }

        return $result;
    }

    /** @return array<string, mixed> */
    private static function basic(FileRecord $file): array
    {
        return [
            'files_sn'          => $file->id,
            'kind'              => $file->kind,
            'sort'              => $file->sort,
            'file_name'         => $file->fileName,
            'file_type'         => $file->mimeType,
            'file_size'         => $file->size,
            'counter'           => $file->counter,
            'description'       => $file->description,
            'original_filename' => $file->originalName,
        ];
    }

    /**
     * 下載按鈕；沒有佈景物件時無法確定腳本已載入，改用一般連結。
     */
    private static function downloadButton(FileRecord $file, string $htmlName, string $htmlTitle): string
    {
        $url = TadFiles::escape($file->downloadUrl(true));
        if (!Assets::hasTheme()) {
            return "<a href='{$url}' class='" . TadFiles::escape($file->extension()) . "' title='{$htmlTitle}'>{$htmlName}</a>";
        }

        return "<button type='button' class='tad-files-link " . TadFiles::escape($file->extension()) . "' data-tf-download='{$url}' title='{$htmlTitle}'>{$htmlName}</button>";
    }

    /** @param array<int, FileRecord> $files */
    private static function loadAssets(array $files): void
    {
        if ($files !== [] && Assets::hasTheme()) {
            Assets::load();
        }
    }
}
