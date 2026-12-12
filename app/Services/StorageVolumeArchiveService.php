<?php

namespace App\Services;

use FilesystemIterator;
use Illuminate\Support\Facades\Log;
use PharData;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use RuntimeException;
use UnexpectedValueException;

class StorageVolumeArchiveService
{
    public function create(string $sourceDirectory): string
    {
        $sourcePath = realpath($sourceDirectory);
        if ($sourcePath === false || ! is_dir($sourcePath)) {
            throw new RuntimeException('The application storage directory is unavailable.');
        }

        if (! class_exists(PharData::class)) {
            throw new RuntimeException('The PHP Phar extension is required to create a storage archive.');
        }

        $temporaryPath = tempnam(sys_get_temp_dir(), 'mctbs-storage-');
        if ($temporaryPath === false) {
            throw new RuntimeException('A temporary storage archive could not be created.');
        }

        if (! unlink($temporaryPath)) {
            throw new RuntimeException('A temporary storage archive could not be prepared.');
        }

        $archivePath = $temporaryPath.'.tar';
        $archiveCreated = false;

        try {
            $archive = new PharData($archivePath);
            $files = new RecursiveIteratorIterator(
                new RecursiveDirectoryIterator($sourcePath, FilesystemIterator::SKIP_DOTS)
            );

            foreach ($files as $file) {
                if (! $file->isFile() || $file->isLink()) {
                    continue;
                }

                $relativePath = substr($file->getPathname(), strlen($sourcePath) + 1);
                $relativePath = str_replace(DIRECTORY_SEPARATOR, '/', $relativePath);

                if ($relativePath === '' || in_array('..', explode('/', $relativePath), true)) {
                    throw new RuntimeException('The storage archive contains an invalid file path.');
                }

                $archive->addFile($file->getPathname(), $relativePath);
            }

            unset($archive);

            if (! is_file($archivePath) || filesize($archivePath) === 0) {
                throw new RuntimeException('The storage archive was not created.');
            }

            $archiveCreated = true;

            return $archivePath;
        } catch (\PharException|UnexpectedValueException $exception) {
            Log::error('The application storage archive could not be created.', [
                'exception' => $exception,
            ]);

            throw new RuntimeException('The storage archive could not be created. Check available disk space and the application log.', previous: $exception);
        } finally {
            if (! $archiveCreated && is_file($archivePath) && ! unlink($archivePath)) {
                Log::warning('An incomplete application storage archive could not be removed.', [
                    'path' => $archivePath,
                ]);
            }
        }
    }
}
