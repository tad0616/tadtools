<?php

namespace XoopsModules\Tadtools\TadFiles;

use Xmf\Request;

defined('XOOPS_ROOT_PATH') || exit('Restricted access');

/**
 * 處理上傳表單送出的內容。
 */
final class FormHandler
{
    public function __construct(private readonly Item $item)
    {
    }

    public function save(string $field, StoreOptions $options): SaveResult
    {
        $files = $this->item->files;
        if (!Access::isLoggedIn() && !$files->config->guests) {
            throw new TadFilesException(_TADFILES_ERR_LOGIN, TadFilesException::NEED_LOGIN);
        }

        $this->saveDescriptions($field);
        $deleted = $this->deleteChecked('del_file');

        $uploader = new Uploader($files);
        $item     = $this->item;
        $saved    = $errors = [];
        foreach (self::uploadedFiles($field) as $file) {
            try {
                $record             = $uploader->store($item, $file, $options);
                $saved[$record->id] = $record;
                // 取代與指定排序都只適用於第一個檔案，其餘視為新增
                $options = $options->forNextFile();
                $item    = $item->withoutSort();
                if ($files->config->groupPermission) {
                    $files->repository->setGroups($record->id, (array) (Request::getArray('dl_group')['new'] ?? []));
                }
            } catch (TadFilesException $e) {
                $errors[] = $e->getMessage();
            }
        }

        $result = new SaveResult($saved, $deleted, $errors);
        if ($errors !== []) {
            throw new UploadException($result);
        }

        return $result;
    }

    public function deleteChecked(string $field): DeleteResult
    {
        $ids = array_filter(array_map('intval', array_filter(Request::getArray($field), is_scalar(...))));

        return $ids === [] ? new DeleteResult() : $this->item->delete($ids);
    }

    /**
     * 更新說明與下載群組。編號來自表單，只處理屬於此項目的檔案。
     */
    private function saveDescriptions(string $field): void
    {
        $descriptions = array_filter(Request::getArray("{$field}_save_description"), is_scalar(...));
        if ($descriptions === []) {
            return;
        }

        $files  = $this->item->files;
        $groups = Request::getArray('dl_group');
        foreach ($files->repository->findMany(array_keys($descriptions)) as $row) {
            if (!$this->item->owns($row)) {
                continue;
            }
            $id = (int) $row['files_sn'];
            if ((string) $descriptions[$id] !== (string) $row['description']) {
                $files->repository->update($id, ['description' => (string) $descriptions[$id]]);
            }
            if ($files->config->groupPermission) {
                $files->repository->setGroups($id, (array) ($groups[$id] ?? []));
            }
        }
    }

    /**
     * 將 $_FILES[$field] 整理成單一檔案的清單，略過沒有選檔的欄位。單檔欄位（沒有 []）也適用。
     *
     * @return list<array{name: string, tmp_name: string, type: string, size: int, error: int}>
     */
    public static function uploadedFiles(string $field): array
    {
        $input = $_FILES[$field] ?? null;
        if (!is_array($input) || !isset($input['name'])) {
            return [];
        }

        $files = [];
        foreach ((array) $input['name'] as $key => $name) {
            $file = ['name' => $name];
            foreach (['tmp_name', 'type', 'size', 'error'] as $part) {
                $file[$part] = is_array($input[$part] ?? null) ? ($input[$part][$key] ?? null) : ($input[$part] ?? null);
            }
            if (is_string($file['name']) && is_string($file['tmp_name']) && (int) $file['error'] !== UPLOAD_ERR_NO_FILE) {
                $files[] = ['type' => (string) $file['type'], 'size' => (int) $file['size'], 'error' => (int) $file['error']] + $file;
            }
        }

        return $files;
    }
}
