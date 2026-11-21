<?php

namespace App\Console\Commands;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Console\Command;

/**
 * Membersihkan akun yang mendaftar tetapi tidak pernah menyelesaikan verifikasi.
 *
 * Akun seperti ini tidak bisa dipakai (middleware `verified` menolak semua fitur
 * inti), tetapi juga tidak bisa didaftarkan ulang karena kolom email unik. Kalau
 * dibiarkan, tabel users menumpuk baris mati dan — sejak NIM dibuat unik — NIM
 * milik orang tersebut ikut terkunci sehingga dia tidak bisa mendaftar lagi
 * dengan email yang benar.
 *
 * Command ini TIDAK menghapus akun ber-role admin, dan tidak menyentuh akun yang
 * masih punya waktu OTP berjalan (dianggap sedang dalam proses verifikasi).
 */
class PurgeUnverifiedUsers extends Command
{
    protected $signature = 'findumb:purge-unverified
                            {--days=7 : Hapus akun yang dibuat lebih lama dari N hari}
                            {--dry-run : Tampilkan calon yang dihapus tanpa benar-benar menghapus}';

    protected $description = 'Hapus akun yang tidak pernah menyelesaikan verifikasi email (akun zombie)';

    public function handle(): int
    {
        $days = (int) $this->option('days');
        $dryRun = (bool) $this->option('dry-run');

        if ($days < 1) {
            $this->components->error('--days minimal 1. Akun yang baru dibuat tidak boleh langsung dihapus.');

            return self::FAILURE;
        }

        $batas = now()->subDays($days);

        $query = User::query()
            ->whereNull('email_verified_at')
            ->where('role', '!=', UserRole::Admin)
            ->where('created_at', '<', $batas)
            // Jangan sentuh akun yang OTP-nya masih berlaku.
            ->where(function ($q) {
                $q->whereNull('email_otp_expires_at')
                    ->orWhere('email_otp_expires_at', '<', now());
            });

        $total = (clone $query)->count();

        if ($total === 0) {
            $this->components->info("Tidak ada akun belum terverifikasi lebih dari {$days} hari.");

            return self::SUCCESS;
        }

        $sampel = (clone $query)->orderBy('created_at')->limit(20)->get(['id', 'email', 'nim', 'created_at']);

        $this->components->info(
            ($dryRun ? '[DRY RUN] ' : '')."{$total} akun belum terverifikasi lebih dari {$days} hari:"
        );

        $this->table(
            ['ID', 'Email', 'NIM', 'Dibuat'],
            $sampel->map(fn (User $u) => [
                $u->id,
                $u->email,
                $u->nim ?: '-',
                $u->created_at?->format('Y-m-d H:i') ?? '-',
            ])->all(),
        );

        if ($total > $sampel->count()) {
            $this->line('  ... dan '.($total - $sampel->count()).' akun lain.');
        }

        if ($dryRun) {
            $this->components->warn('Tidak ada yang dihapus (mode --dry-run).');

            return self::SUCCESS;
        }

        // Dicatat sebelum dihapus agar masih bisa diaudit/dipulihkan manual.
        logger()->warning('users.purge_unverified', [
            'older_than_days' => $days,
            'count' => $total,
            'accounts' => $sampel->map(fn (User $u) => [
                'id' => $u->id,
                'email' => $u->email,
                'nim' => $u->nim,
            ])->all(),
        ]);

        $deleted = $query->delete();

        $this->components->info("{$deleted} akun dihapus. NIM-nya kini bebas dipakai lagi.");

        return self::SUCCESS;
    }
}
