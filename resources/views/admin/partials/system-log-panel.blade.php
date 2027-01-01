{{--
    Panel "Log Sistem" — dipanggil lewat AJAX saat tab dibuka.
    Data: $entries, $summary, $filter, $logPath, $logExists, $logSizeKb,
          $logModified, $mailHealth
--}}

<!-- Status jalur email -->
<div class="p-4 rounded-2xl border {{ $mailHealth['ok'] ? 'bg-[#f0fdf4] border-[#bbf7d0]' : 'bg-[#fef2f2] border-[#fecaca]' }}">
    <div class="flex flex-col sm:flex-row sm:items-start justify-between gap-3">
        <div class="flex items-start gap-3 min-w-0">
            <div class="w-8 h-8 rounded-full flex items-center justify-center shrink-0 {{ $mailHealth['ok'] ? 'bg-[#dcfce7]' : 'bg-[#fee2e2]' }}">
                <i data-lucide="{{ $mailHealth['ok'] ? 'mail-check' : 'mail-x' }}" class="w-4 h-4 {{ $mailHealth['ok'] ? 'text-emerald-700' : 'text-rose-700' }}"></i>
            </div>
            <div class="min-w-0">
                <div class="text-sm font-bold {{ $mailHealth['ok'] ? 'text-emerald-900' : 'text-rose-900' }}">
                    Jalur email OTP: {{ $mailHealth['label'] }}
                </div>
                <p class="text-xs mt-0.5 {{ $mailHealth['ok'] ? 'text-emerald-800' : 'text-rose-800' }} leading-relaxed">
                    {{ $mailHealth['pesan'] }}
                </p>
            </div>
        </div>
    </div>
</div>

<!-- Kartu ringkasan -->
<div class="grid grid-cols-2 lg:grid-cols-4 gap-3">
    <div class="p-4 rounded-xl bg-white border border-[#eaecf0]">
        <div class="text-xs font-medium text-[#475467]">Error 24 jam</div>
        <div class="text-xl font-bold mt-1 {{ $summary['error_24h'] > 0 ? 'text-rose-600' : 'text-[#101828]' }}">
            {{ $summary['error_24h'] }}
        </div>
    </div>
    <div class="p-4 rounded-xl bg-white border border-[#eaecf0]">
        <div class="text-xs font-medium text-[#475467]">Error 7 hari</div>
        <div class="text-xl font-bold mt-1 text-[#101828]">{{ $summary['error_7d'] }}</div>
    </div>
    <div class="p-4 rounded-xl bg-white border border-[#eaecf0]">
        <div class="text-xs font-medium text-[#475467]">Gagal kirim email 24 jam</div>
        <div class="text-xl font-bold mt-1 {{ $summary['email_fail_24h'] > 0 ? 'text-rose-600' : 'text-[#101828]' }}">
            {{ $summary['email_fail_24h'] }}
        </div>
    </div>
    <div class="p-4 rounded-xl bg-white border border-[#eaecf0]">
        <div class="text-xs font-medium text-[#475467]">Terakhir gagal kirim</div>
        <div class="text-xs font-semibold mt-1.5 text-[#101828]">
            {{ $summary['email_fail_last'] ?? '—' }}
        </div>
    </div>
</div>

<!-- Info berkas log -->
<div class="px-3.5 py-2.5 rounded-xl bg-[#f9fafb] border border-[#eaecf0] text-xs text-[#475467] flex flex-col sm:flex-row sm:items-center justify-between gap-2">
    <div class="min-w-0">
        <span class="font-semibold text-[#111827]">Berkas log:</span>
        @if ($logExists)
            <code class="text-[11px] break-all">{{ $logPath }}</code>
            · {{ $logSizeKb }} KB · diubah {{ $logModified ?? '—' }}
        @else
            <span class="text-rose-600">belum ada di server ini</span>
        @endif
    </div>
    <div class="flex items-center gap-2 shrink-0">
        <a href="{{ route('admin.system-log.download') }}"
           class="inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-medium rounded-lg border border-[#eaecf0] bg-white text-[#374151] hover:bg-[#f9fafb]">
            <i data-lucide="download" class="w-3.5 h-3.5"></i>
            <span>Unduh log</span>
        </a>
        <button type="button" onclick="muatPanelLogSistem()"
                class="inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-medium rounded-lg bg-[#1572b8] text-white hover:bg-[#125a94]">
            <i data-lucide="refresh-cw" class="w-3.5 h-3.5"></i>
            <span>Muat ulang</span>
        </button>
    </div>
</div>

<!-- Filter -->
<div class="flex flex-wrap items-center gap-1.5">
    @foreach ([
        'all' => 'Semua',
        'error' => 'Error saja',
        'email' => 'Khusus email',
        'warning' => 'Peringatan',
    ] as $key => $label)
        <button type="button" onclick="muatPanelLogSistem('{{ $key }}')"
                class="px-3 py-1.5 text-xs font-medium rounded-lg border transition-colors
                    {{ $filter === $key
                        ? 'bg-[#1572b8] text-white border-[#1572b8]'
                        : 'bg-white text-[#374151] border-[#eaecf0] hover:bg-[#f9fafb]' }}">
            {{ $label }}
        </button>
    @endforeach
    <span class="ml-auto text-xs text-[#6b7280]">{{ count($entries) }} entri terakhir</span>
</div>

<!-- Tabel entri -->
<div class="rounded-xl border border-[#eaecf0] bg-white overflow-hidden">
    @if (empty($entries))
        <div class="p-10 text-center">
            <div class="w-10 h-10 rounded-full bg-[#ecfdf3] flex items-center justify-center mx-auto">
                <i data-lucide="check" class="w-5 h-5 text-emerald-600"></i>
            </div>
            <p class="text-sm font-semibold text-[#111827] mt-3">Tidak ada catatan yang cocok</p>
            <p class="text-xs text-[#6b7280] mt-1">
                @if (! $logExists)
                    Berkas log belum dibuat — artinya belum ada error yang tercatat.
                @else
                    Filter ini kosong. Coba pilih "Semua".
                @endif
            </p>
        </div>
    @else
        <div class="divide-y divide-[#f3f4f6] max-h-[560px] overflow-y-auto">
            @foreach ($entries as $entry)
                @php
                    $isError = in_array($entry['level'], ['ERROR', 'CRITICAL', 'ALERT', 'EMERGENCY'], true);
                    $tone = $isError ? 'rose' : 'amber';
                @endphp
                <div class="p-3.5 hover:bg-[#fafafa] transition-colors">
                    <div class="flex flex-wrap items-center gap-2 mb-1.5">
                        <span class="px-1.5 py-0.5 rounded text-[10px] font-bold uppercase tracking-wide
                            {{ $isError ? 'bg-[#fee2e2] text-[#991b1b]' : 'bg-[#fef3c7] text-[#92400e]' }}">
                            {{ $entry['level'] }}
                        </span>

                        @if ($entry['is_email'])
                            <span class="px-1.5 py-0.5 rounded text-[10px] font-bold uppercase tracking-wide bg-[#dbeafe] text-[#1e40af]">
                                Email
                            </span>
                        @endif

                        <span class="text-[11px] text-[#6b7280] font-mono">{{ $entry['timestamp'] }}</span>

                        @if ($entry['age'])
                            <span class="text-[11px] text-[#9ca3af]">· {{ $entry['age'] }}</span>
                        @endif
                    </div>

                    <p class="text-xs text-[#111827] leading-relaxed break-words font-medium">
                        {{ $entry['message'] }}
                    </p>

                    <div class="mt-1.5 flex items-start gap-1.5 text-[11px] text-{{ $tone }}-700">
                        <i data-lucide="info" class="w-3 h-3 mt-0.5 shrink-0"></i>
                        <span class="leading-relaxed">{{ $entry['cause'] }}</span>
                    </div>
                </div>
            @endforeach
        </div>
    @endif
</div>