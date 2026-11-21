<?php

namespace App\Http\Requests\Auth;

use Illuminate\Foundation\Http\FormRequest;

class RegisterRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $domains = config('findumb.campus_email_domains', []);

        $emailRules = ['required', 'string', 'lowercase', 'email', 'max:255', 'unique:users,email'];

        // BR-01 — hanya domain kampus yang diizinkan (DEC-016 masih konfigurabel).
        if (! empty($domains)) {
            $emailRules[] = function (string $attribute, mixed $value, \Closure $fail) use ($domains) {
                $domain = strtolower((string) substr((string) strrchr((string) $value, '@'), 1));

                if (! in_array($domain, array_map('strtolower', $domains), true)) {
                    $fail('Email harus menggunakan domain resmi kampus ('.implode(', ', $domains).').');
                }
            };
        }

        return [
            'name' => ['required', 'string', 'max:120'],
            // NIM wajib pada pendaftaran web: inilah satu-satunya identitas yang
            // membedakan mahasiswa. Tanpa kewajiban ini, aturan "satu NIM satu akun"
            // bisa dilewati hanya dengan mengosongkan kolom NIM.
            // API v1 tetap membolehkan NIM kosong agar kontrak aplikasi mobile
            // tidak berubah, tetapi keunikannya tetap dijaga saat NIM diisi.
            'nim' => ['required', 'string', 'max:20', 'unique:users,nim'],
            'phone' => ['nullable', 'string', 'max:25'],
            'email' => $emailRules,
            'password' => ['required', 'string', 'min:8', 'confirmed'],
            'terms' => ['accepted'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'name.required' => 'Nama lengkap wajib diisi.',
            'nim.required' => 'NIM wajib diisi — satu mahasiswa hanya boleh memiliki satu akun.',
            'email.required' => 'Email kampus wajib diisi.',
            // Kasus tersering: pendaftaran sebelumnya sudah berhasil tapi kode OTP
            // tidak pernah dimasukkan. Pesan ini harus menuntun ke langkah berikutnya,
            // bukan sekadar menyatakan email tidak bisa dipakai.
            'email.unique' => 'Email ini sudah terdaftar. Silakan masuk dengan email tersebut — bila akun belum terverifikasi, Anda akan langsung diarahkan ke layar kode OTP.',
            'nim.unique' => 'NIM ini sudah terdaftar pada akun lain. Satu mahasiswa hanya boleh memiliki satu akun — silakan masuk dengan akun yang sudah ada.',
            'password.min' => 'Kata sandi minimal 8 karakter.',
            'password.confirmed' => 'Konfirmasi kata sandi tidak cocok.',
            'terms.accepted' => 'Anda harus menyetujui aturan penggunaan.',
        ];
    }
}
