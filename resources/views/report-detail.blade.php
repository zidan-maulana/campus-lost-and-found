@extends('layouts.app')

@section('title', 'Detail Laporan Barang — UMBFind')
@section('app_shell_class', 'bg-white')

@section('header')
<!-- Custom edge-to-edge layout, header digantikan floating bar di atas foto -->
@endsection

@push('styles')
<style>
    /* Detail Page Container */
    .detail-page-container {
        display: flex;
        flex-direction: column;
        width: 100%;
        background-color: var(--bg-app);
        position: relative;
    }

    /* 1. Hero Image Container */
    .detail-hero-wrapper {
        position: relative;
        width: 100%;
        height: 310px;
        background: #0f172a;
        overflow: hidden;
    }

    .detail-hero-img {
        width: 100%;
        height: 100%;
        object-fit: cover;
        display: block;
        transition: transform 0.3s ease;
    }

    /* Top Floating Action Header over Image */
    .detail-floating-header {
        position: absolute;
        top: 0;
        left: 0;
        right: 0;
        padding: 1.15rem 1.25rem;
        display: flex;
        align-items: center;
        justify-content: space-between;
        z-index: 25;
        background: linear-gradient(to bottom, rgba(15, 23, 42, 0.55) 0%, rgba(15, 23, 42, 0.2) 65%, transparent 100%);
    }

    .floating-circle-btn {
        width: 42px;
        height: 42px;
        border-radius: 50%;
        background: #ffffff;
        border: none;
        display: flex;
        align-items: center;
        justify-content: center;
        color: #0f172a;
        cursor: pointer;
        box-shadow: 0 2px 8px rgba(0, 0, 0, 0.12);
        transition: var(--transition);
        text-decoration: none;
        pointer-events: auto;
        -webkit-tap-highlight-color: transparent;
        z-index: 30;
    }

    .floating-circle-btn:active {
        transform: scale(0.92);
        background: #f8fafc;
    }

    .floating-circle-btn svg, .floating-circle-btn .lucide {
        width: 20px;
        height: 20px;
        stroke-width: 2.3;
        pointer-events: none;
    }

    .floating-actions-right {
        display: flex;
        align-items: center;
        gap: 0.65rem;
    }

    /* 2. Overlapping Detail Card Sheet */
    .detail-content-card {
        margin-top: -26px;
        border-radius: 26px 26px 0 0;
        background: #ffffff;
        padding: 1.4rem 1.25rem 105px 1.25rem;
        position: relative;
        z-index: 10;
        display: flex;
        flex-direction: column;
        gap: 1.15rem;
        box-shadow: 0 -4px 18px rgba(0, 0, 0, 0.04);
        min-height: calc(100vh - 284px);
        margin-bottom: -95px; /* Memanjang ke bawah memenuhi layar hingga dasar paling bawah */
    }

    /* Main Title */
    .detail-heading-title {
        font-family: var(--font-heading);
        font-size: 1.35rem;
        font-weight: 800;
        color: var(--text-main);
        line-height: 1.3;
        letter-spacing: -0.015em;
        margin: 0;
    }

    /* Author / Reporter Information */
    .detail-author-row {
        display: flex;
        align-items: center;
        gap: 0.65rem;
        margin-top: -0.35rem;
    }

    .detail-author-avatar {
        width: 32px;
        height: 32px;
        border-radius: 50%;
        background: #e0f2fe;
        color: #0369a1;
        display: flex;
        align-items: center;
        justify-content: center;
        flex-shrink: 0;
    }

    .detail-author-avatar svg, .detail-author-avatar .lucide {
        width: 17px;
        height: 17px;
        stroke-width: 2.2;
    }

    .detail-author-meta {
        display: flex;
        align-items: center;
        flex-wrap: nowrap;
        gap: 0.35rem;
        font-size: 0.8rem;
        color: #64748b;
        min-width: 0;
        white-space: nowrap;
        overflow: hidden;
    }

    .detail-author-name {
        font-weight: 700;
        color: #0f172a;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
        max-width: 175px;
    }

    .reporter-badge-verified {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        color: #0284c7;
        background: transparent;
        padding: 0;
        flex-shrink: 0;
    }

    .reporter-badge-verified svg, .reporter-badge-verified .lucide {
        width: 15px;
        height: 15px;
        stroke-width: 2.5;
        color: #0284c7;
    }

    .detail-meta-dot {
        color: #cbd5e1;
        font-weight: bold;
        flex-shrink: 0;
    }

    .detail-post-date {
        color: #64748b;
        font-weight: 500;
        white-space: nowrap;
        flex-shrink: 0;
    }

    /* 3. Item Properties Table */
    .detail-properties-table {
        display: flex;
        flex-direction: column;
        padding: 0 4px 0 8px;
    }

    .detail-prop-row {
        display: flex;
        align-items: flex-start;
        gap: 0.75rem;
        font-size: 0.85rem;
        line-height: 1.45;
        padding: 0.65rem 0;
        border-bottom: 1px solid #f1f5f9;
    }

    .detail-prop-row:first-child {
        padding-top: 0.25rem;
    }

    .detail-prop-label {
        display: flex;
        align-items: center;
        gap: 0.45rem;
        width: 140px;
        flex-shrink: 0;
        color: #64748b;
        font-weight: 500;
    }

    .detail-prop-label svg, .detail-prop-label .lucide {
        width: 16px;
        height: 16px;
        color: #64748b;
        flex-shrink: 0;
        stroke-width: 2.2;
    }

    .detail-prop-value {
        flex: 1;
        min-width: 0;
        color: #0f172a;
        font-weight: 600;
        word-break: break-word;
    }

    .badge-status {
        display: inline-flex;
        align-items: center;
        padding: 0.25rem 0.65rem;
        border-radius: var(--radius-pill);
        font-size: 0.725rem;
        font-weight: 700;
        letter-spacing: 0.03em;
        text-transform: uppercase;
    }

    .badge-lost {
        background: var(--lost-bg);
        color: var(--lost-text);
    }

    .badge-found {
        background: var(--found-bg);
        color: var(--found-text);
    }

    /* Divider */
    .detail-divider {
        border: none;
        height: 1px;
        background-color: #f1f5f9;
        margin: 0.25rem 0;
    }

    /* 4. Description Section */
    .detail-description-section {
        display: flex;
        flex-direction: column;
        gap: 0.35rem;
        margin-top: 0.35rem;
        padding: 0 4px 0 8px;
    }

    .detail-section-heading {
        font-size: 0.95rem;
        font-weight: 700;
        color: #0f172a;
        margin: 0;
        padding: 0;
        line-height: 1.3;
    }

    .detail-description-content {
        font-size: 0.85rem;
        line-height: 1.55;
        color: #334155;
        margin: 0;
        padding: 0;
        white-space: normal;
    }

    /* 7. Bottom Sticky Action Bar (Flat, No Shadows) */
    .detail-bottom-nav {
        position: fixed;
        bottom: 0;
        left: 50%;
        transform: translateX(-50%);
        width: 100%;
        max-width: 480px;
        background: #ffffff;
        border-top: 1px solid var(--border-subtle);
        padding: 0.85rem 1.25rem 1.15rem 1.25rem;
        display: flex;
        align-items: center;
        gap: 0.75rem;
        z-index: 50;
        box-shadow: none !important;
    }

    .btn-action-primary {
        flex: 1;
        background: #0f5791; /* UMBFind Blue */
        color: #ffffff;
        border: none;
        height: 48px;
        border-radius: 12px;
        font-family: var(--font-main);
        font-size: 0.9rem;
        font-weight: 700;
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 0.5rem;
        cursor: pointer;
        text-decoration: none;
        box-shadow: none !important;
        transition: var(--transition);
    }

    .btn-action-primary:active:not(:disabled) {
        background: #0b4372;
        transform: scale(0.99);
    }

    .btn-action-primary:disabled,
    .btn-action-primary.is-disabled {
        background: #64748b;
        cursor: not-allowed;
        opacity: 0.92;
    }

    @media (min-width: 1024px) {
        .detail-content-card {
            min-height: auto;
            margin-bottom: 0;
            padding: 1.65rem 2rem 1.25rem 2rem;
            box-shadow: none;
        }

        .detail-bottom-nav {
            position: static;
            left: auto;
            right: auto;
            bottom: auto;
            transform: none;
            width: 100%;
            max-width: none;
            background: transparent;
            border-top: none;
            padding: 0.5rem 2rem 2rem 2rem;
            justify-content: flex-end;
        }

        .btn-action-primary {
            flex: 0 0 auto;
            padding: 0 1.45rem;
        }
    }

    .btn-action-primary svg, .btn-action-primary .lucide {
        width: 18px;
        height: 18px;
        stroke-width: 2.3;
    }

    .btn-action-bookmark {
        width: 48px;
        height: 48px;
        border-radius: 12px;
        background: #ffffff;
        border: 1px solid var(--border-subtle);
        color: #475569;
        display: flex;
        align-items: center;
        justify-content: center;
        cursor: pointer;
        box-shadow: none !important;
        transition: var(--transition);
        flex-shrink: 0;
    }

    .btn-action-bookmark:active {
        background: #f8fafc;
        transform: scale(0.96);
    }

    .btn-action-bookmark.bookmarked {
        color: #eab308;
        background: #fefce8;
        border-color: #fef08a;
    }

    .btn-action-bookmark svg, .btn-action-bookmark .lucide {
        width: 20px;
        height: 20px;
        stroke-width: 2.2;
    }

    /* Owner Action Controls */
    .btn-action-delete-mine {
        width: 48px;
        height: 48px;
        border-radius: 12px;
        background: #fef2f2;
        border: 1px solid #fecaca;
        color: #ef4444;
        display: flex;
        align-items: center;
        justify-content: center;
        cursor: pointer;
        transition: var(--transition);
        flex-shrink: 0;
    }

    .btn-action-delete-mine:hover {
        background: #fee2e2;
        color: #dc2626;
    }

    .btn-action-delete-mine svg, .btn-action-delete-mine .lucide {
        width: 19px;
        height: 19px;
        stroke-width: 2.2;
    }

    /* Modal Backdrop & Sheets */
    .modal-backdrop {
        position: fixed;
        top: 0;
        left: 0;
        right: 0;
        bottom: 0;
        background: rgba(15, 23, 42, 0.5);
        backdrop-filter: blur(3px);
        z-index: 100;
        opacity: 0;
        visibility: hidden;
        transition: all 0.24s cubic-bezier(0.16, 1, 0.3, 1);
        display: flex;
        align-items: center;
        justify-content: center;
        padding: 1.25rem;
    }

    .modal-backdrop.active {
        opacity: 1;
        visibility: visible;
    }

    .modal-card {
        background: #ffffff;
        border-radius: 20px;
        width: 100%;
        max-width: 440px;
        max-height: 90vh;
        overflow-y: auto;
        padding: 1.5rem;
        display: flex;
        flex-direction: column;
        gap: 1.15rem;
        box-shadow: 0 10px 30px rgba(0, 0, 0, 0.15);
        transform: scale(0.95);
        transition: transform 0.24s cubic-bezier(0.16, 1, 0.3, 1);
    }

    .modal-backdrop.active .modal-card {
        transform: scale(1);
    }

    .modal-header-row {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 0.75rem;
        padding-bottom: 0.25rem;
    }

    .modal-title {
        font-family: var(--font-heading);
        font-size: 1.08rem;
        font-weight: 700;
        color: #0f172a;
        margin: 0;
        line-height: 1.3;
        flex: 1;
        min-width: 0;
    }

    .btn-modal-icon-close {
        width: 34px;
        height: 34px;
        border-radius: 50%;
        background: #f1f5f9;
        border: none;
        display: flex;
        align-items: center;
        justify-content: center;
        color: #64748b;
        cursor: pointer;
        transition: var(--transition);
        flex-shrink: 0;
    }

    .btn-modal-icon-close svg,
    .btn-modal-icon-close .lucide {
        width: 18px;
        height: 18px;
        stroke-width: 2.2;
    }

    .btn-modal-icon-close:hover {
        background: #e2e8f0;
        color: #0f172a;
    }

    .modal-form-body {
        display: flex;
        flex-direction: column;
        gap: 0.95rem;
    }

    .modal-form-group {
        display: flex;
        flex-direction: column;
        gap: 0.35rem;
    }

    .modal-label {
        font-size: 0.775rem;
        font-weight: 600;
        color: #334155;
        line-height: 1.2;
    }

    .modal-input, .modal-select, .modal-textarea {
        background: #f8fafc;
        border: 1px solid #cbd5e1;
        border-radius: 10px;
        padding: 0.65rem 0.85rem;
        font-family: var(--font-main);
        font-size: 0.85rem;
        color: #0f172a;
        outline: none;
        transition: var(--transition);
        width: 100%;
        box-sizing: border-box;
    }

    .modal-input:focus, .modal-select:focus, .modal-textarea:focus {
        border-color: var(--primary);
        background: #ffffff;
        box-shadow: 0 0 0 3px rgba(21, 114, 184, 0.12);
    }

    .modal-textarea {
        resize: vertical;
        min-height: 85px;
        line-height: 1.45;
    }

    .modal-actions-row {
        display: flex;
        gap: 0.75rem;
        margin-top: 0.65rem;
    }

    .btn-modal-cancel {
        flex: 1;
        padding: 0.75rem;
        border-radius: 10px;
        border: 1px solid #cbd5e1;
        background: #ffffff;
        color: #475569;
        font-family: var(--font-main);
        font-size: 0.85rem;
        font-weight: 600;
        cursor: pointer;
        transition: var(--transition);
        text-align: center;
    }

    .btn-modal-cancel:hover {
        background: #f1f5f9;
        color: #1e293b;
    }

    .btn-modal-submit {
        flex: 1.4;
        padding: 0.75rem;
        border-radius: 10px;
        border: none;
        background: var(--primary);
        color: #ffffff;
        font-family: var(--font-main);
        font-size: 0.85rem;
        font-weight: 600;
        cursor: pointer;
        transition: var(--transition);
        box-shadow: 0 2px 8px rgba(21, 114, 184, 0.22);
        text-align: center;
    }

    .btn-modal-submit:hover {
        background: var(--primary-dark);
    }

    .btn-modal-danger {
        flex: 1.4;
        padding: 0.75rem;
        border-radius: 10px;
        border: none;
        background: #ef4444;
        color: #ffffff;
        font-family: var(--font-main);
        font-size: 0.85rem;
        font-weight: 600;
        cursor: pointer;
        transition: var(--transition);
        text-align: center;
    }

    .btn-modal-danger:hover {
        background: #dc2626;
    }

    /* Toast Notification */
    .toast-popup {
        position: fixed;
        bottom: 80px;
        left: 50%;
        transform: translateX(-50%) translateY(20px);
        background: #0f172a;
        color: #ffffff;
        padding: 0.75rem 1.25rem;
        border-radius: var(--radius-pill);
        font-size: 0.825rem;
        font-weight: 500;
        z-index: 100;
        opacity: 0;
        pointer-events: none;
        transition: var(--transition);
        box-shadow: 0 4px 14px rgba(0,0,0,0.18);
        white-space: nowrap;
    }

    .toast-popup.show {
        opacity: 1;
        transform: translateX(-50%) translateY(0);
    }

    /* --- Modal Ajukan Klaim (DEC-027) --- */
    #modal-claim-report .modal-card {
        gap: 0.9rem;
        padding: 1.35rem;
    }

    #modal-claim-report .input-field-group {
        display: flex;
        flex-direction: column;
        gap: 0.35rem;
        margin-top: 0;
    }

    #modal-claim-report .input-label {
        font-size: 0.8rem;
        font-weight: 600;
        color: #334155;
    }

    #modal-claim-report .input-label-required {
        color: #ef4444;
    }

    #modal-claim-report .form-text-input {
        width: 100%;
        box-sizing: border-box;
        border: 1px solid #cbd5e1;
        border-radius: 12px;
        padding: 0.7rem 0.9rem;
        font-family: var(--font-main);
        font-size: 0.85rem;
        color: #0f172a;
        background: #f8fafc;
        line-height: 1.45;
        transition: var(--transition);
    }

    #modal-claim-report .form-text-input:focus {
        outline: none;
        border-color: var(--primary);
        background: #ffffff;
        box-shadow: 0 0 0 3px rgba(21, 114, 184, 0.12);
    }

    .claim-file-picker {
        display: flex;
        align-items: center;
        gap: 0.65rem;
        border: 1.5px dashed #cbd5e1;
        background: #f8fafc;
        border-radius: 12px;
        padding: 0.7rem 0.85rem;
        cursor: pointer;
        transition: var(--transition);
    }

    .claim-file-picker:hover {
        border-color: var(--primary);
        background: #f0f9ff;
    }

    .claim-file-picker-icon {
        width: 36px;
        height: 36px;
        border-radius: 10px;
        background: #e0f2fe;
        color: var(--primary);
        display: flex;
        align-items: center;
        justify-content: center;
        flex-shrink: 0;
    }

    .claim-file-picker-icon svg,
    .claim-file-picker-icon .lucide {
        width: 18px;
        height: 18px;
    }

    .claim-file-picker-meta {
        flex: 1;
        min-width: 0;
        display: flex;
        flex-direction: column;
        gap: 0.1rem;
    }

    .claim-file-picker-name {
        font-size: 0.82rem;
        font-weight: 600;
        color: #1e293b;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
    }

    .claim-file-picker-hint {
        font-size: 0.72rem;
        color: #64748b;
    }

    .claim-file-clear {
        display: none;
        width: 28px;
        height: 28px;
        border-radius: 50%;
        border: none;
        background: #e2e8f0;
        color: #475569;
        align-items: center;
        justify-content: center;
        cursor: pointer;
        flex-shrink: 0;
    }

    .claim-file-clear.show {
        display: flex;
    }

    #modal-claim-report .field-error-msg {
        display: none;
        font-size: 0.73rem;
        font-weight: 600;
        color: #dc2626;
    }

    #modal-claim-report .field-error-msg.show {
        display: block;
    }
</style>
@endpush

@section('content')
<div class="detail-page-container">

    <!-- 1. Hero Image Container with Edge-to-Edge Visual & Lightbox Trigger -->
    <div class="detail-hero-wrapper" onclick="openImageLightbox(document.getElementById('detail-hero-img').src, document.getElementById('detail-title').textContent)" style="cursor: zoom-in;" title="Klik untuk lihat detail foto">
        <img src="{{ $reportData['image'] ?? asset('images/samples/real/tas-laptop.jpg') }}" alt="Foto Barang" class="detail-hero-img" id="detail-hero-img">
        
        <div class="desktop-detail-zoom-pill">
            <i data-lucide="zoom-in"></i>
            <span>Lihat Detail Foto</span>
        </div>

        <!-- Floating Header Buttons -->
        <div class="detail-floating-header">
            <a href="{{ route('home') }}" class="floating-circle-btn" id="btn-detail-back" onclick="event.stopPropagation(); handleDetailBack(event)" aria-label="Kembali">
                <i data-lucide="chevron-left"></i>
            </a>
            <div class="floating-actions-right">
                <button type="button" class="floating-circle-btn" onclick="event.stopPropagation(); handleDetailShare()" aria-label="Bagikan Laporan">
                    <i data-lucide="share-2"></i>
                </button>
                <button type="button" class="floating-circle-btn" id="btn-top-bookmark" onclick="event.stopPropagation(); toggleDetailBookmark()" aria-label="Simpan Laporan">
                    <i data-lucide="bookmark"></i>
                </button>
            </div>
        </div>
    </div>

    <!-- 2. Overlapping Detail Card Sheet -->
    <article class="detail-content-card">
        
        <!-- Heading Title -->
        <h1 class="detail-heading-title" id="detail-title">{{ $reportData['title'] ?? 'Detail Laporan' }}</h1>

        <!-- Author / Reporter Row -->
        <div class="detail-author-row">
            <div class="detail-author-avatar">
                <i data-lucide="user"></i>
            </div>
            <div class="detail-author-meta">
                <span class="detail-author-name" id="reporter-display-name">Civitas UMB</span>
                <span class="reporter-badge-verified" title="Terverifikasi">
                    <i data-lucide="check-circle-2"></i>
                </span>
                <span class="detail-meta-dot">•</span>
                <span class="detail-post-date" id="detail-post-date">28 Okt 2026</span>
            </div>
        </div>

        <!-- 3. Structured Properties Table -->
        <div class="detail-properties-table">
            <!-- Status Laporan -->
            <div class="detail-prop-row">
                <div class="detail-prop-label">
                    <i data-lucide="tag"></i>
                    <span>Status:</span>
                </div>
                <div class="detail-prop-value">
                    <span class="badge-status badge-lost" id="detail-status-badge">Hilang</span>
                </div>
            </div>

            <!-- Tanggal -->
            <div class="detail-prop-row">
                <div class="detail-prop-label">
                    <i data-lucide="calendar"></i>
                    <span id="label-prop-date">Tanggal Hilang:</span>
                </div>
                <div class="detail-prop-value" id="detail-date">15 Jan 2026</div>
            </div>

            <!-- Perkiraan Waktu -->
            <div class="detail-prop-row">
                <div class="detail-prop-label">
                    <i data-lucide="clock"></i>
                    <span>Waktu:</span>
                </div>
                <div class="detail-prop-value" id="detail-time">Sekitar Pagi</div>
            </div>

            <!-- Lokasi Kampus -->
            <div class="detail-prop-row">
                <div class="detail-prop-label">
                    <i data-lucide="map-pin"></i>
                    <span>Lokasi Kampus:</span>
                </div>
                <div class="detail-prop-value" id="detail-location">Kampus Meruya — Parkir Barat Kampus (Dekat Pos Satpam)</div>
            </div>

            <!-- Kategori Barang -->
            <div class="detail-prop-row">
                <div class="detail-prop-label">
                    <i data-lucide="layers"></i>
                    <span>Kategori:</span>
                </div>
                <div class="detail-prop-value" id="detail-category">Aksesoris &amp; Perhiasan</div>
            </div>

            <!-- Merek / Tipe -->
            <div class="detail-prop-row">
                <div class="detail-prop-label">
                    <i data-lucide="bookmark"></i>
                    <span>Merek / Tipe:</span>
                </div>
                <div class="detail-prop-value" id="detail-brand">Emas Kuning</div>
            </div>

            <!-- Status Simpan / Pengamanan -->
            <div class="detail-prop-row" id="row-prop-storage">
                <div class="detail-prop-label">
                    <i data-lucide="shield-check"></i>
                    <span>Status Simpan:</span>
                </div>
                <div class="detail-prop-value" id="detail-storage">Saya Simpan Sendiri</div>
            </div>
        </div>

        <!-- 4. Deskripsi & Ciri Khusus -->
        <div class="detail-description-section">
            <h2 class="detail-section-heading">Deskripsi &amp; Ciri Khusus</h2>
            <p class="detail-description-content" id="detail-features">Cincin emas polos dengan ukiran tipis di bagian dalam dan mata berlian kecil. Kemungkinan terjatuh saat melepas sarung tangan di area parkiran barat motor.</p>
        </div>

    </article>
</div>

<!-- Toast Popup Notification -->
<div class="toast-popup" id="toast-popup" role="status" aria-live="polite">
    Pesan notifikasi
</div>

<!-- EDIT REPORT MODAL (CRUD: Update) -->
<div class="modal-backdrop" id="modal-edit-report" role="dialog" aria-modal="true" aria-hidden="true">
    <div class="modal-card">
        <div class="modal-header-row">
            <h2 class="modal-title">Edit Laporan Barang</h2>
            <button type="button" class="btn-modal-icon-close" onclick="closeDetailEditModal()" aria-label="Tutup">
                <i data-lucide="x"></i>
            </button>
        </div>

        <form id="form-edit-report" onsubmit="handleSaveDetailEdit(event)">
            <input type="hidden" id="edit-report-id">

            <div class="modal-form-body">
                <div class="modal-form-group">
                    <label for="edit-title" class="modal-label">Nama Barang / Judul</label>
                    <input type="text" id="edit-title" class="modal-input" required>
                </div>

                <div class="modal-form-group">
                    <label for="edit-status" class="modal-label">Status Laporan</label>
                    <select id="edit-status" class="modal-select">
                        <option value="lost">Hilang (Sedang Dicari)</option>
                        <option value="found">Temuan (Telah Ditemukan)</option>
                        <option value="resolved">Terselesaikan (Selesai Serah Terima)</option>
                    </select>
                </div>

                <div class="modal-form-group">
                    <label for="edit-category" class="modal-label">Kategori Barang</label>
                    <select id="edit-category" class="modal-select">
                        @foreach (($categories ?? \App\Models\ItemCategory::cachedActive()) as $cat)
                            <option value="{{ $cat->name }}">{{ $cat->name }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="modal-form-group">
                    <label for="edit-brand" class="modal-label">Merek / Brand (Opsional)</label>
                    <input type="text" id="edit-brand" class="modal-input" placeholder="Contoh: Samsung, Eiger, Casio">
                </div>

                <div class="modal-form-group">
                    <label for="edit-location" class="modal-label">Lokasi Kampus &amp; Ruangan</label>
                    <input type="text" id="edit-location" class="modal-input" placeholder="Contoh: Gedung Tower Lt. 7 R. 702" required>
                </div>

                <div class="modal-form-group">
                    <label for="edit-date" class="modal-label">Tanggal Kejadian</label>
                    <input type="date" id="edit-date" class="modal-input" required>
                </div>

                <div class="modal-form-group">
                    <label for="edit-features" class="modal-label">Deskripsi &amp; Ciri Khusus</label>
                    <textarea id="edit-features" class="modal-textarea" placeholder="Warna, goresan, stiker, atau ciri pembeda..."></textarea>
                </div>

                <div class="modal-actions-row">
                    <button type="button" class="btn-modal-cancel" onclick="closeDetailEditModal()">Batal</button>
                    <button type="submit" class="btn-modal-submit">Simpan Perubahan</button>
                </div>
            </div>
        </form>
    </div>
</div>

<!-- DELETE CONFIRMATION MODAL (CRUD: Delete) -->
<div class="modal-backdrop" id="modal-delete-report" role="dialog" aria-modal="true" aria-hidden="true">
    <div class="modal-card" style="max-width: 360px; text-align: center;">
        <div style="width: 52px; height: 52px; border-radius: 50%; background: #fee2e2; color: #ef4444; display: flex; align-items: center; justify-content: center; margin: 0 auto;">
            <i data-lucide="trash-2" style="width: 26px; height: 26px;"></i>
        </div>
        <h3 class="modal-title" style="margin-top: 0.25rem;">Hapus Laporan?</h3>
        <p style="font-size: 0.8rem; color: #64748b; line-height: 1.45; margin: 0;">Apakah Anda yakin ingin menghapus laporan ini? Tindakan ini tidak dapat dibatalkan.</p>
        <div class="modal-actions-row" style="margin-top: 0.5rem;">
            <button type="button" class="btn-modal-cancel" onclick="closeDetailDeleteModal()">Batal</button>
            <button type="button" class="btn-modal-danger" onclick="executeDetailDelete()">Hapus</button>
        </div>
    </div>
</div>

<!-- VALIDATION MODAL FOR STATUS CHANGE IN EDIT MODAL -->
<div class="modal-backdrop" id="modal-edit-status-confirm" role="dialog" aria-modal="true" aria-hidden="true" style="z-index: 110;">
    <div class="modal-card" style="max-width: 360px; text-align: center;">
        <div style="width: 52px; height: 52px; border-radius: 50%; background: #dcfce7; color: #16a34a; display: flex; align-items: center; justify-content: center; margin: 0 auto;">
            <i data-lucide="check-circle-2" style="width: 28px; height: 28px;"></i>
        </div>
        <h3 class="modal-title" style="margin-top: 0.25rem;">Validasi Status Laporan</h3>
        <p style="font-size: 0.8rem; color: #64748b; line-height: 1.45; margin: 0;">Apakah Anda yakin ingin menyelesaikan laporan ini? Status barang akan diubah menjadi <strong>Terselesaikan</strong>.</p>
        <div class="modal-actions-row" style="margin-top: 0.5rem;">
            <button type="button" class="btn-modal-cancel" onclick="closeDetailEditStatusConfirmModal()">Batal</button>
            <button type="button" class="btn-modal-submit btn-modal-success" onclick="executeDetailSaveEditWithStatusConfirm()">Ya, Selesaikan</button>
        </div>
    </div>
</div>
<!-- MODAL AJUKAN KLAIM (PR-04 + DEC-027: verifikasi & bukti foto) -->
<div class="modal-backdrop" id="modal-claim-report" role="dialog" aria-modal="true" aria-hidden="true" style="z-index: 120;" onclick="if(event.target === this) closeClaimModal()">
    <div class="modal-card" style="max-width: 420px;">
        <div class="modal-header-row">
            <h3 class="modal-title">Ajukan Klaim</h3>
            <button type="button" class="btn-modal-icon-close" onclick="closeClaimModal()" aria-label="Tutup">
                <i data-lucide="x"></i>
            </button>
        </div>
        <p style="font-size: 0.81rem; color: #64748b; line-height: 1.45; margin: -0.25rem 0 0;">
            Sertakan bukti kepemilikan agar penemu bisa memverifikasi klaimmu.
        </p>

        <div id="claim-proof-question-box" style="display: none; background: #eff6ff; border: 1px solid #bfdbfe; border-radius: 12px; padding: 0.7rem 0.85rem;">
            <span style="display:block; font-size: 0.68rem; font-weight: 700; color: #1d4ed8; text-transform: uppercase; letter-spacing: .04em;">Pertanyaan Penemu</span>
            <span id="claim-proof-question-text" style="display:block; font-size: 0.83rem; font-weight: 600; color: #0f172a; margin-top: .2rem; line-height: 1.4;"></span>
        </div>

        <div class="input-field-group">
            <label class="input-label" for="claim-proof-answer" id="claim-proof-answer-label">Jawaban Verifikasi</label>
            <textarea class="form-text-input" id="claim-proof-answer" rows="2" placeholder="Contoh: ada stiker biru di dalam tutup" style="resize: vertical;"></textarea>
            <span class="field-error-msg" id="error-claim-proof-answer">Minimal 10 karakter.</span>
        </div>

        <div class="input-field-group">
            <label class="input-label" for="claim-reason">Alasan Klaim <span class="input-label-required">*</span></label>
            <textarea class="form-text-input" id="claim-reason" rows="3" placeholder="Jelaskan ciri khusus & terakhir kali barang terlihat." style="resize: vertical;"></textarea>
            <span class="field-error-msg" id="error-claim-reason">Minimal 10 karakter.</span>
        </div>

        <div class="input-field-group">
            <label class="input-label" for="claim-photo">Foto Bukti <span style="color:#94a3b8; font-weight:500;">(opsional)</span></label>
            <input type="file" id="claim-photo" accept="image/jpeg,image/png,image/webp" hidden onchange="updateClaimPhotoLabel(this)">
            <div class="claim-file-picker" onclick="document.getElementById('claim-photo').click()" role="button" tabindex="0" onkeydown="if(event.key==='Enter'||event.key===' ')document.getElementById('claim-photo').click()">
                <div class="claim-file-picker-icon">
                    <i data-lucide="image-plus"></i>
                </div>
                <div class="claim-file-picker-meta">
                    <span class="claim-file-picker-name" id="claim-photo-name">Pilih foto bukti</span>
                    <span class="claim-file-picker-hint">JPG, PNG, WebP • Maks 2 MB</span>
                </div>
                <button type="button" class="claim-file-clear" id="btn-clear-claim-photo" aria-label="Hapus foto" onclick="event.stopPropagation(); clearClaimPhoto()">
                    <i data-lucide="x" style="width:14px;height:14px;"></i>
                </button>
            </div>
            <span class="field-error-msg" id="error-claim-photo">Format harus JPG, PNG, atau WebP (maks 2 MB).</span>
        </div>

        <div class="modal-actions-row" style="margin-top: 0.25rem;">
            <button type="button" class="btn-modal-cancel" onclick="closeClaimModal()">Batal</button>
            <button type="button" class="btn-modal-submit" id="btn-submit-claim" onclick="submitClaimModal()">Kirim Klaim</button>
        </div>
    </div>
</div>
@endsection

@section('custom_bottom_bar')
<!-- Fixed Bottom Action Bar (Flat, No Shadows) -->
<div class="detail-bottom-nav" id="detail-bottom-nav">
    <button type="button" class="btn-action-primary" id="btn-primary-action" onclick="handlePrimaryAction()">
        <i data-lucide="hand"></i>
        <span id="btn-action-label">Saya Menemukan Barang Ini</span>
    </button>
    <button type="button" class="btn-action-bookmark" id="btn-bookmark-action" onclick="toggleDetailBookmark()" aria-label="Simpan Laporan">
        <i data-lucide="bookmark"></i>
    </button>
    <button type="button" class="btn-action-delete-mine" id="btn-action-delete-mine" onclick="openDetailDeleteModal()" style="display: none;" aria-label="Hapus Laporan" title="Hapus Laporan">
        <i data-lucide="trash-2"></i>
    </button>
</div>
@endsection

@push('scripts')
<script>
    // Current Report ID passed from Laravel route
    const currentReportId = @json($id ?? '1');

    // Status klaim dari server — dipakai tombol aksi utama.
    const FINDUMB_IS_GUEST = @json($viewer === null);
    const FINDUMB_IS_OWNER = @json($isOwner ?? false);
    const FINDUMB_CAN_CLAIM = @json($canClaim ?? false);
    const FINDUMB_CAN_CONTACT_OWNER = @json($canContactOwner ?? false);
    const FINDUMB_MY_CLAIM_ID = @json($myClaim?->id);
    const FINDUMB_MY_CLAIM_ACTIVE = @json($myClaimIsActive ?? false);
    const FINDUMB_MY_CLAIM_BLOCKED = @json($myClaimBlocked ?? false);
    const FINDUMB_REPORT_TYPE = @json($reportData['type'] ?? null);
    const FINDUMB_REPORT_STATUS = @json($reportData['status'] ?? 'open');
    const FINDUMB_VERIFIED = @json($viewer?->hasVerifiedEmail() ?? false);

    /**
     * Tombol aksi utama:
     *  - status non-open (selain partisipan aktif) → nonaktif
     *  - pemilik (open)  → buka modal edit laporan
     *  - tamu            → arahkan ke halaman login
     *  - belum verifikasi → beri tahu untuk verifikasi email
     *  - punya percakapan aktif pada laporan ini → langsung buka /messages?claim={id}
     *  - barang temuan   → buka modal verifikasi klaim
     *  - barang hilang   → langsung buka chat dengan pemilik barang (tanpa buat laporan temuan baru)
     */
    async function handlePrimaryAction() {
        if (FINDUMB_IS_OWNER) {
            if (FINDUMB_REPORT_STATUS === 'open') {
                openDetailEditModal();
            } else {
                showToast('Laporan ini sudah terkunci atau berakhir sehingga tidak dapat diubah.');
            }
            return;
        }

        if (FINDUMB_MY_CLAIM_ACTIVE && FINDUMB_MY_CLAIM_ID) {
            window.location.href = "{{ route('messages') }}?claim=" + encodeURIComponent(FINDUMB_MY_CLAIM_ID);
            return;
        }

        if (FINDUMB_REPORT_STATUS !== 'open') {
            showToast('Laporan ini sudah tidak menerima pengajuan baru.');
            return;
        }

        if (FINDUMB_IS_GUEST) {
            window.location.href = "{{ route('login') }}?redirect=" + encodeURIComponent(window.location.pathname);
            return;
        }

        if (!FINDUMB_VERIFIED) {
            showToast('Verifikasi email kampus Anda terlebih dahulu untuk melanjutkan.');
            return;
        }

        if (FINDUMB_MY_CLAIM_BLOCKED) {
            showToast(FINDUMB_REPORT_TYPE === 'lost'
                ? 'Anda sudah pernah menghubungi laporan ini dan tidak dapat mengulanginya.'
                : 'Anda sudah pernah mengajukan klaim pada laporan ini dan tidak dapat mengulanginya.');
            return;
        }

        if (FINDUMB_REPORT_TYPE !== 'found') {
            if (!FINDUMB_CAN_CONTACT_OWNER) {
                showToast('Anda masih memiliki klaim atau konfirmasi temuan aktif pada laporan lain. Selesaikan atau batalkan terlebih dahulu.');
                return;
            }

            const primaryBtn = document.getElementById('btn-primary-action');
            if (primaryBtn) primaryBtn.disabled = true;

            try {
                if (window.FindUMB && typeof window.FindUMB.contactLostOwner === 'function') {
                    await window.FindUMB.contactLostOwner(currentReportId);
                    return;
                }

                const res = await fetch(`{{ url('/api/reports') }}/${encodeURIComponent(currentReportId)}/contact-owner`, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': window.FindUMB_CSRF || '',
                        'Accept': 'application/json',
                    },
                });
                const payload = await res.json().catch(() => ({}));
                if (!res.ok) throw new Error(payload.message || 'Gagal membuka percakapan dengan pemilik barang.');
                const claimId = payload?.data?.id;
                showToast(payload.message || 'Membuka percakapan...');
                window.location.href = claimId
                    ? "{{ route('messages') }}?claim=" + encodeURIComponent(claimId)
                    : "{{ route('messages') }}";
            } catch (err) {
                if (primaryBtn) primaryBtn.disabled = false;
                showToast(err.message || 'Gagal membuka percakapan dengan pemilik barang.');
            }
            return;
        }

        if (!FINDUMB_CAN_CLAIM) {
            showToast('Anda belum bisa mengajukan klaim: mungkin masih ada klaim aktif lain atau laporan ini sudah tidak menerima klaim.');
            return;
        }

        openClaimModal();
    }

    // ------------------------------------------------ modal ajukan klaim
    // DEC-027: klaim wajib menyertakan alasan; pertanyaan verifikasi dari
    // penemu (bila ada) wajib dijawab, dan foto bukti boleh dilampirkan.
    function openClaimModal() {
        const modal = document.getElementById('modal-claim-report');
        if (!modal) return;

        const question = (serverReport && serverReport.proof_question) ? String(serverReport.proof_question).trim() : '';
        const box = document.getElementById('claim-proof-question-box');
        const text = document.getElementById('claim-proof-question-text');
        const answerField = document.getElementById('claim-proof-answer');
        const answerLabel = document.getElementById('claim-proof-answer-label');

        if (box && text) {
            box.style.display = question ? 'block' : 'none';
            text.textContent = question;
        }

        if (answerField) {
            answerField.value = '';
            answerField.setAttribute('data-required', question ? '1' : '0');
        }

        if (answerLabel) {
            answerLabel.innerHTML = question
                ? 'Jawaban Verifikasi <span class="input-label-required">*</span>'
                : 'Jawaban Verifikasi <span style="color:#94a3b8;font-weight:500;">(opsional)</span>';
        }

        const reason = document.getElementById('claim-reason');
        if (reason) reason.value = '';

        const photo = document.getElementById('claim-photo');
        if (photo) photo.value = '';
        updateClaimPhotoLabel(photo);

        document.querySelectorAll('#modal-claim-report .field-error-msg').forEach(function (el) {
            el.classList.remove('show');
        });

        const submit = document.getElementById('btn-submit-claim');
        if (submit) {
            submit.disabled = false;
            submit.textContent = 'Kirim Klaim';
        }

        modal.classList.add('active');
        if (typeof lucide !== 'undefined') lucide.createIcons();
    }

    function closeClaimModal() {
        const modal = document.getElementById('modal-claim-report');
        if (modal) modal.classList.remove('active');
    }

    function updateClaimPhotoLabel(input) {
        const nameEl = document.getElementById('claim-photo-name');
        const clearBtn = document.getElementById('btn-clear-claim-photo');
        const errPhoto = document.getElementById('error-claim-photo');
        if (errPhoto) errPhoto.classList.remove('show');
        if (input && input.files && input.files[0]) {
            const file = input.files[0];
            if (nameEl) nameEl.textContent = file.name;
            if (clearBtn) clearBtn.classList.add('show');
        } else {
            if (nameEl) nameEl.textContent = 'Pilih foto bukti';
            if (clearBtn) clearBtn.classList.remove('show');
        }
    }

    function clearClaimPhoto() {
        const photo = document.getElementById('claim-photo');
        if (photo) photo.value = '';
        updateClaimPhotoLabel(photo);
    }

    async function submitClaimModal() {
        const reasonEl = document.getElementById('claim-reason');
        const answerEl = document.getElementById('claim-proof-answer');
        const photoEl = document.getElementById('claim-photo');
        const submit = document.getElementById('btn-submit-claim');

        const reason = reasonEl ? reasonEl.value.trim() : '';
        const answer = answerEl ? answerEl.value.trim() : '';
        const answerRequired = answerEl && answerEl.getAttribute('data-required') === '1';

        const errReason = document.getElementById('error-claim-reason');
        const errAnswer = document.getElementById('error-claim-proof-answer');
        const errPhoto = document.getElementById('error-claim-photo');

        [errReason, errAnswer, errPhoto].forEach(function (el) {
            if (el) el.classList.remove('show');
        });

        let invalid = false;

        if (reason.length < 10) {
            if (errReason) errReason.classList.add('show');
            invalid = true;
        }

        if ((answerRequired && answer.length < 10) || (answer !== '' && answer.length < 10)) {
            if (errAnswer) errAnswer.classList.add('show');
            invalid = true;
        }

        if (invalid) return;

        if (photoEl && photoEl.files && photoEl.files[0] && photoEl.files[0].size > 2 * 1024 * 1024) {
            if (errPhoto) errPhoto.classList.add('show');
            return;
        }

        if (submit) {
            submit.disabled = true;
            submit.textContent = 'Mengirim...';
        }

        const form = new FormData();
        form.append('claim_reason', reason);
        if (answer) form.append('proof_answer', answer);
        if (photoEl && photoEl.files && photoEl.files[0]) form.append('proof_attachment', photoEl.files[0]);

        try {
            const res = await fetch(`{{ url('/api/reports') }}/${currentReportId}/claims`, {
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN': window.FindUMB_CSRF || '',
                    'Accept': 'application/json',
                },
                body: form,
            });

            const payload = await res.json().catch(() => ({}));

            if (!res.ok) {
                const firstError = payload && payload.errors ? Object.values(payload.errors)[0][0] : null;
                throw new Error(firstError || payload.message || 'Klaim gagal diajukan.');
            }

            const claimId = payload?.data?.id;
            closeClaimModal();
            showToast('Klaim diajukan. Membuka percakapan...');
            window.location.href = claimId
                ? "{{ route('messages') }}?claim=" + claimId
                : "{{ route('messages') }}";
        } catch (err) {
            if (submit) {
                submit.disabled = false;
                submit.textContent = 'Kirim Klaim';
            }
            showToast(err.message || 'Klaim gagal diajukan.');
        }
    }

    // Data asli dari server (sumber utama). Mock di bawah hanya fallback
    // untuk halaman statis lama yang tidak lewat controller.
    const serverReport = @json($reportData ?? null);

    // Default Seed Reports for User
    // Data laporan langsung dari Supabase (di-render server, bukan mock localStorage).
    const SERVER_REPORTS = @json(array_filter([$reportData ?? null]) ? array_values(array_filter([$reportData ?? null])) : []);
    let SERVER_BOOKMARKS = @json($savedIds ?? []);
    // Nama kategori -> id di Supabase (buat update laporan).
    const CATEGORY_ID_MAP = @json($categories->mapWithKeys(fn ($c) => [$c->name => $c->id]));

    function getUserReports() {
        return Array.isArray(SERVER_REPORTS) ? SERVER_REPORTS : [];
    }

    function isMyReport(id) {
        const userReports = getUserReports();
        return userReports.some(r => String(r.id) === String(id));
    }

    // Built-in Mock Reports Catalog
    // (katalog mock dihapus — semua data dari Supabase)

    let activeReportData = null;

    // Load active report data
    function loadReportData() {
        // 1) Data asli dari server selalu menang (tidak ada kedip ganti barang).
        if (serverReport && String(serverReport.id) === String(currentReportId)) {
            activeReportData = serverReport;
            renderReportDetails(activeReportData);
            return;
        }

        // Tidak ada fallback mock: kalau server nggak punya datanya, jangan tampilkan apa pun.
        activeReportData = (SERVER_REPORTS || []).find(r => String(r.id) === String(currentReportId)) || null;
        if (!activeReportData) return;

        renderReportDetails(activeReportData);
    }

    function renderReportDetails(report) {
        if (!report) return;

        // Title & Document Title
        document.title = `${report.title} — Detail Laporan UMBFind`;
        const titleEl = document.getElementById('detail-title');
        if (titleEl) titleEl.textContent = report.title;

        // Hero Image
        const imgEl = document.getElementById('detail-hero-img');
        if (imgEl) {
            imgEl.src = report.image || 'https://images.unsplash.com/photo-1584438784894-089d6a62b8fa?w=800&auto=format&fit=crop&q=80';
            imgEl.alt = report.title;
        }

        // Status Badge
        const badgeEl = document.getElementById('detail-status-badge');
        if (badgeEl) {
            if (report.status === 'resolved' || report.status === 'completed') {
                badgeEl.className = 'badge-status badge-resolved';
                badgeEl.textContent = 'Selesai';
            } else if (report.type === 'found') {
                badgeEl.className = 'badge-status badge-found';
                badgeEl.textContent = 'Temuan';
            } else {
                badgeEl.className = 'badge-status badge-lost';
                badgeEl.textContent = 'Hilang';
            }
        }

        // Reporter & Post Date
        const repNameEl = document.getElementById('reporter-display-name');
        if (repNameEl) repNameEl.textContent = report.reporter_name || 'Civitas UMB';
        const postDateEl = document.getElementById('detail-post-date');
        if (postDateEl) {
            postDateEl.textContent = report.date_display || report.date || 'Baru Saja';
        }

        // Location with clean formatting
        const locEl = document.getElementById('detail-location');
        if (locEl) {
            locEl.textContent = report.location_full || report.location_campus || 'Kampus Meruya';
        }

        // Metric: Date
        const metricDateEl = document.getElementById('detail-date');
        const metricDateLabel = document.getElementById('label-prop-date');
        if (metricDateEl) metricDateEl.textContent = report.date_display || report.date || 'Hari Ini';
        if (metricDateLabel) {
            metricDateLabel.textContent = report.type === 'found' ? 'Tanggal Temuan:' : 'Tanggal Hilang:';
        }

        // Metric: Time
        const metricTimeEl = document.getElementById('detail-time');
        if (metricTimeEl) {
            if (report.time) {
                const cleanTime = report.time.replace(/^waktu\s*:\s*/i, '').trim();
                metricTimeEl.textContent = cleanTime;
            } else {
                metricTimeEl.textContent = 'Tidak ditentukan';
            }
        }

        // Metric: Category & Brand
        const catEl = document.getElementById('detail-category');
        if (catEl) catEl.textContent = report.category_label || report.category || 'Lainnya';
        const brandEl = document.getElementById('detail-brand');
        if (brandEl) {
            brandEl.textContent = report.brand ? report.brand : 'Sesuai Ciri Fisik';
        }

        // Metric: Storage Status
        const storageEl = document.getElementById('detail-storage');
        const storageRow = document.getElementById('row-prop-storage');
        if (storageEl && storageRow) {
            if (report.storage) {
                storageEl.textContent = report.storage;
                storageRow.style.display = 'flex';
            } else if (report.type === 'found') {
                storageEl.textContent = 'Saya Simpan Sendiri';
                storageRow.style.display = 'flex';
            } else {
                storageRow.style.display = 'none';
            }
        }

        // Features & Description
        const featEl = document.getElementById('detail-features');
        if (featEl) {
            featEl.textContent = (report.features || 'Tidak ada catatan deskripsi tambahan yang disertakan.').trim();
        }

        // Owner Checking Logic & status-aware primary action button
        const isOwner = serverReport ? !!report.is_mine : (isMyReport(report.id) || !!report.is_mine);
        const status = String(report.status || FINDUMB_REPORT_STATUS || 'open');
        const topBookmarkBtn = document.getElementById('btn-top-bookmark');
        const bottomBookmarkBtn = document.getElementById('btn-bookmark-action');
        const bottomDeleteBtn = document.getElementById('btn-action-delete-mine');
        const primaryBtn = document.getElementById('btn-primary-action');

        const setPrimaryBtn = (icon, label, disabled) => {
            if (!primaryBtn) return;
            primaryBtn.disabled = !!disabled;
            primaryBtn.classList.toggle('is-disabled', !!disabled);
            primaryBtn.innerHTML = `<i data-lucide="${icon}"></i><span id="btn-action-label">${escapeHtml(label)}</span>`;
        };

        if (isOwner) {
            if (topBookmarkBtn) topBookmarkBtn.style.display = 'none';
            if (bottomBookmarkBtn) bottomBookmarkBtn.style.display = 'none';
            if (bottomDeleteBtn) bottomDeleteBtn.style.display = (status === 'open') ? 'flex' : 'none';

            if (status === 'open') {
                setPrimaryBtn('edit-3', 'Edit Laporan', false);
            } else if (status === 'in_handover') {
                setPrimaryBtn('handshake', 'Sedang Serah Terima', true);
            } else if (status === 'resolved' || status === 'completed') {
                setPrimaryBtn('check-circle-2', 'Laporan Selesai', true);
            } else if (status === 'cancelled') {
                setPrimaryBtn('x-circle', 'Laporan Dibatalkan', true);
            } else {
                setPrimaryBtn('eye-off', 'Laporan Disembunyikan', true);
            }
        } else {
            const hideBookmark = ['resolved', 'completed', 'cancelled', 'hidden'].includes(status);
            if (topBookmarkBtn) topBookmarkBtn.style.display = hideBookmark ? 'none' : 'flex';
            if (bottomBookmarkBtn) bottomBookmarkBtn.style.display = hideBookmark ? 'none' : 'flex';
            if (bottomDeleteBtn) bottomDeleteBtn.style.display = 'none';

            if (FINDUMB_MY_CLAIM_ACTIVE && FINDUMB_MY_CLAIM_ID) {
                setPrimaryBtn('message-circle', 'Buka Percakapan', false);
            } else if (status === 'in_handover') {
                setPrimaryBtn('handshake', 'Sedang Serah Terima', true);
            } else if (status === 'resolved' || status === 'completed') {
                setPrimaryBtn('check-circle-2', 'Laporan Selesai', true);
            } else if (status === 'cancelled') {
                setPrimaryBtn('x-circle', 'Laporan Dibatalkan', true);
            } else if (status === 'hidden') {
                setPrimaryBtn('eye-off', 'Laporan Disembunyikan', true);
            } else if (FINDUMB_MY_CLAIM_BLOCKED) {
                setPrimaryBtn('ban', report.type === 'lost' ? 'Sudah Pernah Dihubungi' : 'Tidak Dapat Klaim Ulang', true);
            } else if (report.type === 'found') {
                setPrimaryBtn('shield-check', 'Ajukan Klaim Barang Ini', false);
            } else {
                setPrimaryBtn('message-circle', 'Saya Menemukan Barang Ini', false);
            }
            syncBookmarkButtonState();
        }

        if (typeof lucide !== 'undefined') {
            lucide.createIcons();
        }
    }

    // Options dropdown in detail floating header
    function toggleDetailOptions(event) {
        event.stopPropagation();
        const menu = document.getElementById('detail-options-menu');
        if (menu) {
            menu.classList.toggle('active');
        }
    }

    document.addEventListener('click', () => {
        const menu = document.getElementById('detail-options-menu');
        if (menu) menu.classList.remove('active');
    });

    // Detail Edit Modal Functions
    function openDetailEditModal() {
        const menu = document.getElementById('detail-options-menu');
        if (menu) menu.classList.remove('active');

        if (!activeReportData) return;
        document.getElementById('edit-report-id').value = activeReportData.id;
        document.getElementById('edit-title').value = activeReportData.title || '';
        const statusSelect = document.getElementById('edit-status');
        statusSelect.value = activeReportData.status === 'resolved' ? 'resolved' : (activeReportData.type || 'lost');
        Array.from(statusSelect.options).forEach(opt => {
            if (opt.value === 'lost') opt.disabled = (activeReportData.type === 'found');
            else if (opt.value === 'found') opt.disabled = (activeReportData.type === 'lost');
            else if (opt.value === 'resolved') opt.disabled = (activeReportData.type !== 'lost' && activeReportData.status !== 'resolved');
        });
        const editCategory = document.getElementById('edit-category');
        if (editCategory && activeReportData.category) {
            editCategory.value = activeReportData.category;
        }
        document.getElementById('edit-brand').value = activeReportData.brand || '';
        document.getElementById('edit-location').value = activeReportData.location_specific || activeReportData.location_full || activeReportData.location_campus || '';
        document.getElementById('edit-date').value = activeReportData.date || new Date().toISOString().split('T')[0];
        document.getElementById('edit-features').value = activeReportData.features || '';

        const modal = document.getElementById('modal-edit-report');
        if (modal) {
            modal.classList.add('active');
            modal.setAttribute('aria-hidden', 'false');
            if (typeof lucide !== 'undefined') lucide.createIcons();
        }
    }

    function closeDetailEditModal() {
        const modal = document.getElementById('modal-edit-report');
        if (modal) {
            modal.classList.remove('active');
            modal.setAttribute('aria-hidden', 'true');
        }
    }

    function handleSaveDetailEdit(event) {
        event.preventDefault();
        let reports = getUserReports();
        const target = activeReportData || reports.find(r => String(r.id) === String(currentReportId));
        if (!target) return;

        const statusVal = document.getElementById('edit-status').value;

        // Validate completion modal requirements
        if (statusVal === 'resolved' && target.status !== 'resolved') {
            openDetailEditStatusConfirmModal();
            return;
        }

        executeDetailSaveEditCommit();
    }

    function openDetailEditStatusConfirmModal() {
        const modal = document.getElementById('modal-edit-status-confirm');
        if (modal) {
            modal.classList.add('active');
            modal.setAttribute('aria-hidden', 'false');
            if (typeof lucide !== 'undefined') lucide.createIcons();
        }
    }

    function closeDetailEditStatusConfirmModal() {
        const modal = document.getElementById('modal-edit-status-confirm');
        if (modal) {
            modal.classList.remove('active');
            modal.setAttribute('aria-hidden', 'true');
        }
    }

    function executeDetailSaveEditWithStatusConfirm() {
        closeDetailEditStatusConfirmModal();
        executeDetailSaveEditCommit();
    }

    async function executeDetailSaveEditCommit() {
        const id = currentReportId;
        if (!id) return;

        const statusVal = document.getElementById('edit-status').value;
        const payload = {
            title: document.getElementById('edit-title').value.trim(),
            brand: document.getElementById('edit-brand').value.trim() || null,
            location: document.getElementById('edit-location').value.trim() || null,
            incident_date: document.getElementById('edit-date').value || null,
            description: document.getElementById('edit-features').value.trim() || null,
        };

        const catName = document.getElementById('edit-category').value;
        if (CATEGORY_ID_MAP[catName]) payload.category_id = CATEGORY_ID_MAP[catName];

        try {
            await window.FindUMB.saveReportEdit(id, payload, statusVal === 'resolved');
            closeDetailEditModal();
            showToast('✓ Laporan berhasil diperbarui!');
            setTimeout(() => window.location.reload(), 600);
        } catch (err) {
            showToast(err.message || 'Gagal memperbarui laporan.');
        }
    }

    function openDetailDeleteModal() {
        const menu = document.getElementById('detail-options-menu');
        if (menu) menu.classList.remove('active');
        const modal = document.getElementById('modal-delete-report');
        if (modal) {
            modal.classList.add('active');
            modal.setAttribute('aria-hidden', 'false');
            if (typeof lucide !== 'undefined') lucide.createIcons();
        }
    }

    function closeDetailDeleteModal() {
        const modal = document.getElementById('modal-delete-report');
        if (modal) {
            modal.classList.remove('active');
            modal.setAttribute('aria-hidden', 'true');
        }
    }

    function executeDetailDelete() {
        const id = currentReportId;
        if (!id) return;

        fetch(`{{ url('/api/reports') }}/${id}/cancel`, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': window.FindUMB_CSRF || '',
                'Accept': 'application/json',
            },
            body: JSON.stringify({ reason: 'Dibatalkan oleh pemilik laporan.' }),
        })
            .then(r => r.ok ? r.json() : Promise.reject(r))
            .then(() => {
                closeDetailDeleteModal();
                showToast('Laporan dibatalkan.');
                setTimeout(() => window.location.reload(), 600);
            })
            .catch(() => showToast('Gagal membatalkan laporan.'));
    }

    function formatDateIndo(dateStr) {
        if (!dateStr) return '';
        try {
            const parts = dateStr.split('-');
            if (parts.length === 3) {
                const months = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
                const day = parseInt(parts[2], 10);
                const month = months[parseInt(parts[1], 10) - 1];
                const year = parts[0];
                return `${day} ${month} ${year}`;
            }
        } catch(e) {}
        return dateStr;
    }

    // Navigation Back Handler
    function handleDetailBack(event) {
        if (event) {
            event.preventDefault();
        }

        const referrer = document.referrer;
        const currentOrigin = window.location.origin || (window.location.protocol + '//' + window.location.host);

        // 1. If user navigated from within the app (e.g. Search, Home, Messages) and not this exact URL
        if (referrer && referrer.startsWith(currentOrigin) && referrer !== window.location.href) {
            window.location.href = referrer;
            return;
        }

        // 2. If browser has history from the same origin
        if (window.history.length > 1 && referrer && referrer.startsWith(currentOrigin)) {
            window.history.back();
            setTimeout(() => {
                window.location.href = "{{ route('home') }}";
            }, 250);
            return;
        }

        // 3. Fallback direct navigation to Home
        window.location.href = "{{ route('home') }}";
    }

    // Share Handler
    function handleDetailShare() {
        const title = activeReportData ? activeReportData.title : 'Laporan Barang Temuan/Hilang';
        if (navigator.share) {
            navigator.share({
                title: `${title} — UMBFind`,
                text: `Lihat detail laporan ${title} di UMBFind (Campus Lost & Found).`,
                url: window.location.href
            }).catch(() => {});
        } else {
            navigator.clipboard.writeText(window.location.href).then(() => {
                showToast('Tautan laporan berhasil disalin!');
            }).catch(() => {
                showToast('Tautan siap dibagikan.');
            });
        }
    }

    // Stored Bookmarks Management
    function getStoredBookmarks() {
        return (SERVER_BOOKMARKS || []).map(String);
    }

    function setStoredBookmarks(bookmarks) {
        SERVER_BOOKMARKS = (bookmarks || []).map(String);
    }

    // Bookmark Toggle Handler
    function toggleDetailBookmark() {
        if (FINDUMB_IS_GUEST) {
            showToast('Masuk terlebih dahulu untuk menyimpan laporan.');
            return;
        }
        const topBtn = document.getElementById('btn-top-bookmark');
        const bottomBtn = document.getElementById('btn-bookmark-action');

        let bookmarks = getStoredBookmarks();
        const reportKey = String(currentReportId);
        const index = bookmarks.indexOf(reportKey);

        if (index > -1) {
            bookmarks.splice(index, 1);
            if (topBtn) topBtn.classList.remove('bookmarked');
            if (bottomBtn) bottomBtn.classList.remove('bookmarked');
            showToast('Laporan dihapus dari daftar tersimpan.');
        } else {
            bookmarks.push(reportKey);
            if (topBtn) topBtn.classList.add('bookmarked');
            if (bottomBtn) bottomBtn.classList.add('bookmarked');
            showToast('Laporan disimpan ke daftar tersimpan.');
        }

        setStoredBookmarks(bookmarks);
        fetch(`{{ url('/api/bookmarks') }}/${reportKey}`, {
            method: 'POST',
            headers: {
                'X-CSRF-TOKEN': window.FindUMB_CSRF || '',
                'Accept': 'application/json',
            },
        }).then(r => {
            if (!r.ok) showToast('Gagal menyimpan perubahan bookmark.');
        }).catch(() => {
            showToast('Gagal menyimpan perubahan bookmark.');
        });
    }

    function syncBookmarkButtonState() {
        const bookmarks = getStoredBookmarks();
        const isBookmarked = bookmarks.includes(String(currentReportId));
        const topBtn = document.getElementById('btn-top-bookmark');
        const bottomBtn = document.getElementById('btn-bookmark-action');

        if (topBtn) {
            topBtn.classList.toggle('bookmarked', isBookmarked);
        }
        if (bottomBtn) {
            bottomBtn.classList.toggle('bookmarked', isBookmarked);
        }
    }

    function showToast(message) {
        const toast = document.getElementById('toast-popup');
        if (toast) {
            toast.textContent = message;
            toast.classList.add('show');
            setTimeout(() => {
                toast.classList.remove('show');
            }, 2500);
        }
    }

    function escapeHtml(str) {
        if (!str) return '';
        return String(str)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#039;');
    }

    function initDetailPage() {
        loadReportData();
        const backBtn = document.getElementById('btn-detail-back');
        if (backBtn) {
            backBtn.addEventListener('click', handleDetailBack);
        }
        const params = new URLSearchParams(window.location.search);
        if (params.get('edit') === '1' && FINDUMB_IS_OWNER && FINDUMB_REPORT_STATUS === 'open') {
            openDetailEditModal();
        } else if (params.get('claim') === '1' && !FINDUMB_IS_OWNER && FINDUMB_CAN_CLAIM && FINDUMB_REPORT_TYPE === 'found') {
            openClaimModal();
        }
    }

    // Initialize immediately to prevent flash of static fallback
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initDetailPage);
    } else {
        initDetailPage();
    }
</script>
@endpush

