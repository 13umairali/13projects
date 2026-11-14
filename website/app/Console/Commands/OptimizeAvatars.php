<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Support\AvatarStorage;
use Illuminate\Console\Command;

class OptimizeAvatars extends Command
{
    protected $signature = 'dahimail:optimize-avatars {--min=150000 : only pictures larger than this many bytes}';
    protected $description = 'Shrinks oversized profile pictures that were uploaded before pictures were resized (256x256 JPEG).';

    public function handle(): int
    {
        $done = 0;
        $saved = 0;

        User::whereNotNull('avatar_path')->orderBy('id')->each(function (User $user) use (&$done, &$saved) {
            $disk = \Illuminate\Support\Facades\Storage::disk('public');
            $before = $disk->exists($user->avatar_path) ? $disk->size($user->avatar_path) : 0;
            $new = AvatarStorage::shrink($user->avatar_path, (int) $this->option('min'));
            if ($new) {
                $user->forceFill(['avatar_path' => $new])->saveQuietly();
                $done++;
                $saved += max(0, $before - $disk->size($new));
            }
        });

        $this->info("Optimized {$done} picture(s), saved " . number_format($saved / 1024, 0) . ' KB.');

        return self::SUCCESS;
    }
}
