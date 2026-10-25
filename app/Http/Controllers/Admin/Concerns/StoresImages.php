<?php

namespace App\Http\Controllers\Admin\Concerns;

use Illuminate\Http\UploadedFile;
use Illuminate\Image\ImageException;
use Illuminate\Support\Facades\Image;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

trait StoresImages
{
    /**
     * Orient, transform and store an upload as WebP, then drop the file it replaced.
     *
     * The transform is what the caller differs on: a logo is scaled with its aspect kept, a
     * favicon is squared. The PNG twin is for mail, where WebP is still an argument.
     */
    private function storeImage(
        UploadedFile $file,
        string $field,
        string $directory,
        callable $transform,
        ?string $previous = null,
        bool $pngTwin = false,
        int $quality = 85,
    ): string {
        $name = Str::random(40);

        try {
            $image = $transform(Image::fromUpload($file)->orient());

            $path = $image->toWebp()
                ->quality($quality)
                ->storePubliclyAs($directory, "{$name}.webp", 'public');

            if ($pngTwin) {
                $image->toPng()->storePubliclyAs($directory, "{$name}.png", 'public');
            }
        } catch (ImageException) {
            throw ValidationException::withMessages([
                $field => __('That file could not be read as an image. Upload a JPG, PNG or WebP file.'),
            ]);
        }

        if ($path === false) {
            throw ValidationException::withMessages([
                $field => __('The file could not be saved. Check that the storage folder is writable.'),
            ]);
        }

        if ($previous !== null && $previous !== $path) {
            $this->deleteImage($previous);
        }

        return $path;
    }

    /**
     * Drop a stored image, and the PNG twin that may sit beside it.
     */
    private function deleteImage(?string $path): void
    {
        if ($path === null) {
            return;
        }

        Storage::disk('public')->delete([
            $path,
            (string) preg_replace('/\.webp$/i', '.png', $path),
        ]);
    }
}
