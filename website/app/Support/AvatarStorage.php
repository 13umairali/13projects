<?php

namespace App\Support;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Intervention\Image\Laravel\Facades\Image;

/**
 * Stores profile pictures as small square images (256 x 256 JPEG, usually 10-30 KB).
 * Phones and cameras produce pictures of several MB; those were saved and then sent to every page that shows an avatar.
 * Falls back to the original behaviour (store the file as uploaded) if the image library cannot read the file.
 */
class AvatarStorage
{
    public const SIZE = 256;

    /** @return string path on the "public" disk, e.g. avatars/abc.jpg */
    public static function store(UploadedFile $file): string
    {
        try {
            $path = 'avatars/' . Str::random(40) . '.jpg';
            $image = Image::read($file->getRealPath())->cover(self::SIZE, self::SIZE);
            Storage::disk('public')->put($path, (string) $image->toJpeg(82));

            return $path;
        } catch (\Throwable $e) {
            return $file->store('avatars', 'public');
        }
    }

    /**
     * Shrinks an avatar that is already stored (used by `php artisan dahimail:optimize-avatars`).
     * Returns the new path (the old file is removed) or null when nothing was changed.
     */
    public static function shrink(string $path, int $minBytes = 150000): ?string
    {
        $disk = Storage::disk('public');
        if (! $disk->exists($path) || $disk->size($path) < $minBytes) {
            return null;
        }

        try {
            $image = Image::read($disk->path($path))->cover(self::SIZE, self::SIZE);
            $new = 'avatars/' . Str::random(40) . '.jpg';
            $disk->put($new, (string) $image->toJpeg(82));
            $disk->delete($path);

            return $new;
        } catch (\Throwable $e) {
            return null;
        }
    }
}
