<?php

namespace App\Services;

use Illuminate\Filesystem\FilesystemAdapter;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AttachmentStorageService
{
    /**
     * @param  array<int, UploadedFile>  $uploadedFiles
     * @return array<int, array{name: string, path: string, size: int, mime_type: string}>
     */
    public function storeUploadedFiles(array $uploadedFiles, string $directory): array
    {
        $stored = [];

        foreach ($uploadedFiles as $file) {
            if (! $file instanceof UploadedFile) {
                continue;
            }

            $path = $file->store($directory, $this->uploadsDiskName());
            $stored[] = [
                'name' => $file->getClientOriginalName(),
                'path' => $path,
                'size' => (int) ($file->getSize() ?: 0),
                'mime_type' => (string) ($file->getMimeType() ?: 'application/octet-stream'),
            ];
        }

        return $stored;
    }

    /**
     * @param  array<int, array{name: string, path: string, size: int, mime_type: string}>  $existing
     * @param  array<int, int|string>  $removeIndexes
     * @param  array<int, UploadedFile>  $newUploadedFiles
     * @return array<int, array{name: string, path: string, size: int, mime_type: string}>
     */
    public function mergeAndRemove(
        array $existing,
        array $removeIndexes,
        array $newUploadedFiles,
        string $directory,
    ): array {
        $removeSet = array_map('intval', $removeIndexes);
        $kept = [];

        foreach (array_values($existing) as $index => $item) {
            if (in_array($index, $removeSet, true)) {
                $this->deletePath($item['path'] ?? null);

                continue;
            }

            $kept[] = $item;
        }

        $added = $this->storeUploadedFiles($newUploadedFiles, $directory);

        return array_values(array_merge($kept, $added));
    }

    /**
     * @param  array<int, array{path?: string}>  $files
     */
    public function deleteFiles(array $files): void
    {
        foreach ($files as $file) {
            $this->deletePath($file['path'] ?? null);
        }
    }

    public function deletePath(?string $path): void
    {
        if (! $path || str_starts_with($path, 'seed-samples/')) {
            return;
        }

        $this->uploadsDisk()->delete($path);
    }

    public function isPreviewable(?string $mimeType, string $name = ''): bool
    {
        $mime = strtolower((string) $mimeType);
        $ext = strtolower(pathinfo($name, PATHINFO_EXTENSION));

        return in_array($mime, ['application/pdf', 'image/jpeg', 'image/png', 'image/webp'], true)
            || in_array($ext, ['pdf', 'jpg', 'jpeg', 'png', 'webp'], true);
    }

    /**
     * @param  array{name?: string, path?: string, mime_type?: string}  $fileMeta
     */
    public function serveFile(array $fileMeta, bool $inline = false): BinaryFileResponse|StreamedResponse
    {
        $path = $fileMeta['path'] ?? '';
        $name = $fileMeta['name'] ?? basename($path);
        $mime = $fileMeta['mime_type'] ?? 'application/octet-stream';

        $disk = $this->uploadsDisk();

        if (! $path || ! $disk->exists($path)) {
            abort(404, 'Berkas tidak ditemukan.');
        }

        if ($inline && $this->isPreviewable($mime, $name)) {
            return $disk->response($path, $name, [
                'Content-Type' => $mime,
                'Content-Disposition' => 'inline; filename="' . addslashes($name) . '"',
            ]);
        }

        return $disk->download($path, $name);
    }

    public static function formatBytes(int $bytes): string
    {
        if ($bytes < 1024) {
            return $bytes . ' B';
        }

        if ($bytes < 1048576) {
            return round($bytes / 1024, 1) . ' KB';
        }

        return round($bytes / 1048576, 1) . ' MB';
    }

    private function uploadsDiskName(): string
    {
        return (string) config('filesystems.uploads_disk', 'public');
    }

    private function uploadsDisk(): FilesystemAdapter
    {
        /** @var FilesystemAdapter $disk */
        $disk = Storage::disk($this->uploadsDiskName());

        return $disk;
    }
}
