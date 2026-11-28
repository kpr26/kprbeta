@push('scripts')
<script>
    function updateDayaPreview() {
        const inp = document.getElementById('dayaListrikInput');
        const hint = document.getElementById('dayaListrikHint');
        if (!inp || !hint) return;
        const kva = parseFloat(inp.value);
        if (isNaN(kva) || kva <= 0) {
            hint.textContent = '';
            return;
        }
        const va = Math.round(kva * 1000);
        const min40 = Math.round(kva * 40 * 100) / 100;
        hint.innerHTML = '= <strong>' + va.toLocaleString('id-ID') + ' VA</strong> &bull; Min 40 Jam: <strong style="color:#facc15;">' + min40.toLocaleString('id-ID', { minimumFractionDigits: 0, maximumFractionDigits: 2 }) + ' kWh</strong>';
    }
    document.addEventListener('DOMContentLoaded', updateDayaPreview);
</script>
@endpush
