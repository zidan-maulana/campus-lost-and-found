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
    public static function hasSupabaseCredentials(): bool
    {
        $url = (string) config('filesystems.disks.supabase.endpoint', '');
        $key = (string) config('filesystems.disks.supabase.key', '');
        $secret = (string) config('filesystems.disks.supabase.secret', '');

        return $url !== '' && ! str_contains($url, 'placeholder') && $key !== '' && $secret !== '';
    }

    public static function disk(): string
    {
        if (self::hasSupabaseCredentials() && class_exists(\League\Flysystem\AwsS3V3\PortableVisibilityConverter::class)) {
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

        if (self::hasSupabaseCredentials()) {
            $base = rtrim((string) config('filesystems.disks.supabase.url', ''), '/');

            if ($base !== '') {
                return $base.'/'.ltrim($path, '/');
            }
        }

        return Storage::disk('public')->url($path);
    }

    public static function delete(?string $path): void
    {
        if ($path && ! Str::startsWith($path, ['http://', 'https://', 'images/'])) {
            Storage::disk(self::disk())->delete($path);
        }
    }
}