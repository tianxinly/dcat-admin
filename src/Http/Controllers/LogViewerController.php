<?php

namespace Dcat\Admin\Http\Controllers;

use Dcat\Admin\Layout\Content;
use Dcat\Admin\LogViewer\LogViewer;

class LogViewerController extends AdminController
{
    public function title()
    {
        return trans('log_viewer.system_log');
    }

    /**
     * @param Content  $content
     * @return Content
     */
    public function index(Content $content): Content
    {
        if (! config('admin.log_viewer.enable', true)) {
            abort(404);
        }

        $request = request();
        $file = $request->route('file');

        try {
            $viewer = new LogViewer($file);
        } catch (\Throwable $e) {
            if ($file) {
                abort(404);
            }

            $viewer = new LogViewer();
        }

        $offset = (int) $request->get('offset');

        $logs = $viewer->fetch($offset);
        $logFiles = $viewer->getLogFiles();

        $filePath = $viewer->getFilePath();
        $updatedAt = $viewer->getFileUpdatedAt();

        return $content
            ->header($this->title())
            ->description($filePath ?: '-')
            ->body(view('admin::log-viewer.index', [
                'logs' => $logs,
                'logFiles' => $logFiles,
                'fileName' => $viewer->file,
                'end' => $viewer->getFileSize(),
                'tailPath' => $viewer->file ? admin_route('log-viewer.tail', ['file' => $viewer->file]) : null,
                'prevUrl' => $viewer->getPrevPageUrl(),
                'nextUrl' => $viewer->getNextPageUrl(),
                'filePath' => $filePath,
                'size' => static::bytesToHuman($viewer->getFileSize()),
                'updatedAt' => $updatedAt ? date('Y-m-d H:i:s', $updatedAt) : '-',
            ]));
    }

    public function tail($file, Request $request)
    {
        if (! config('admin.log_viewer.enable', true)) {
            abort(404);
        }

        $offset = (int) $request->get('offset');

        try {
            $viewer = new LogViewer($file);
        } catch (\Throwable $e) {
            abort(404);
        }

        [$pos, $logs] = $viewer->tail($offset);

        return compact('pos', 'logs');
    }

    protected static function bytesToHuman($bytes)
    {
        $units = ['B', 'KB', 'MB', 'GB', 'TB', 'PB'];

        for ($i = 0; $bytes > 1024; $i++) {
            $bytes /= 1024;
        }

        return round($bytes, 2).' '.$units[$i];
    }
}
