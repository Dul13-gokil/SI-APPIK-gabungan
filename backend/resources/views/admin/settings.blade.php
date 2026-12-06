@extends('layouts.app')

@section('title', 'Pengaturan Sistem - SI-APPIK')
@section('header_title', 'Pengaturan Sistem')
@section('header_badge', 'Konfigurasi Mesin AI & Ambang Validasi')

@section('content')
@php
    $currentProvider = old('ai_cv_provider', $settings['ai_cv_provider'] ?? 'gemini');
    $currentModel = old('gemini_model', $settings['gemini_model'] ?? 'gemini-3.5-flash-lite');
    $hasGeminiKey = trim((string) ($settings['gemini_api_key'] ?? '')) !== '';
@endphp

<div class="pt-6 pb-4 space-y-5">
    @if(session('success'))
        <div class="rounded-[10px] border border-[#A7F3D0] bg-[#ECFDF5] p-4 text-xs font-semibold text-[#047857]">{{ session('success') }}</div>
    @endif
    @if($errors->any())
        <div class="rounded-[10px] border border-[#FECACA] bg-[#FEF2F2] p-4 text-xs font-semibold text-[#DC2626]">
            @foreach($errors->all() as $error)
                <div>{{ $error }}</div>
            @endforeach
        </div>
    @endif

    @if(! empty($settings['ai_last_failure_at']))
        <div class="rounded-[10px] border border-[#FDE68A] bg-[#FEF3C7] p-4 text-xs text-[#B45309]">
            Klasifikasi AI terakhir gagal pada {{ $settings['ai_last_failure_at'] }}.
            Laporan pada periode itu masuk antrean operator tanpa penilaian AI.
        </div>
    @endif

    <form method="POST" action="{{ route('admin.settings.update') }}" class="space-y-5 w-full">
        @csrf

        <!-- Kartu 1: CMS Model Gemini & Mesin AI (1:1 FigCraft Blue & Cream V2) -->
        <div class="rounded-[12px] border border-[#E6E2D8] bg-white p-5 sm:p-6 space-y-5 w-full">
            <div class="flex flex-wrap items-center justify-between gap-2 pb-3 border-b border-[#E6E2D8]">
                <div class="flex items-center gap-2.5">
                    <div class="w-[34px] h-[34px] rounded-[8px] bg-[#EAF2FA] text-[#3368A0] flex items-center justify-center shrink-0">
                        <i data-lucide="sparkles" class="w-4 h-4"></i>
                    </div>
                    <h3 class="font-outfit font-bold text-[16px] text-[#183654] leading-tight">CMS Model AI (Gemini &amp; Model Lokal)</h3>
                </div>
                <span class="h-[26px] px-3 rounded-full text-[11px] font-bold inline-flex items-center gap-1 {{ $hasGeminiKey ? 'bg-[#ECFDF5] text-[#047857]' : 'bg-[#FEF3C7] text-[#B45309]' }}">
                    {{ $hasGeminiKey ? '✓ Gemini API Key Terpasang' : 'Gemini API Key Belum Diisi' }}
                </span>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                <div>
                    <label class="block text-[11.5px] font-semibold text-[#49637A] mb-1.5">
                        Mesin AI Aktif
                    </label>
                    <select name="ai_cv_provider"
                            class="egov-select w-full h-[40px] text-[12.5px] font-medium rounded-[8px] border border-[#E6E2D8] px-3.5 pr-9 bg-[#FAF8F4] text-[#183654] focus:bg-white focus:border-[#3368A0] focus:outline-none transition">
                        <option value="gemini" {{ $currentProvider === 'gemini' ? 'selected' : '' }}>Google Gemini Vision (Otomatis Fallback Lokal)</option>
                        <option value="local" {{ $currentProvider === 'local' ? 'selected' : '' }}>Model Lokal (OpenCV / YOLOv8)</option>
                    </select>
                </div>

                <div>
                    <label class="block text-[11.5px] font-semibold text-[#49637A] mb-1.5">
                        Model Gemini
                    </label>
                    <select name="gemini_model"
                            class="egov-select w-full h-[40px] text-[12.5px] font-medium rounded-[8px] border border-[#E6E2D8] px-3.5 pr-9 bg-[#FAF8F4] text-[#183654] focus:bg-white focus:border-[#3368A0] focus:outline-none transition">
                        <option value="gemini-3.5-flash-lite" {{ $currentModel === 'gemini-3.5-flash-lite' ? 'selected' : '' }}>gemini-3.5-flash-lite (Rekomendasi)</option>
                        <option value="gemini-2.5-flash" {{ $currentModel === 'gemini-2.5-flash' ? 'selected' : '' }}>gemini-2.5-flash</option>
                        <option value="gemini-2.5-pro" {{ $currentModel === 'gemini-2.5-pro' ? 'selected' : '' }}>gemini-2.5-pro</option>
                        <option value="gemini-2.0-flash" {{ $currentModel === 'gemini-2.0-flash' ? 'selected' : '' }}>gemini-2.0-flash</option>
                    </select>
                </div>

                <div>
                    <label class="block text-[11.5px] font-semibold text-[#49637A] mb-1.5">
                        Gemini API Key
                    </label>
                    <input type="password" name="gemini_api_key"
                           value="{{ old('gemini_api_key', $settings['gemini_api_key'] ?? '') }}"
                           placeholder="Tempel API Key Gemini di sini"
                           autocomplete="off"
                           class="w-full h-[40px] text-xs font-mono rounded-[8px] border border-[#E6E2D8] px-3.5 bg-[#FAF8F4] text-[#183654] focus:bg-white focus:border-[#3368A0] focus:outline-none transition">
                </div>
            </div>
        </div>

        <!-- Kartu 2: Ambang AI & Radius Foto (1:1 FigCraft Blue & Cream V2) -->
        <div class="rounded-[12px] border border-[#E6E2D8] bg-white p-5 sm:p-6 space-y-5 w-full">
            <div class="flex items-center gap-2.5 pb-3 border-b border-[#E6E2D8]">
                <div class="w-[34px] h-[34px] rounded-[8px] bg-[#EAF2FA] text-[#3368A0] flex items-center justify-center shrink-0">
                    <i data-lucide="sliders-horizontal" class="w-4 h-4"></i>
                </div>
                <h3 class="font-outfit font-bold text-[16px] text-[#183654] leading-tight">Ambang AI &amp; Radius Foto</h3>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label class="block text-[11.5px] font-semibold text-[#49637A] mb-1.5">
                        Ambang verifikasi otomatis (0,50 - 0,99) *
                    </label>
                    <input type="number" step="0.01" min="0.50" max="0.99" name="ai_verify_threshold" required
                           value="{{ old('ai_verify_threshold', $settings['ai_verify_threshold']) }}"
                           class="w-full h-[40px] text-[13px] font-semibold rounded-[8px] border border-[#E6E2D8] px-3.5 bg-[#FAF8F4] text-[#183654] focus:bg-white focus:border-[#3368A0] focus:outline-none transition">
                </div>

                <div>
                    <label class="block text-[11.5px] font-semibold text-[#49637A] mb-1.5">
                        Ambang pemeriksaan hasil kerja oleh AI (0,50 - 0,99) *
                    </label>
                    <input type="number" step="0.01" min="0.50" max="0.99" name="ai_completion_threshold" required
                           value="{{ old('ai_completion_threshold', $settings['ai_completion_threshold']) }}"
                           class="w-full h-[40px] text-[13px] font-semibold rounded-[8px] border border-[#E6E2D8] px-3.5 bg-[#FAF8F4] text-[#183654] focus:bg-white focus:border-[#3368A0] focus:outline-none transition">
                </div>
            </div>

            <div class="rounded-[10px] border border-[#E6E2D8] bg-[#FAF8F4] px-4 py-3.5">
                <label class="flex items-center gap-3 cursor-pointer">
                    <input type="checkbox" name="photo_radius_require_location" value="1"
                           {{ old('photo_radius_require_location', $settings['photo_radius_require_location']) ? 'checked' : '' }}
                           class="w-4 h-4 rounded border-[#CBD5E1] accent-[#3368A0]">
                    <span class="block text-[12.5px] font-semibold text-[#183654]">Wajibkan lokasi GPS saat mengirim bukti pengerjaan</span>
                </label>
            </div>

            <div class="flex items-center justify-end gap-2.5 pt-3 border-t border-[#E6E2D8]">
                <a href="{{ route('admin.dashboard') }}"
                   class="h-[38px] px-4 rounded-[8px] bg-white hover:bg-[#FAF8F4] text-[#183654] border border-[#E6E2D8] text-[12.5px] font-semibold inline-flex items-center transition">
                    Batal
                </a>
                <button type="submit"
                        class="h-[38px] px-5 rounded-[8px] bg-[#3368A0] hover:bg-[#183654] text-white text-[12.5px] font-bold inline-flex items-center gap-1.5 transition cursor-pointer">
                    <i data-lucide="save" class="w-3.5 h-3.5"></i>
                    <span>Simpan Pengaturan</span>
                </button>
            </div>
        </div>
    </form>
</div>
@endsection
