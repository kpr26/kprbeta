@php
    $sz = (int) ($size ?? 18);
    $brandKey = $brand ?? 'schindler';
    $uid = 'lg_' . $brandKey . '_' . \Illuminate\Support\Str::random(6);
@endphp
@if($brandKey === 'schindler')
<span style="display:inline-flex; align-items:center; justify-content:center; width:{{ $sz }}px; height:{{ $sz }}px; flex-shrink:0;" aria-hidden="true" title="Schindler">
    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" width="{{ $sz }}" height="{{ $sz }}">
        <defs>
            <linearGradient id="schRing_{{ $uid }}" x1="15%" y1="10%" x2="85%" y2="90%">
                <stop offset="0%" stop-color="#f8fafc"/>
                <stop offset="48%" stop-color="#cbd5e1"/>
                <stop offset="100%" stop-color="#64748b"/>
            </linearGradient>
            <linearGradient id="schTriL_{{ $uid }}" x1="0%" y1="0%" x2="100%" y2="100%">
                <stop offset="0%" stop-color="#94a3b8"/>
                <stop offset="100%" stop-color="#475569"/>
            </linearGradient>
            <linearGradient id="schTriR_{{ $uid }}" x1="0%" y1="0%" x2="100%" y2="100%">
                <stop offset="0%" stop-color="#cbd5e1"/>
                <stop offset="100%" stop-color="#64748b"/>
            </linearGradient>
            <clipPath id="schClip_{{ $uid }}">
                <circle cx="12" cy="12" r="10.4"/>
            </clipPath>
            <mask id="schMask_{{ $uid }}">
                <circle cx="12" cy="12" r="10.4" fill="#ffffff"/>
                <circle cx="12" cy="11.2" r="5.15" fill="#000000"/>
            </mask>
        </defs>
        {{-- Ring luar metalik perak khas Schindler --}}
        <circle cx="12" cy="12" r="10.4" fill="url(#schRing_{{ $uid }})" stroke="#64748b" stroke-width="0.7" mask="url(#schMask_{{ $uid }})"/>
        {{-- Potongan segitiga menghadap ke atas di tengah lingkaran --}}
        <g clip-path="url(#schClip_{{ $uid }})">
            <polygon points="12,11.2 4.4,22.4 12,22.4" fill="url(#schTriL_{{ $uid }})"/>
            <polygon points="12,11.2 12,22.4 19.6,22.4" fill="url(#schTriR_{{ $uid }})"/>
            <polyline points="5.2,21.2 12,11.2 18.8,21.2" fill="none" stroke="#334155" stroke-width="0.7" stroke-linejoin="round"/>
        </g>
        <circle cx="12" cy="12" r="10.4" fill="none" stroke="#94a3b8" stroke-width="0.75"/>
    </svg>
</span>
@else
<span style="display:inline-flex; align-items:center; justify-content:center; width:{{ $sz }}px; height:{{ $sz }}px; flex-shrink:0;" aria-hidden="true" title="Hyundai">
    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" width="{{ $sz }}" height="{{ $sz }}">
        {{-- Segitiga belakang kuning-emas khas Hyundai Elevator --}}
        <polygon points="10.2,3.2 2.2,20.2 6.8,20.2 12.2,8.4" fill="#eab308"/>
        {{-- Segitiga utama hijau khas Hyundai Elevator --}}
        <polygon points="13.4,3.2 5.3,20.2 21.8,20.2" fill="#2e7d32"/>
    </svg>
</span>
@endif
