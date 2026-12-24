<?php

namespace XoopsModules\Tadtools\TadFiles;

defined('XOOPS_ROOT_PATH') || exit('Restricted access');

/**
 * 產生上傳欄位與既有檔案的編輯清單。
 */
final class FormRenderer
{
    public function __construct(private readonly Item $item)
    {
    }

    public function form(
        string $field,
        EditMode $edit,
        int $maxFiles,
        string $accept,
        bool $required,
        float $maxSize,
        bool $thumbs,
        bool $names,
        bool $hint,
        bool $reload,
        string $id,
    ): string {
        $files = $this->item->files;
        $list  = $this->editList($field, $edit, $thumbs, $names, $hint, $reload);

        return Assets::load() . Assets::template('form.tpl', [
            'field'    => $field,
            'id'       => $id,
            'multiple' => $maxFiles !== 1,
            'accept'   => $accept,
            'required' => $required && $this->item->count() === 0,
            'rules'    => self::json([
                'required' => $required,
                'maxFiles' => $maxFiles,
                'maxSize'  => $maxSize,
                'tooLarge' => _TADFILES_JS_TOO_LARGE,
                'tooMany'  => _TADFILES_JS_TOO_MANY,
            ]),
            'groups'   => $files->config->groupPermission ? self::groupOptions($files->repository->groups(), []) : [],
            'list'     => $list,
        ]);
    }

    /** @param array<int|string>|null $only */
    public function editList(
        string $field,
        EditMode $mode,
        bool $thumbs,
        bool $names,
        bool $hint,
        bool $reload,
        ?array $only = null,
        string $nameBy = 'original_filename',
    ): string {
        if ($mode === EditMode::None) {
            return '';
        }
        $records = $this->item->files(only: $only);
        if ($records === []) {
            return '';
        }

        // tad_files.php 使用本站資料庫，外部資料庫的附件只能觀看，不提供刪除與排序
        $files    = $this->item->files;
        $editable = $files->config->connection === null;
        $key      = $editable ? SessionAcl::grant($this->item, array_keys($records)) : '';
        $groups   = $files->config->groupPermission && $mode === EditMode::Full ? $files->repository->groups() : [];

        $rows  = [];
        $total = count($records);
        foreach ($records as $file) {
            $name   = $file->displayName($nameBy === 'description');
            $rows[] = [
                'id'          => $file->id,
                'name'        => $name,
                'description' => $file->description,
                'is_image'    => $file->isImage(),
                'thumb'       => $file->thumbUrl(),
                'view'        => $file->isImage() ? $file->viewUrl() : '',
                'view_type'   => $file->lightboxType() === 'iframe' ? 'external' : 'image',
                'download'    => $editable ? self::endpoint() . "?op=download&key={$key}&files_sn={$file->id}" : $file->downloadUrl(true),
                'note'        => $mode === EditMode::Full ? self::note($file) : '',
                'groups'      => $groups !== [] ? self::groupOptions($groups, $files->repository->groupsOf($file->id)) : [],
                'first'       => $rows === [],
                'last'        => count($rows) === $total - 1,
                'rotatable'   => $editable && $file->isImage() && !$file->is360() && $file->exists(),
                'label'       => [
                    'view'     => sprintf(_TADFILES_VIEW_ONE, $name),
                    'download' => sprintf(_TADFILES_DOWNLOAD_ONE, $name),
                    'delete'   => sprintf(_TADFILES_DELETE_ONE, $name),
                    'up'       => sprintf(_TADFILES_MOVE_UP, $name),
                    'down'     => sprintf(_TADFILES_MOVE_DOWN, $name),
                    'left'     => sprintf(_TADFILES_ROTATE_LEFT, $name),
                    'right'    => sprintf(_TADFILES_ROTATE_RIGHT, $name),
                    'desc'     => sprintf(_TADFILES_DESC_OF, $name),
                ],
            ];
        }

        $assets = Assets::load($editable) . Assets::lightbox('.tad-files-preview', 0, '1200', '800');

        return $assets . Assets::template('edit_list.tpl', [
            'field'    => $field,
            'mode'     => $mode->value,
            'files'    => $rows,
            'thumbs'   => $thumbs && $mode !== EditMode::List,
            'names'    => $names,
            'hint'     => $hint && $editable && $total > 1,
            'editable' => $editable,
            'sortable' => $editable && $total > 1,
            'gallery'  => $this->item->gallery(),
            'config'   => $editable ? self::json([
                'key'      => $key,
                'token'    => self::token(),
                'endpoint' => self::endpoint(),
                'reload'   => $reload,
                'text'     => [
                    'confirmTitle' => _TAD_DEL_CONFIRM_TITLE,
                    'confirm'      => _TAD_DEL_CONFIRM_BTN,
                    'cancel'       => _TAD_CANCEL,
                    'errorTitle'   => _TADFILES_JS_ERROR,
                    'failed'       => _TADFILES_JS_FAILED,
                    'deleted'      => _TADFILES_JS_DELETED,
                    'moved'        => _TADFILES_JS_MOVED,
                    'rotated'      => _TADFILES_JS_ROTATED,
                ],
            ]) : '',
        ]);
    }

    /**
     * @param array<int, string> $groups
     * @param list<int>          $checked
     * @return list<array{id: int, name: string, checked: bool}>
     */
    private static function groupOptions(array $groups, array $checked): array
    {
        $options = [];
        foreach ($groups as $id => $name) {
            $options[] = ['id' => (int) $id, 'name' => (string) $name, 'checked' => in_array((int) $id, $checked, true)];
        }

        return $options;
    }

    /**
     * 檔案的補充資訊：圖片尺寸、大小、上傳者。
     */
    public static function note(FileRecord $file): string
    {
        $parts = [];
        if ($file->isImage() && $file->exists() && ($size = @getimagesize($file->path()))) {
            $parts[] = "{$size[0]} × {$size[1]}";
        }
        $parts[] = $file->sizeText();
        if ($file->uid > 0) {
            $parts[] = sprintf(_TADFILES_UPLOADED_BY, $file->uploaderName());
        }

        return implode('・', $parts);
    }

    /**
     * 同一頁的附件清單共用一個 token；驗證時不作廢，可連續操作。
     */
    private static function token(): string
    {
        static $token = null;

        return $token ??= (string) $GLOBALS['xoopsSecurity']->createToken();
    }

    /**
     * 使用同源路徑，避免網址與 XOOPS_URL 的 http/https 或 www 不同時沒有帶到登入資訊。
     */
    private static function endpoint(): string
    {
        return rtrim((string) parse_url(XOOPS_URL, PHP_URL_PATH), '/') . '/modules/tadtools/tad_files.php';
    }

    /** @param array<string, mixed> $value */
    private static function json(array $value): string
    {
        return (string) json_encode($value, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }
}
