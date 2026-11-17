<?php

namespace App\Console\Commands;

use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;

/**
 * CLI Tool untuk membuat atau mereset password administrator.
 * Standar penyelamatan darurat (emergency rescue) jika admin lupa password.
 */
class MakeAdminCommand extends Command
{
    protected $signature = 'findumb:make-admin 
                            {email? : Alamat email kampus admin} 
                            {--name= : Nama lengkap admin} 
                            {--password= : Kata sandi baru}';

    protected $description = 'Buat akun administrator baru atau reset password admin yang sudah ada';

    public function handle(): int
    {
        $this->components->info('FindUMB Administrator Account Management');

        $email = $this->argument('email') ?: $this->ask('Masukkan email resmi kampus admin');
        $email = strtolower(trim((string) $email));

        if (! filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $this->components->error('Format email tidak valid.');

            return self::FAILURE;
        }

        $user = User::where('email', $email)->first();

        if ($user) {
            $this->components->warn("Akun dengan email [{$email}] sudah terdaftar sebagai: {$user->role->value}");
            
            if (! $this->confirm('Apakah Anda ingin mereset password dan memastikan akun ini menjadi Administrator aktif?', true)) {
                $this->components->line('Dibatalkan.');

                return self::SUCCESS;
            }

            $password = $this->option('password') ?: $this->secret('Masukkan kata sandi baru (min. 8 karakter)');
            
            if (strlen((string) $password) < 8) {
                $this->components->error('Kata sandi minimal 8 karakter.');

                return self::FAILURE;
            }

            $user->update([
                'password' => Hash::make($password),
                'role' => UserRole::Admin,
                'status' => UserStatus::Active,
                'email_verified_at' => $user->email_verified_at ?? now(),
            ]);

            $this->components->info("Password admin [{$email}] berhasil diperbarui dan status akun aktif.");

            return self::SUCCESS;
        }

        $name = $this->option('name') ?: $this->ask('Masukkan nama lengkap admin', 'Administrator UMB');
        $password = $this->option('password') ?: $this->secret('Masukkan kata sandi (min. 8 karakter)');

        if (strlen((string) $password) < 8) {
            $this->components->error('Kata sandi minimal 8 karakter.');

            return self::FAILURE;
        }

        $admin = User::create([
            'name' => trim((string) $name),
            'email' => $email,
            'password' => Hash::make($password),
            'role' => UserRole::Admin,
            'status' => UserStatus::Active,
            'email_verified_at' => now(),
        ]);

        $this->components->info("Akun administrator baru [{$admin->email}] berhasil dibuat dan siap digunakan.");

        return self::SUCCESS;
    }
}
