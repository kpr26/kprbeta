@php
    $isEnergy = ($type ?? 'energy') === 'energy';
    $unitSym  = $isEnergy ? 'kWh' : 'm³';
    $canModify = auth()->user()->canModifyBillingData();
    $criteriaText = $isEnergy
        ? 'Kenaikan ≥ 100% (min +100 kWh) / lonjakan ≥ 2.000 kWh, atau penurunan ≥ 50% (min -100 kWh) / turun ke 0.'
        : 'Kenaikan ≥ 100% (min +5 m³) / lonjakan ≥ 25 m³, atau penurunan ≥ 50% (min -5 m³) / turun ke 0.';
@endphp

<div id="anomalyDetailModal" style="display:none; position:fixed; inset:0; z-index:9999; background:rgba(2,6,23,0.78); backdrop-filter:blur(4px); padding:20px; overflow-y:auto;" onclick="if(event.target===this) closeAnomalyModal();">
    <div style="max-width:1080px; margin:20px auto; background:var(--bg-card); border:1px solid var(--border-color); border-radius:var(--radius-md); box-shadow:0 24px 60px rgba(0,0,0,0.55); overflow:hidden;">
        <!-- Modal Header -->
        <div style="padding:18px 22px; border-bottom:1px solid var(--border-color); display:flex; justify-content:space-between; align-items:flex-start; gap:12px; background:linear-gradient(135deg, rgba(239,68,68,0.08), rgba(56,189,248,0.05));">
            <div>
                <h3 style="margin:0; font-size:1.1rem; font-weight:800; color:var(--text-primary); display:flex; align-items:center; gap:8px;">
                    <span>📊 Executive Summary: Anomali Pemakaian {{ $isEnergy ? 'Listrik (kWh)' : 'Air (m³)' }}</span>
                    <span class="badge" style="background:rgba(239,68,68,0.18); color:#f87171; border:1px solid rgba(239,68,68,0.35); font-size:0.75rem;">
                        {{ $anomalySummary['total'] ?? 0 }} Perlu Perhatian
                    </span>
                </h3>
                <p style="margin:4px 0 0; font-size:0.78rem; color:var(--text-secondary);">
                    Perbandingan <strong>{{ $namaBulan }} {{ $year }}</strong> terhadap <strong>{{ $anomalySummary['prev_label'] }}</strong> &bull; {{ $criteriaText }}
                </p>
            </div>
            <button type="button" onclick="closeAnomalyModal()" class="btn btn-sm" style="font-size:1.1rem; padding:4px 10px; line-height:1;" title="Tutup">
                &times;
            </button>
        </div>

        <!-- Filter Tabs & Search -->
        <div style="padding:12px 22px; border-bottom:1px solid var(--border-color); display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:10px; background:var(--bg-main);">
            <div style="display:flex; gap:8px; flex-wrap:wrap;">
                <button type="button" class="btn btn-sm anomaly-tab-btn active" data-filter="all" onclick="filterAnomalyTable('all', this)" style="font-weight:700; border-color:var(--accent); color:var(--accent-light);">
                    Semua ({{ $anomalySummary['total'] ?? 0 }})
                </button>
                <button type="button" class="btn btn-sm anomaly-tab-btn" data-filter="up" onclick="filterAnomalyTable('up', this)" style="font-weight:700; color:#f87171;">
                    ▲ Naik Drastis ({{ $anomalySummary['up_count'] ?? 0 }})
                </button>
                <button type="button" class="btn btn-sm anomaly-tab-btn" data-filter="down" onclick="filterAnomalyTable('down', this)" style="font-weight:700; color:#38bdf8;">
                    ▼ Turun Drastis ({{ $anomalySummary['down_count'] ?? 0 }})
                </button>
            </div>
            <div>
                <input type="text" id="anomalySearchInput" class="form-control" placeholder="Cari unit / tenant..." style="width:220px; padding:5px 10px; font-size:0.82rem;" oninput="filterAnomalySearch()">
            </div>
        </div>

        <!-- Table Content -->
        <div style="max-height:62vh; overflow-y:auto; overflow-x:auto;">
            <table class="table" style="width:100%; border-collapse:collapse;">
                <thead style="position:sticky; top:0; z-index:2; background:var(--bg-card);">
                    <tr style="border-bottom:2px solid var(--border-color); font-size:0.72rem; text-transform:uppercase; color:var(--text-muted); text-align:left;">
                        <th style="padding:10px 14px;">Unit &amp; Tenant</th>
                        <th style="padding:10px 10px; text-align:right;">Stand Awal</th>
                        <th style="padding:10px 10px; text-align:right;">Stand Akhir</th>
                        <th style="padding:10px 10px; text-align:right;">Pakai Bln Lalu</th>
                        <th style="padding:10px 10px; text-align:right;">Pakai Bln Ini</th>
                        <th style="padding:10px 12px; text-align:right;">Selisih &amp; Perubahan</th>
                        <th style="padding:10px 14px; text-align:right;">Aksi</th>
                    </tr>
                </thead>
                <tbody id="anomalyTableBody">
                    @forelse($anomalySummary['items'] ?? [] as $item)
                        @php
                            $t = $item->tenant;
                            $isUp = $item->direction === 'up';
                            $dirColor = $isUp ? '#f87171' : '#38bdf8';
                            $dirBg    = $isUp ? 'rgba(239,68,68,0.14)' : 'rgba(56,189,248,0.14)';
                            $arrow    = $isUp ? '▲' : '▼';
                            $sign     = $isUp ? '+' : '-';
                            $pctVal   = $item->pct !== null ? (float) $item->pct : ($isUp ? 100.0 : -100.0);
                            $pctNum   = rtrim(rtrim(number_format(abs($pctVal), 1, ',', '.'), '0'), ',');
                            $pctText  = ' (' . $sign . ($pctNum === '' ? '0' : $pctNum) . '%)';
                            $editRoute = $isEnergy
                                ? route('billing.energy.create', ['tenant_id' => $t->id, 'meter_type' => $item->meter_type, 'year' => $year, 'month' => $month])
                                : route('billing.water.create', ['tenant_id' => $t->id, 'year' => $year, 'month' => $month]);
                        @endphp
                        <tr class="anomaly-row" data-direction="{{ $item->direction }}" data-search="{{ strtolower($t->nama_tenant . ' ' . $t->unit_label) }}" style="border-bottom:1px solid var(--border-color); font-size:0.83rem;">
                            <td style="padding:10px 14px;">
                                <div style="display:flex; align-items:center; gap:6px; flex-wrap:wrap;">
                                    <a href="{{ route('billing.tenants.show', $t) }}" style="font-weight:700; color:var(--text-primary); text-decoration:none;" class="hover-accent">
                                        {{ $t->nama_tenant }}
                                    </a>
                                    @if($isEnergy && ($item->meter_type ?? 'regular') === 'ev')
                                        <span class="badge" style="background:rgba(56,189,248,0.15); color:#38bdf8; font-size:0.65rem; font-weight:700;">EV</span>
                                    @endif
                                </div>
                                <div style="font-size:0.72rem; color:var(--text-muted);">
                                    📍 {{ $t->unit_label }} &bull; {{ $item->petugas }} ({{ $item->tanggal }})
                                </div>
                            </td>
                            <td style="padding:10px 10px; text-align:right; font-family:monospace; color:var(--text-secondary);">
                                {{ $n($item->stand_awal) }}
                            </td>
                            <td style="padding:10px 10px; text-align:right; font-family:monospace; font-weight:700; color:{{ $isEnergy ? '#facc15' : '#38bdf8' }};">
                                {{ $n($item->stand_akhir) }}
                            </td>
                            <td style="padding:10px 10px; text-align:right; font-family:monospace; color:var(--text-secondary);">
                                {{ $n($item->prev_usage) }} {{ $unitSym }}
                            </td>
                            <td style="padding:10px 10px; text-align:right; font-family:monospace; font-weight:800; color:var(--text-primary);">
                                {{ $n($item->curr_usage) }} {{ $unitSym }}
                            </td>
                            <td style="padding:10px 12px; text-align:right;">
                                <span style="display:inline-flex; align-items:center; gap:4px; padding:3px 8px; border-radius:6px; background:{{ $dirBg }}; color:{{ $dirColor }}; font-family:monospace; font-weight:800; font-size:0.76rem; white-space:nowrap;">
                                    {{ $arrow }} {{ $sign }}{{ $n(abs($item->diff)) }} {{ $unitSym }}{{ $pctText }}
                                </span>
                            </td>
                            <td style="padding:10px 14px; text-align:right; white-space:nowrap;">
                                <div style="display:inline-flex; gap:6px;">
                                    @if($canModify)
                                        <a href="{{ $editRoute }}" class="btn btn-sm" style="padding:3px 8px; font-size:0.73rem; border-color:rgba(250,204,21,0.4); color:#facc15;" title="Periksa atau koreksi angka input">
                                            Periksa
                                        </a>
                                    @endif
                                    <a href="{{ route('billing.tenants.show', $t) }}" class="btn btn-sm" style="padding:3px 8px; font-size:0.73rem;" title="Lihat tren riwayat unit">
                                        Riwayat
                                    </a>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" style="padding:32px; text-align:center; color:var(--text-muted);">
                                ✅ Tidak ada unit dengan kenaikan atau penurunan drastis dibandingkan bulan {{ $anomalySummary['prev_label'] }}.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <!-- Modal Footer -->
        <div style="padding:12px 22px; border-top:1px solid var(--border-color); display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:8px; background:var(--bg-main); font-size:0.75rem; color:var(--text-muted);">
            <span>Diurutkan berdasarkan selisih perubahan terbesar. Klik <strong>Periksa</strong> untuk mengecek/memperbaiki angka stand atau <strong>Riwayat</strong> untuk melihat tren unit.</span>
            <button type="button" onclick="closeAnomalyModal()" class="btn btn-sm">Tutup</button>
        </div>
    </div>
</div>

@push('scripts')
<script>
    let currentAnomalyDirection = 'all';

    function openAnomalyModal() {
        const modal = document.getElementById('anomalyDetailModal');
        if (modal) {
            modal.style.display = 'block';
            document.body.style.overflow = 'hidden';
        }
    }

    function closeAnomalyModal() {
        const modal = document.getElementById('anomalyDetailModal');
        if (modal) {
            modal.style.display = 'none';
            document.body.style.overflow = '';
        }
    }

    function filterAnomalyTable(direction, btn) {
        currentAnomalyDirection = direction;
        document.querySelectorAll('.anomaly-tab-btn').forEach(b => {
            b.style.borderColor = '';
            b.classList.remove('active');
        });
        if (btn) {
            btn.classList.add('active');
            btn.style.borderColor = 'var(--accent)';
        }
        applyAnomalyFilters();
    }

    function filterAnomalySearch() {
        applyAnomalyFilters();
    }

    function applyAnomalyFilters() {
        const query = (document.getElementById('anomalySearchInput')?.value || '').toLowerCase().trim();
        document.querySelectorAll('#anomalyTableBody tr.anomaly-row').forEach(row => {
            const dir = row.dataset.direction;
            const hay = row.dataset.search || '';
            const matchDir = (currentAnomalyDirection === 'all') || (dir === currentAnomalyDirection);
            const matchSearch = !query || hay.includes(query);
            row.style.display = (matchDir && matchSearch) ? '' : 'none';
        });
    }

    document.addEventListener('keydown', function(e) {
        if (e.key === 'Escape') {
            closeAnomalyModal();
        }
    });
</script>
@endpush
