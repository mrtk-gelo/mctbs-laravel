<?php

namespace App\Http\Controllers\Accadmin;

use App\Http\Controllers\Controller;
use App\Services\DatabaseBackupService;
use App\Services\StorageVolumeArchiveService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;
use RuntimeException;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class BackupController extends Controller
{
    public function index(DatabaseBackupService $backups): View
    {
        return view('accadmin.backups', [
            'backups' => $backups->recent(),
        ]);
    }

    public function store(DatabaseBackupService $backups): RedirectResponse
    {
        try {
            $backups->create();
        } catch (RuntimeException $exception) {
            return redirect()
                ->route('accadmin.backups.index')
                ->with('error', $exception->getMessage());
        }

        return redirect()
            ->route('accadmin.backups.index')
            ->with('success', 'Database backup created.');
    }

    public function download(string $filename, DatabaseBackupService $backups): BinaryFileResponse
    {
        $path = $backups->pathForDownload($filename);

        return response()->download($path, $filename);
    }

    public function downloadStorage(StorageVolumeArchiveService $storageArchive): BinaryFileResponse|RedirectResponse
    {
        try {
            $archivePath = $storageArchive->create(storage_path('app'));
        } catch (RuntimeException $exception) {
            return redirect()
                ->route('accadmin.backups.index')
                ->with('error', $exception->getMessage());
        }

        $response = response()->download($archivePath, 'mctbs-storage-backup.tar', [
            'Cache-Control' => 'private, no-store',
            'Content-Type' => 'application/x-tar',
            'X-Content-Type-Options' => 'nosniff',
        ]);
        $response->deleteFileAfterSend(true);

        return $response;
    }
}
