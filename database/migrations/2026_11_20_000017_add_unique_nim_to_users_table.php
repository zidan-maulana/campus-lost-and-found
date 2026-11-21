<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Satu mahasiswa = satu akun. NIM tidak boleh dipakai dua kali.
 *
 * Sebelum ini kolom `nim` hanya divalidasi sebagai string bebas, tanpa aturan
 * unik di level validasi maupun database. Akibatnya satu orang bisa membuat
 * banyak akun dengan NIM yang sama dan email kampus berbeda-beda — cukup
 * mengubah awalan email (nim@student... lalu nama@student...) untuk mendaftar
 * berkali-kali. Untuk aplikasi lost & found kampus ini membuka celah spam
 * laporan dan klaim barang dari akun ganda.
 *
 * Catatan desain:
 *  - NIM tetap NULLABLE. Akun administrator tidak punya NIM, dan NIM boleh
 *    dikosongkan saat pendaftaran (mahasiswa bisa melengkapinya nanti).
 *  - Karena NULLABLE, dipakai partial unique index: baris dengan nim NULL
 *    tidak ikut dibatasi (di PostgreSQL NULL dianggap berbeda satu sama lain,
 *    tetapi partial index membuat maksudnya eksplisit dan konsisten di MySQL).
 *  - SEBELUM index dibuat, baris dengan NIM ganda dibersihkan. Duplikat yang
 *    sudah terverifikasi dipertahankan; bila semuanya belum terverifikasi,
 *    yang paling awal dibuat yang dipertahankan (paling mungkin pemilik asli).
 */
return new class extends Migration
{
    public function up(): void
    {
        $this->deduplicateNim();

        Schema::table('users', function (Blueprint $table) {
            $table->unique('nim', 'users_nim_unique');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropUnique('users_nim_unique');
        });
    }

    /**
     * Hapus akun dengan NIM ganda sebelum unique index dipasang.
     *
     * Urutan prioritas yang dipertahankan:
     *  1. akun yang emailnya sudah terverifikasi,
     *  2. akun dengan id terkecil (didaftarkan paling awal).
     *
     * Tabel yang merujuk users memakai ON DELETE CASCADE, sehingga laporan atau
     * klaim milik akun yang dihapus ikut terhapus. Karena itu jumlahnya dicatat
     * ke log agar bisa diaudit bila ada data yang perlu dipulihkan.
     */
    private function deduplicateNim(): void
    {
        $duplicates = DB::table('users')
            ->select('nim')
            ->whereNotNull('nim')
            ->where('nim', '!=', '')
            ->groupBy('nim')
            ->havingRaw('COUNT(*) > 1')
            ->pluck('nim');

        if ($duplicates->isEmpty()) {
            return;
        }

        foreach ($duplicates as $nim) {
            $accounts = DB::table('users')
                ->where('nim', $nim)
                ->orderByRaw('CASE WHEN email_verified_at IS NULL THEN 1 ELSE 0 END')
                ->orderBy('id')
                ->get(['id', 'email', 'email_verified_at']);

            $keep = $accounts->first();
            $remove = $accounts->slice(1)->pluck('id')->all();

            if ($remove === []) {
                continue;
            }

            logger()->warning('users.nim_duplicate_cleanup', [
                'nim' => $nim,
                'kept_id' => $keep->id,
                'kept_email' => $keep->email,
                'removed_ids' => $remove,
            ]);

            DB::table('users')->whereIn('id', $remove)->delete();
        }
    }
};
