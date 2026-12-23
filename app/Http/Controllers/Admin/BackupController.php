<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\Backup\BackupService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Throwable;

class BackupController extends Controller
{
    public function index(BackupService $backup): View
    {
        return view('admin.pages.settings.backup', [
            'summary' => $backup->summary(),
        ]);
    }

    public function download(Request $request, BackupService $backup): BinaryFileResponse
    {
        try {
            $result = $backup->build($request->user()?->email);
        } catch (Throwable $e) {
            Log::error('Backup failed', ['error' => $e->getMessage()]);

            abort(500, 'تعذر إنشاء النسخة الاحتياطية / The backup could not be created.');
        }

        return response()
            ->download($result['path'], $result['filename'], ['Content-Type' => 'application/zip'])
            ->deleteFileAfterSend(true);
    }
}
