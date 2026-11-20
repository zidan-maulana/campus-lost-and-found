<?php

namespace App\Support;

use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Pemilih disk penyimpanan yang dipakai untuk unggahan publik.
 *
 * Prioritas: Supabase Storage bila kredensialnya tersedia (di lingkungan
 * produksi/serverless), selain itu kembali ke disk lokal public (development).
 */
class FindumbStorage
{
    public static function disk(): string
    {
        // Baca dari config (BUKAN env()) karena di produksi `php artisan config:cache`
        // membuat env() mengembalikan null di luar file config → dulu selalu jatuh
        // ke disk lokal 'public' sehingga foto masuk disk hosting, bukan Supabase.
        $url = (string) config('filesystems.disks.supabase.url', '');
        $key = (string) config('filesystems.disks.supabase.key', '');
        $secret = (string) config('filesystems.disks.supabase.secret', '');

        if ($url !== '' && ! str_contains($url, 'placeholder') && $key !== '' && $secret !== '') {
            return 'supabase';
        }

        return 'public';
    }

    public static function isSupabase(): bool
    {
        return self::disk() === 'supabase';
    }

    /** URL publik untuk path tersimpan (local maupun Supabase). */
    public static function publicUrl(?string $path): ?string
    {
        if (! $path) {
            return null;
        }

        if (Str::startsWith($path, ['http://', 'https://'])) {
            return $path;
        }

        if (Str::startsWith($path, 'images/')) {
            return asset($path);
        }

        return Storage::disk(self::disk())->url($path);
    }

    public static function delete(?string $path): void
    {
        if ($path && ! Str::startsWith($path, ['http://', 'https://', 'images/'])) {
            Storage::disk(self::disk())->delete($path);
        }
    }
}