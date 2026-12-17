@foreach($items as $item)
    @php
        $isSubActive = ($highlight ?? true) && (
            !empty($item['active'])
                ? request()->routeIs($item['active'])
                : (request()->routeIs($activeRoute . '.*') && (
                    $currentQueryTab === ($item['tab'] ?? null) ||
                    (($item['tab'] ?? null) === 'users-management' && $currentQueryTab === 'users-list')
                ))
        );
    @endphp
    <a href="{{ $item['url'] ?? route($activeRoute . '.dashboard', ['tab' => $item['tab']]) }}"
       @if(empty($item['url'])) onclick="return handleSidebarTabClick(event, '{{ $role }}', '{{ $item['tab'] }}')" @endif
       data-sidebar-role="{{ ($highlight ?? true) ? $role : $role . '-ref' }}" @if(!empty($item['tab'])) data-sidebar-tab="{{ $item['tab'] }}" @endif
       title="{{ $item['label'] }}"
       class="sidebar-subitem flex items-center justify-between gap-2 h-[38px] px-3 rounded-[10px] text-[13px] transition-colors duration-150 {{ $isSubActive ? 'bg-[#1E4FA8] text-white font-semibold' : 'text-white/75 font-medium hover:bg-white/10 hover:text-white' }}">
        <span class="sidebar-item-inner flex items-center gap-2.5 min-w-0">
            <i data-lucide="{{ $item['icon'] }}" class="sidebar-collapsed-icon hidden w-[18px] h-[18px] shrink-0 {{ $isSubActive ? 'text-white' : 'text-white/75' }}"></i>
            <span class="sidebar-item-label truncate">{{ $item['label'] }}</span>
        </span>
        @if(!empty($item['badge']))
            <span class="sidebar-item-badge px-2 py-0.5 rounded-full bg-white/15 text-white text-[10.5px] font-semibold leading-none shrink-0">{{ $item['badge'] }}</span>
        @endif
    </a>
@endforeach
