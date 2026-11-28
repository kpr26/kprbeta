@php
    $hasAnom = ($anomalySummary['total'] ?? 0) > 0;
@endphp
<div role="button" tabindex="0" onclick="openAnomalyModal()" onkeydown="if(event.key==='Enter'||event.key===' '){event.preventDefault();openAnomalyModal();}"
     title="Klik untuk melihat detail unit dengan kenaikan atau penurunan pemakaian drastis"
     style="background:var(--bg-card); border:1px solid {{ $hasAnom ? 'rgba(239,68,68,0.45)' : 'rgba(34,197,94,0.35)' }}; border-radius:var(--radius-md); padding:16px; cursor:pointer; transition:transform 0.15s ease, border-color 0.15s ease, box-shadow 0.15s ease; position:relative;"
     onmouseover="this.style.transform='translateY(-2px)'; this.style.boxShadow='0 6px 18px rgba(0,0,0,0.22)';"
     onmouseout="this.style.transform=''; this.style.boxShadow='';">
    <div style="display:flex; justify-content:space-between; align-items:center; gap:8px;">
        <span style="font-size:0.75rem; font-weight:700; color:{{ $hasAnom ? '#f87171' : 'var(--success)' }}; text-transform:uppercase;">
            {{ $hasAnom ? '⚠️ Anomali Pemakaian' : '✅ Anomali Pemakaian' }}
        </span>
        <span style="font-size:0.68rem; font-weight:700; color:var(--accent-light); background:rgba(56,189,248,0.12); padding:2px 7px; border-radius:999px;">
            Detail &rarr;
        </span>
    </div>

    <div style="font-size:1.6rem; font-weight:800; color:{{ $hasAnom ? '#f87171' : 'var(--success)' }}; font-family:monospace; margin-top:4px;">
        {{ $anomalySummary['total'] ?? 0 }}
        <span style="font-size:0.9rem; font-weight:normal; color:var(--text-secondary);">Unit Anomali</span>
    </div>

    <div style="font-size:0.74rem; color:var(--text-secondary); margin-top:5px; display:flex; align-items:center; flex-wrap:wrap; gap:10px;">
        <span style="color:#f87171; font-weight:700;">▲ {{ $anomalySummary['up_count'] ?? 0 }} Naik Drastis</span>
        <span style="color:#38bdf8; font-weight:700;">▼ {{ $anomalySummary['down_count'] ?? 0 }} Turun Drastis</span>
    </div>
</div>
