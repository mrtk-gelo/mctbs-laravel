<?php

use App\Services\StorageVolumeArchiveService;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

uses(TestCase::class);

it('archives files from public and private storage directories', function (): void {
    $sourceDirectory = sys_get_temp_dir().DIRECTORY_SEPARATOR.'mctbs-storage-source-'.bin2hex(random_bytes(6));
    $archivePath = null;
    mkdir($sourceDirectory.DIRECTORY_SEPARATOR.'public'.DIRECTORY_SEPARATOR.'houses', 0777, true);
    mkdir($sourceDirectory.DIRECTORY_SEPARATOR.'private'.DIRECTORY_SEPARATOR.'payment-proofs', 0777, true);
    file_put_contents($sourceDirectory.DIRECTORY_SEPARATOR.'public'.DIRECTORY_SEPARATOR.'houses'.DIRECTORY_SEPARATOR.'house-photo.txt', 'house-photo');
    file_put_contents($sourceDirectory.DIRECTORY_SEPARATOR.'private'.DIRECTORY_SEPARATOR.'payment-proofs'.DIRECTORY_SEPARATOR.'proof.txt', 'payment-proof');

    try {
        $archivePath = app(StorageVolumeArchiveService::class)->create($sourceDirectory);
        $archive = new PharData($archivePath);

        expect($archive['public/houses/house-photo.txt']->getContent())->toBe('house-photo');
        expect($archive['private/payment-proofs/proof.txt']->getContent())->toBe('payment-proof');
        unset($archive);
    } finally {
        if (is_string($archivePath) && is_file($archivePath)) {
            unlink($archivePath);
        }

        File::deleteDirectory($sourceDirectory);
    }
});

it('rejects a missing storage directory', function (): void {
    $sourceDirectory = sys_get_temp_dir().DIRECTORY_SEPARATOR.'missing-mctbs-storage-'.bin2hex(random_bytes(6));

    expect(fn () => app(StorageVolumeArchiveService::class)->create($sourceDirectory))
        ->toThrow(RuntimeException::class, 'The application storage directory is unavailable.');
});
