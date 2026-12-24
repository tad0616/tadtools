<?php

namespace XoopsModules\Tadtools\TadFiles;

use XoopsModules\Tadtools\TadFiles;

defined('XOOPS_ROOT_PATH') || exit('Restricted access');

/**
 * 產生給一般使用者觀看或下載的附件清單。
 */
final class DisplayRenderer
{
    public function __construct(private readonly Item $item)
    {
    }

    /**
     * @param array<int, FileRecord> $files
     * @param array<string, mixed>   $options Item::render() 的參數
     */
    public function render(DisplayMode $mode, array $files, array $options): string
    {
        $keyword = (string) $options['keyword'];
        if ($keyword !== '' && $options['onlyMatched']) {
            $files = array_filter($files, static fn (FileRecord $file): bool => mb_stripos($file->displayName((bool) $options['descriptionAsName']), $keyword) !== false);
        }
        if ($files === []) {
            return '';
        }

        if ($mode === DisplayMode::Text) {
            $lines = array_map(static fn (FileRecord $file): string => $file->displayName((bool) $options['descriptionAsName']) . ' : ' . $file->downloadUrl(), $files);

            return TadFiles::escape(implode(',', $lines));
        }

        $class  = 'tad-files-view-' . substr(md5($this->item->files->config->dirname . '|' . $this->item->name . '|' . (int) $options['slideshow']), 0, 8);
        $assets = Assets::load();
        if ($options['lightbox'] && $mode !== DisplayMode::Url) {
            $assets .= Assets::lightbox(".{$class}", (int) $options['slideshow']);
        }

        $rows  = [];
        $index = 0;
        foreach ($files as $file) {
            $rows[] = $this->row($file, ++$index, count($files), $options, $mode);
        }

        return $assets . Assets::template('display.tpl', [
            'mode'         => $mode->value,
            'files'        => $rows,
            'link_class'   => $class,
            'gallery'      => $this->item->gallery(),
            'target'       => (string) $options['target'],
            'class'        => (string) $options['class'],
            'described_by' => (string) $options['describedBy'],
            'item_style'   => (string) $options['itemStyle'],
            'thumb_style'  => (string) $options['thumbStyle'],
            'show_counter' => (bool) $options['counter'],
            'style'        => $mode === DisplayMode::Thumb
                ? sprintf('--tf-width:%dpx;--tf-height:%dpx;--tf-fit:%s', max(24, (int) $options['width']), max(24, (int) $options['height']), $options['fit'])
                : ($mode === DisplayMode::Filename ? '--tf-font-size:' . $options['fontSize'] : ''),
        ]);
    }

    /**
     * @param array<string, mixed> $options
     * @return array<string, mixed>
     */
    private function row(FileRecord $file, int $index, int $total, array $options, DisplayMode $mode): array
    {
        $name  = $file->displayName((bool) $options['descriptionAsName']);
        $label = $file->description !== '' && $mode !== DisplayMode::Filename ? $file->description : $name;
        $text  = $options['description'] ? "{$index}) {$label}" : '';
        if ($options['numbered']) {
            $label = sprintf(_TADFILES_FIGURE_OF, $options['itemTitle'], $index, $total);
            if ($index === 1) {
                $label .= sprintf(_TADFILES_ALBUM_OF, $options['albumTitle'], $total);
            }
            $text = $options['description'] ? sprintf(_TADFILES_FIGURE, $index) : '';
        }

        // 檔名清單只有圖片使用燈箱。不用燈箱時，圖片連到原圖，PDF 連到下載網址（在瀏覽器開啟），其他檔案直接下載
        $type     = $file->lightboxType();
        $lightbox = $options['lightbox'] && $type !== '' && ($mode !== DisplayMode::Filename || $file->isImage());
        $view     = match (true) {
            $lightbox                                   => $file->viewUrl(),
            $file->isImage()                            => $file->url(),
            $type !== '' && $file->extension() === 'pdf' => $file->downloadUrl(),
            default                                     => '',
        };

        return [
            'name'      => $name,
            'name_html' => self::highlight($name, (string) $options['keyword']),
            'text'      => $text,
            'title'     => $label . ($options['showPath'] && $file->isImage() ? "（{$file->url()}）" : ''),
            'label'     => sprintf($view !== '' ? _TADFILES_VIEW_ONE : _TADFILES_DOWNLOAD_ONE, $label),
            'alt'       => $label,
            'ext'       => $file->extension(),
            'is_image'  => $file->isImage(),
            'image'     => $file->isImage() && $options['fullImage'] ? $file->url() : $file->thumbUrl(),
            'icon'      => $file->iconUrl(),
            'counter'   => sprintf(_TADFILES_COUNTER, $file->counter),
            'view'      => $view,
            'type'      => $type === 'iframe' ? 'external' : 'image',
            'lightbox'  => $lightbox,
            'download'  => $file->downloadUrl(true),
            'link'      => $file->downloadUrl(),
        ];
    }

    /**
     * 跳脫文字並標示關鍵字。
     */
    public static function highlight(string $text, string $keyword): string
    {
        if ($keyword === '') {
            return TadFiles::escape($text);
        }
        $parts = preg_split('/(' . preg_quote($keyword, '/') . ')/iu', $text, -1, PREG_SPLIT_DELIM_CAPTURE) ?: [$text];

        return implode('', array_map(
            static fn (string $part, int $i): string => $i % 2 ? '<span class="keyword">' . TadFiles::escape($part) . '</span>' : TadFiles::escape($part),
            $parts,
            array_keys($parts)
        ));
    }
}
