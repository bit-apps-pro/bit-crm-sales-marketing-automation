<?php

namespace BitApps\Crm\HTTP\Controllers;

use BitApps\Crm\Deps\BitApps\WPKit\Http\Response;
use BitApps\Crm\Helpers\FileHandler;
use BitApps\Crm\HTTP\Requests\ImportExport\DestroyRequest;
use BitApps\Crm\HTTP\Requests\ImportExport\DownloadRequest;
use BitApps\Crm\HTTP\Requests\ImportExport\IndexRequest;
use BitApps\Crm\Model\ImportExportList;
use Throwable;

final class ImportExportListController
{
    private const DEFAULT_PER_PAGE = 10;

    public function index(IndexRequest $request)
    {
        $validated = $request->validated();
        $module = $validated['module'] ?? null;
        $page = $validated['page'] ?? 1;
        $perPage = $validated['perPage'] ?? self::DEFAULT_PER_PAGE;

        $importExportQuery = ImportExportList::where('type', $validated['type'])
            ->when(
                $module,
                function ($query) use ($module) {
                    $query->where('module', $module);
                }
            )
            ->orderBy('id')->desc();

        try {
            $result = $importExportQuery->paginate($page, $perPage);

            return Response::success($result);
        } catch (Throwable $th) {
            return Response::error(__('Something went wrong! Failed to fetch result!', 'bit-crm-sales-marketing-automation'));
        }
    }

    /**
     * Streams a finished export. The exports directory denies web access, so
     * this logged-in route is the only way to fetch the file.
     */
    public function download(DownloadRequest $request)
    {
        $validated = $request->validated();

        $export = ImportExportList::findOne(['id' => $validated['id'], 'type' => ImportExportList::EXPORT, 'module' => $validated['module']]);
        $path = $export ? FileHandler::getAbsoluteUploadPath((string) $export->file_path) : '';
        $exportDir = realpath(FileHandler::getAbsoluteUploadPath(ImportExportList::EXPORT_DIR));

        if (!$path || !$exportDir || !FileHandler::isValidPath($path) || strpos(realpath($path), $exportDir . DIRECTORY_SEPARATOR) !== 0) {
            status_header(404);

            exit;
        }

        $fileName = sanitize_file_name($export->process_id . '.csv');

        nocache_headers();
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="' . $fileName . '"');
        header('Content-Length: ' . filesize($path));
        header('X-Content-Type-Options: nosniff');

        // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_readfile -- streaming a private file
        readfile($path);

        exit;
    }

    public function destroy(DestroyRequest $request)
    {
        $validated = $request->validated();

        $importExport = new ImportExportList($validated['id']);

        if (!$importExport->exists()) {
            return Response::error(__('Record not found!', 'bit-crm-sales-marketing-automation'));
        }

        $data = $importExport->getAttributes();

        // An import's CSV is only removed when the import finishes, so one that stopped part way keeps it until now.
        $absoluteFilePath = FileHandler::getAbsoluteUploadPath($data['file_path']);

        try {
            $importExport->delete();
            if (FileHandler::isValidPath($absoluteFilePath)) {
                wp_delete_file($absoluteFilePath);
            }
        } catch (Throwable $th) {
            return Response::error(__('Failed to delete data!', 'bit-crm-sales-marketing-automation'));
        }

        return Response::success(__('Record deleted successfully', 'bit-crm-sales-marketing-automation'));
    }
}
