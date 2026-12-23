@extends('public.layouts.app', ['title' => 'Kalkulator Zakat', 'hideBack' => false])

@section('content')
@php
    $primaryZakatCampaign = $zakatCampaigns->first();
    $primaryDonateBaseUrl = $primaryZakatCampaign
        ? route('public.campaigns.donate', $primaryZakatCampaign->slug)
        : route('public.program');
@endphp
<section class="phzakat">
    <header class="phreg__topbar">
        <a class="phreg__topbtn" href="{{ route('public.home') }}" aria-label="Kembali ke beranda">
            <span class="material-symbols-outlined" aria-hidden="true">arrow_back</span>
        </a>
        <h1>Kalkulator Zakat</h1>
        <a class="phreg__topbtn" href="{{ route('public.help') }}" aria-label="Bantuan kalkulator zakat">
            <span class="material-symbols-outlined" aria-hidden="true">help_outline</span>
        </a>
    </header>

    <div class="phzakat__body">
        {{-- Banner Info Syariah --}}
        <div class="phzakat__banner">
            <span class="phzakat__banner-ico">
                <span class="material-symbols-outlined" aria-hidden="true">calculate</span>
            </span>
            <p>Hitung kewajiban zakat Anda secara akurat sesuai ketentuan syariah (2,5%) dan salurkan langsung ke mustahik.</p>
        </div>

        {{-- Segmented Tabs: Profesi / Maal / Fitrah --}}
        <div class="phzakat__tabs" role="tablist" aria-label="Jenis zakat">
            <button type="button" role="tab" aria-selected="false" data-zakat-tab="profesi" onclick="phZakatSwitchTab('profesi', this)">Profesi</button>
            <button type="button" role="tab" aria-selected="true" class="is-active" data-zakat-tab="maal" onclick="phZakatSwitchTab('maal', this)">Maal</button>
            <button type="button" role="tab" aria-selected="false" data-zakat-tab="fitrah" onclick="phZakatSwitchTab('fitrah', this)">Fitrah</button>
        </div>

        {{-- Form Tab: MAAL --}}
        <div class="phzakat__fields" id="zakat-panel-maal">
            <div class="phzakat__field">
                <label for="zm-tabungan">Tabungan / Deposito / Giro</label>
                <div class="phzakat__money"><span>Rp</span><input id="zm-tabungan" type="text" inputmode="numeric" value="60.000.000" oninput="phZakatFormatAndCalc(this)"></div>
            </div>
            <div class="phzakat__field">
                <label for="zm-emas">Emas, Perak &amp; Surat Berharga</label>
                <div class="phzakat__money"><span>Rp</span><input id="zm-emas" type="text" inputmode="numeric" value="35.000.000" oninput="phZakatFormatAndCalc(this)"></div>
            </div>
            <div class="phzakat__field">
                <label for="zm-aset">Aset / Properti Investasi</label>
                <div class="phzakat__money"><span>Rp</span><input id="zm-aset" type="text" inputmode="numeric" value="0" oninput="phZakatFormatAndCalc(this)"></div>
            </div>
            <div class="phzakat__field">
                <label for="zm-hutang">Hutang Jatuh Tempo</label>
                <div class="phzakat__money"><span>Rp</span><input id="zm-hutang" type="text" inputmode="numeric" value="5.000.000" oninput="phZakatFormatAndCalc(this)"></div>
            </div>
        </div>

        {{-- Form Tab: PROFESI --}}
        <div class="phzakat__fields" id="zakat-panel-profesi" hidden>
            <div class="phzakat__field">
                <label for="zp-gaji">Penghasilan / Gaji per Bulan</label>
                <div class="phzakat__money"><span>Rp</span><input id="zp-gaji" type="text" inputmode="numeric" value="10.000.000" oninput="phZakatFormatAndCalc(this)"></div>
            </div>
            <div class="phzakat__field">
                <label for="zp-bonus">Pendapatan Lain / Bonus per Bulan</label>
                <div class="phzakat__money"><span>Rp</span><input id="zp-bonus" type="text" inputmode="numeric" value="0" oninput="phZakatFormatAndCalc(this)"></div>
            </div>
            <div class="phzakat__field">
                <label for="zp-hutang">Pengeluaran Pokok / Hutang Jatuh Tempo</label>
                <div class="phzakat__money"><span>Rp</span><input id="zp-hutang" type="text" inputmode="numeric" value="0" oninput="phZakatFormatAndCalc(this)"></div>
            </div>
        </div>

        {{-- Form Tab: FITRAH --}}
        <div class="phzakat__fields" id="zakat-panel-fitrah" hidden>
            <div class="phzakat__field">
                <label for="zf-jiwa">Jumlah Jiwa (Orang)</label>
                <div class="phzakat__money"><span>Org</span><input id="zf-jiwa" type="number" min="1" max="100" value="1" oninput="phZakatCalc()"></div>
            </div>
            <div class="phzakat__field">
                <label for="zf-beras">Nominal Zakat Fitrah per Jiwa (Setara 2,5 kg Beras)</label>
                <div class="phzakat__money"><span>Rp</span><input id="zf-beras" type="text" inputmode="numeric" value="45.000" oninput="phZakatFormatAndCalc(this)"></div>
            </div>
        </div>

        {{-- Nisab Info Row --}}
        <div class="phzakat__nisab-row" id="zakat-nisab-row">
            <span><span class="material-symbols-outlined" aria-hidden="true">info</span> <span id="zakat-nisab-label">Nisab Tahunan (85g Emas)</span></span>
            <b id="zakat-nisab-val">Rp {{ number_format($nisabAnnual, 0, ',', '.') }}</b>
        </div>

        {{-- Ringkasan Zakat Card --}}
        <div class="phzakat__summary">
            <div class="phzakat__sum-head">
                <h2>Ringkasan Zakat</h2>
                <span class="phzakat__status-pill is-reached" id="zakat-status-pill">Sudah Mencapai Nisab</span>
            </div>

            <div class="phzakat__sum-box">
                <div class="phzakat__sum-row">
                    <span id="zakat-base-label">Harta Bersih</span>
                    <b id="zakat-base-val">Rp 90.000.000</b>
                </div>
                <div class="phzakat__sum-row phzakat__sum-row--total">
                    <strong id="zakat-total-label">Total Zakat (2,5%)</strong>
                    <span class="phzakat__total-num" id="zakat-total-val">Rp 2.250.000</span>
                </div>
            </div>

            <a class="phzakat__cta" id="zakat-cta-link" href="{{ $primaryDonateBaseUrl }}?amount=2250000" data-base-url="{{ $primaryDonateBaseUrl }}">
                <span>Tunaikan Zakat Sekarang</span>
                <span class="material-symbols-outlined" aria-hidden="true">arrow_forward</span>
            </a>
        </div>

        {{-- Pilihan Program Zakat --}}
        <div class="phzakat__programs">
            <div class="phzakat__prog-head">
                <h3>Pilihan Program Zakat</h3>
                <p>Salurkan zakat Anda ke program terverifikasi</p>
            </div>

            <div class="phzakat__prog-list">
                @forelse ($zakatCampaigns as $campaign)
                    @php
                        $collected = (int) $campaign->collected_amount;
                        $target = max(1, (int) $campaign->target_amount);
                        $pct = min(100, (int) round(($collected / $target) * 100));
                        $days = $campaign->deadline_at ? max(0, (int) now()->startOfDay()->diffInDays($campaign->deadline_at->startOfDay(), false)) : null;
                    @endphp
                    <a class="phzakat__prog-card" href="{{ route('public.campaigns.donate', $campaign->slug) }}" data-zakat-program-link data-base-url="{{ route('public.campaigns.donate', $campaign->slug) }}">
                        <div class="phzakat__prog-thumb">
                            @if ($campaign->cover_url)
                                <img src="{{ $campaign->cover_url }}" alt="{{ $campaign->title }}" loading="lazy">
                            @else
                                <span class="material-symbols-outlined" aria-hidden="true">volunteer_activism</span>
                            @endif
                        </div>
                        <div class="phzakat__prog-info">
                            <h4>{{ $campaign->title }}</h4>
                            <small class="phzakat__prog-org">{{ $campaign->organization?->name ?? 'Salamaid Peduli' }}</small>
                            <div class="ph-meter"><span style="width:{{ max(4, $pct) }}%;"></span></div>
                            <div class="phzakat__prog-foot">
                                <div>
                                    <b>Rp {{ number_format($collected, 0, ',', '.') }}</b>
                                    <small>Donasi Terkumpul</small>
                                </div>
                                <div style="text-align:right;">
                                    <b>{{ $days === null ? '∞' : $days.' hari' }}</b>
                                    <small>Status</small>
                                </div>
                            </div>
                        </div>
                    </a>
                @empty
                    <p class="ph-empty">Belum ada program zakat aktif saat ini.</p>
                @endforelse
            </div>
        </div>
    </div>
</section>

<script>
(function () {
    var activeTab = 'maal';
    var NISAB_ANNUAL = {{ (int) $nisabAnnual }};
    var NISAB_MONTHLY = Math.round(NISAB_ANNUAL / 12);

    function parseNum(id) {
        var el = document.getElementById(id);
        if (!el) return 0;
        var digits = String(el.value || '').replace(/[^0-9]/g, '');
        return digits ? parseInt(digits, 10) : 0;
    }

    function fmtRp(n) {
        return 'Rp ' + Math.max(0, Math.round(n)).toLocaleString('id-ID');
    }

    window.phZakatFormatAndCalc = function (input) {
        var digits = String(input.value || '').replace(/[^0-9]/g, '');
        input.value = digits ? parseInt(digits, 10).toLocaleString('id-ID') : '0';
        window.phZakatCalc();
    };

    window.phZakatSwitchTab = function (tab, btn) {
        activeTab = tab;
        document.querySelectorAll('[data-zakat-tab]').forEach(function (b) {
            var active = b === btn;
            b.classList.toggle('is-active', active);
            b.setAttribute('aria-selected', active ? 'true' : 'false');
        });
        ['maal', 'profesi', 'fitrah'].forEach(function (k) {
            var panel = document.getElementById('zakat-panel-' + k);
            if (panel) panel.hidden = (k !== tab);
        });
        window.phZakatCalc();
    };

    window.phZakatCalc = function () {
        var base = 0;
        var zakat = 0;
        var reached = false;
        var nisabRow = document.getElementById('zakat-nisab-row');
        var nisabLabel = document.getElementById('zakat-nisab-label');
        var nisabVal = document.getElementById('zakat-nisab-val');
        var baseLabel = document.getElementById('zakat-base-label');
        var totalLabel = document.getElementById('zakat-total-label');
        var statusPill = document.getElementById('zakat-status-pill');

        if (activeTab === 'maal') {
            nisabRow.hidden = false;
            nisabLabel.textContent = 'Nisab Tahunan (85g Emas)';
            nisabVal.textContent = fmtRp(NISAB_ANNUAL);
            baseLabel.textContent = 'Harta Bersih';
            totalLabel.textContent = 'Total Zakat (2,5%)';
            base = Math.max(0, parseNum('zm-tabungan') + parseNum('zm-emas') + parseNum('zm-aset') - parseNum('zm-hutang'));
            reached = base >= NISAB_ANNUAL;
            zakat = reached ? Math.round(base * 0.025) : 0;
            statusPill.textContent = reached ? 'Sudah Mencapai Nisab' : 'Belum Mencapai Nisab';
        } else if (activeTab === 'profesi') {
            nisabRow.hidden = false;
            nisabLabel.textContent = 'Nisab Bulanan (Setara 85g Emas / 12)';
            nisabVal.textContent = fmtRp(NISAB_MONTHLY);
            baseLabel.textContent = 'Penghasilan Bersih / Bulan';
            totalLabel.textContent = 'Total Zakat (2,5%)';
            base = Math.max(0, parseNum('zp-gaji') + parseNum('zp-bonus') - parseNum('zp-hutang'));
            reached = base >= NISAB_MONTHLY;
            zakat = reached ? Math.round(base * 0.025) : 0;
            statusPill.textContent = reached ? 'Sudah Mencapai Nisab' : 'Belum Mencapai Nisab';
        } else {
            nisabRow.hidden = true;
            var jiwa = Math.max(1, parseNum('zf-jiwa'));
            var beras = parseNum('zf-beras');
            baseLabel.textContent = 'Jumlah Jiwa';
            totalLabel.textContent = 'Total Zakat Fitrah';
            base = jiwa;
            zakat = jiwa * beras;
            reached = zakat > 0;
            statusPill.textContent = 'Wajib Ditunaikan';
        }

        statusPill.classList.toggle('is-reached', reached);
        statusPill.classList.toggle('is-pending', !reached);
        document.getElementById('zakat-base-val').textContent = activeTab === 'fitrah' ? (base + ' Jiwa') : fmtRp(base);
        document.getElementById('zakat-total-val').textContent = fmtRp(zakat);

        var cta = document.getElementById('zakat-cta-link');
        if (cta) {
            var baseUrl = cta.getAttribute('data-base-url');
            cta.href = zakat >= 1000 ? (baseUrl + '?amount=' + zakat) : baseUrl;
        }
        document.querySelectorAll('[data-zakat-program-link]').forEach(function (link) {
            var baseUrl = link.getAttribute('data-base-url');
            link.href = zakat >= 1000 ? (baseUrl + '?amount=' + zakat) : baseUrl;
        });
    };

    document.addEventListener('DOMContentLoaded', window.phZakatCalc);
})();
</script>
@endsection
