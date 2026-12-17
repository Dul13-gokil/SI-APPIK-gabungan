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
        <div class="rounded-[14px] bg-[#ECFDF5] shadow-[0_4px_16px_rgba(4,120,87,0.08)] p-4 text-xs font-semibold text-[#047857]">{{ session('success') }}</div>
    @endif
    @if($errors->any())
        <div class="rounded-[14px] bg-[#FEF2F2] shadow-[0_4px_16px_rgba(220,38,38,0.08)] p-4 text-xs font-semibold text-[#DC2626] space-y-1">
            @foreach($errors->all() as $error)
                <div>{{ $error }}</div>
            @endforeach
        </div>
    @endif

    @if(! empty($settings['ai_last_failure_at']))
        <div class="rounded-[14px] bg-[#FEF2F2] shadow-[0_4px_16px_rgba(153,27,27,0.08)] p-4 text-xs font-medium text-[#991B1B]">
            Klasifikasi AI terakhir gagal pada {{ $settings['ai_last_failure_at'] }}.
            Laporan pada periode itu masuk antrean operator tanpa penilaian AI.
        </div>
    @endif

    <form method="POST" action="{{ route('admin.settings.update') }}" class="space-y-5 w-full">
        @csrf

        <!-- Kartu 1: CMS Model Gemini & Mesin AI (Borderless Modern Clean UI) -->
        <div class="rounded-[16px] bg-white shadow-[0_6px_26px_rgba(15,23,42,0.05)] p-5 sm:p-6 space-y-5 w-full">
            <div class="flex flex-wrap items-center justify-between gap-2 pb-4 border-b border-[#F1F5F9]">
                <div>
                    <h3 class="font-outfit font-bold text-[16px] text-[#0F172A] leading-tight">CMS Model AI (Gemini &amp; Model Lokal)</h3>
                    <p class="text-[11.5px] text-[#64748B] mt-0.5">Konfigurasi mesin deteksi utama serta kredensial Gemini Vision.</p>
                </div>
                <span class="h-[26px] px-3 rounded-full text-[11px] font-bold inline-flex items-center gap-1 {{ $hasGeminiKey ? 'bg-[#ECFDF5] text-[#047857]' : 'bg-[#F1F5F9] text-[#475569]' }}">
                    {{ $hasGeminiKey ? '✓ Gemini API Key Terpasang' : 'Gemini API Key Belum Diisi' }}
                </span>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                <div>
                    <label class="block text-[11.5px] font-semibold text-[#475569] mb-1.5">
                        Mesin AI Aktif
                    </label>
                    <select name="ai_cv_provider"
                            class="w-full h-[42px] text-[13px] font-medium rounded-[10px] border-0 px-3.5 bg-[#F1F5F9] text-[#0F172A] focus:bg-[#EEF3FA] focus:outline-none transition">
                        <option value="gemini" {{ $currentProvider === 'gemini' ? 'selected' : '' }}>Google Gemini Vision (Otomatis Fallback Lokal)</option>
                        <option value="local" {{ $currentProvider === 'local' ? 'selected' : '' }}>Model Lokal (OpenCV / YOLOv8)</option>
                    </select>
                </div>

                <div>
                    <label class="block text-[11.5px] font-semibold text-[#475569] mb-1.5">
                        Model Gemini
                    </label>
                    <select name="gemini_model"
                            class="w-full h-[42px] text-[13px] font-medium rounded-[10px] border-0 px-3.5 bg-[#F1F5F9] text-[#0F172A] focus:bg-[#EEF3FA] focus:outline-none transition">
                        <option value="gemini-3.5-flash-lite" {{ $currentModel === 'gemini-3.5-flash-lite' ? 'selected' : '' }}>gemini-3.5-flash-lite (Rekomendasi)</option>
                        <option value="gemini-2.5-flash" {{ $currentModel === 'gemini-2.5-flash' ? 'selected' : '' }}>gemini-2.5-flash</option>
                        <option value="gemini-2.5-pro" {{ $currentModel === 'gemini-2.5-pro' ? 'selected' : '' }}>gemini-2.5-pro</option>
                        <option value="gemini-2.0-flash" {{ $currentModel === 'gemini-2.0-flash' ? 'selected' : '' }}>gemini-2.0-flash</option>
                    </select>
                </div>

                <div>
                    <label class="block text-[11.5px] font-semibold text-[#475569] mb-1.5">
                        Gemini API Key
                    </label>
                    <input type="password" name="gemini_api_key"
                           value="{{ old('gemini_api_key', $settings['gemini_api_key'] ?? '') }}"
                           placeholder="Tempel API Key Gemini di sini"
                           autocomplete="off"
                           class="w-full h-[42px] text-xs font-mono rounded-[10px] border-0 px-3.5 bg-[#F1F5F9] text-[#0F172A] placeholder:text-[#64748B] focus:bg-[#EEF3FA] focus:outline-none transition">
                </div>
            </div>
        </div>

        <!-- Kartu 2: Ambang AI & Radius Foto (Borderless Modern Clean UI) -->
        <div class="rounded-[16px] bg-white shadow-[0_6px_26px_rgba(15,23,42,0.05)] p-5 sm:p-6 space-y-5 w-full">
            <div class="pb-4 border-b border-[#F1F5F9]">
                <h3 class="font-outfit font-bold text-[16px] text-[#0F172A] leading-tight">Ambang AI &amp; Radius Foto</h3>
                <p class="text-[11.5px] text-[#64748B] mt-0.5">Atur batas kepercayaan klasifikasi otomatis serta validasi koordinat GPS lapangan.</p>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label class="block text-[11.5px] font-semibold text-[#475569] mb-1.5">
                        Ambang verifikasi otomatis (0,50 - 0,99) *
                    </label>
                    <input type="number" step="0.01" min="0.50" max="0.99" name="ai_verify_threshold" required
                           value="{{ old('ai_verify_threshold', $settings['ai_verify_threshold']) }}"
                           class="w-full h-[42px] text-[13px] font-semibold rounded-[10px] border-0 px-3.5 bg-[#F1F5F9] text-[#0F172A] focus:bg-[#EEF3FA] focus:outline-none transition">
                </div>

                <div>
                    <label class="block text-[11.5px] font-semibold text-[#475569] mb-1.5">
                        Ambang pemeriksaan hasil kerja oleh AI (0,50 - 0,99) *
                    </label>
                    <input type="number" step="0.01" min="0.50" max="0.99" name="ai_completion_threshold" required
                           value="{{ old('ai_completion_threshold', $settings['ai_completion_threshold']) }}"
                           class="w-full h-[42px] text-[13px] font-semibold rounded-[10px] border-0 px-3.5 bg-[#F1F5F9] text-[#0F172A] focus:bg-[#EEF3FA] focus:outline-none transition">
                </div>
            </div>

            <div class="rounded-[12px] bg-[#F8FAFC] px-4 py-3.5">
                <label class="siappik-check-label group">
                    <input type="checkbox" name="photo_radius_require_location" value="1"
                           {{ old('photo_radius_require_location', $settings['photo_radius_require_location']) ? 'checked' : '' }}
                           class="siappik-check-input">
                    <span class="siappik-check-box" aria-hidden="true">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"/></svg>
                    </span>
                    <span class="block text-[12.5px] font-semibold text-[#0F172A]">Wajibkan lokasi GPS saat mengirim bukti pengerjaan</span>
                </label>
            </div>

            <div class="flex items-center justify-end gap-2.5 pt-4 border-t border-[#F1F5F9]">
                <a href="{{ route('admin.dashboard') }}"
                   class="h-[38px] px-5 rounded-full bg-[#334155] hover:bg-[#1E293B] text-white text-[12.5px] font-semibold inline-flex items-center transition">
                    Batal
                </a>
                <button type="submit"
                        class="h-[38px] px-5 rounded-full bg-[#1E4FA8] hover:bg-[#173F88] text-white text-[12.5px] font-bold inline-flex items-center gap-1.5 transition cursor-pointer">
                    <i data-lucide="save" class="w-3.5 h-3.5"></i>
                    <span>Simpan Pengaturan</span>
                </button>
            </div>
        </div>
    </form>
</div>
@endsection
