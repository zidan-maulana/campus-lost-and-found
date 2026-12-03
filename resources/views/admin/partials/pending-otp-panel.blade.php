{{--
    Panel "Kode OTP Tertunda" — memantau akun yang belum memverifikasi email.

    PENTING: panel ini SENGAJA tidak menampilkan kode OTP, dan tidak punya
    tombol "tandai terverifikasi". Alasannya ada di SystemLogController.

    Yang bisa dilakukan admin di sini hanya:
      - melihat siapa yang tertahan dan apakah kodenya masih berlaku,
      - memicu kirim ulang (kode tetap dikirim ke email pengguna, bukan ke admin).

    Jalan keluar yang benar saat email macet adalah MEMPERBAIKI jalur emailnya
    (lihat tab Log Sistem), bukan membaca kode atau memalsukan verifikasi.
--}}
<div id="panel-otp-wrapper">

    <div class="p-4 rounded-2xl bg-[#eff6ff] border border-[#bfdbfe] flex items-start gap-3">
        <div class="w-8 h-8 rounded-full bg-[#dbeafe] flex items-center justify-center shrink-0">
            <i data-lucide="shield-check" class="w-4 h-4 text-[#1e40af]"></i>
        </div>
        <div class="min-w-0 text-xs text-[#1e3a8a] leading-relaxed">
            <div class="font-bold text-sm mb-0.5">Kenapa kode OTP tidak ditampilkan di sini</div>
            Kode verifikasi hanya bermakna selama hanya pemilik email yang bisa melihatnya. Kalau administrator
            bisa membacanya, kode itu berhenti menjadi bukti kepemilikan dan berubah menjadi kata sandi kedua
            yang bisa bocor lewat screenshot atau sesi admin yang dibajak. Karena itu panel ini hanya menunjukkan
            <strong>status</strong> — bukan isi kodenya.
            <div class="mt-1.5">
                Kalau ada mahasiswa yang tidak menerima kode, perbaiki jalur email di
                <button type="button" onclick="switchAdminTab('system-log')" class="underline font-semibold">tab Log Sistem</button>,
                lalu tekan <strong>Kirim ulang</strong>. Kode akan dikirim ke email mahasiswa tersebut.
            </div>
        </div>
    </div>

    <div class="mt-3 flex flex-col sm:flex-row sm:items-center justify-between gap-2">
        <div class="text-xs text-[#6b7280]">
            Jalur aktif: <span class="font-semibold text-[#111827]" id="otp-transport-label">memuat…</span>
        </div>
        <button type="button" onclick="muatOtpTertunda()"
                class="inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-medium rounded-lg bg-[#1572b8] text-white hover:bg-[#125a94] self-start">
            <i data-lucide="refresh-cw" class="w-3.5 h-3.5"></i>
            <span>Muat ulang</span>
        </button>
    </div>

    <div id="otp-empty" class="hidden mt-3 p-10 text-center rounded-xl bg-white border border-[#eaecf0]">
        <div class="w-10 h-10 rounded-full bg-[#ecfdf3] flex items-center justify-center mx-auto">
            <i data-lucide="check" class="w-5 h-5 text-emerald-600"></i>
        </div>
        <p class="text-sm font-semibold text-[#111827] mt-3">Semua akun sudah terverifikasi</p>
        <p class="text-xs text-[#6b7280] mt-1">Tidak ada mahasiswa yang tertahan di layar kode OTP.</p>
    </div>

    <div id="otp-list" class="mt-3 space-y-2.5"></div>
</div>