{{-- Reusable Pagination Bar (Seragam Admin & FigCraft V2 — Bersih Tanpa Dropdown Tampilkan) --}}
@php
    $pagerId = $pagerId ?? 'perfPager';
    $unitLabel = $unitLabel ?? 'data';
@endphp
<div id="{{ $pagerId }}" class="mt-3 pt-3 border-t border-[#F1F5F9] flex flex-col sm:flex-row sm:items-center justify-between gap-2.5 text-[12px]">
    <select id="{{ $pagerId }}-size" class="hidden" aria-hidden="true">
        <option value="10" selected>10 {{ $unitLabel }}</option>
    </select>
    <span id="{{ $pagerId }}-info" class="font-normal text-[#475569]">Menampilkan 0 {{ $unitLabel }}</span>
    <div id="{{ $pagerId }}-nav" class="flex items-center gap-1.5 flex-wrap justify-end"></div>
</div>
