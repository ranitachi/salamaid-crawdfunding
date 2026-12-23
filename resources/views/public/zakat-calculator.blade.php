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
            <p id="zakat-banner-desc">Hitung kewajiban zakat Anda secara akurat sesuai ketentuan syariah (nisab 85g emas, kadar 2,5%) dan salurkan langsung ke mustahik.</p>
        </div>

        {{-- Segmented Tabs: Profesi / Maal / Fitrah --}}
        <div class="phzakat__tabs" role="tablist" aria-label="Jenis zakat">
            <button type="button" role="tab" aria-selected="false" data-zakat-tab="profesi" onclick="phZakatSwitchTab('profesi', this)">Profesi</button>
            <button type="button" role="tab" aria-selected="true" class="is-active" data-zakat-tab="maal" onclick="phZakatSwitchTab('maal', this)">Maal</button>
            <button type="button" role="tab" aria-selected="false" data-zakat-tab="fitrah" onclick="phZakatSwitchTab('fitrah', this)">Fitrah</button>
        </div>

        {{-- ===================== TAB 1: ZAKAT MAAL ===================== --}}
        <div class="phzakat__fields" id="zakat-panel-maal">
            <div class="phzakat__field">
                <label for="zm-tabungan">Tabungan / Deposito / Giro</label>
                <div class="phzakat__money"><span>Rp</span><input id="zm-tabungan" type="text" inputmode="numeric" value="100.000.000" oninput="phZakatFormatAndCalc(this)"></div>
            </div>
            <div class="phzakat__field">
                <label for="zm-emas">Emas, Perak &amp; Surat Berharga</label>
                <div class="phzakat__money"><span>Rp</span><input id="zm-emas" type="text" inputmode="numeric" value="50.000.000" oninput="phZakatFormatAndCalc(this)"></div>
            </div>
            <div class="phzakat__field">
                <label for="zm-aset">Aset / Properti Investasi (di luar rumah tinggal)</label>
                <div class="phzakat__money"><span>Rp</span><input id="zm-aset" type="text" inputmode="numeric" value="0" oninput="phZakatFormatAndCalc(this)"></div>
            </div>
            <div class="phzakat__field">
                <label for="zm-hutang">Hutang Jatuh Tempo (Pengurang)</label>
                <div class="phzakat__money"><span>Rp</span><input id="zm-hutang" type="text" inputmode="numeric" value="5.000.000" oninput="phZakatFormatAndCalc(this)"></div>
            </div>
            <label class="phzakat__haul">
                <input id="zm-haul" type="checkbox" checked onchange="phZakatCalc()">
                <span>Harta sudah dimiliki penuh minimal <b>1 tahun (Haul)</b></span>
            </label>
        </div>

        {{-- ===================== TAB 2: ZAKAT PROFESI ===================== --}}
        <div class="phzakat__fields" id="zakat-panel-profesi" hidden>
            <div class="phzakat__period" role="group" aria-label="Periode penghasilan">
                <button type="button" class="is-active" data-profesi-period="monthly" onclick="phZakatSetPeriod('monthly', this)">Per Bulan</button>
                <button type="button" data-profesi-period="annual" onclick="phZakatSetPeriod('annual', this)">Per Tahun</button>
            </div>
            <div class="phzakat__field">
                <label for="zp-gaji" id="zp-gaji-label">Penghasilan / Gaji per Bulan</label>
                <div class="phzakat__money"><span>Rp</span><input id="zp-gaji" type="text" inputmode="numeric" value="12.000.000" oninput="phZakatFormatAndCalc(this)"></div>
            </div>
            <div class="phzakat__field">
                <label for="zp-bonus" id="zp-bonus-label">Pendapatan Lain / Bonus per Bulan</label>
                <div class="phzakat__money"><span>Rp</span><input id="zp-bonus" type="text" inputmode="numeric" value="0" oninput="phZakatFormatAndCalc(this)"></div>
            </div>
            <div class="phzakat__field">
                <label for="zp-hutang" id="zp-hutang-label">Pengeluaran Kebutuhan Pokok / Hutang Jatuh Tempo (opsional)</label>
                <div class="phzakat__money"><span>Rp</span><input id="zp-hutang" type="text" inputmode="numeric" value="0" oninput="phZakatFormatAndCalc(this)"></div>
            </div>
        </div>

        {{-- ===================== TAB 3: ZAKAT FITRAH ===================== --}}
        <div class="phzakat__fields" id="zakat-panel-fitrah" hidden>
            <div class="phzakat__field">
                <label for="zf-jiwa">Jumlah Jiwa (Diri Sendiri &amp; Tanggungan)</label>
                <div class="phzakat__stepper">
                    <button type="button" onclick="phZakatStepJiwa(-1)" aria-label="Kurangi jiwa">−</button>
                    <input id="zf-jiwa" type="number" min="1" max="100" value="1" oninput="phZakatCalc()">
                    <button type="button" onclick="phZakatStepJiwa(1)" aria-label="Tambah jiwa">+</button>
                </div>
            </div>
            <div class="phzakat__field">
                <label for="zf-beras-kg">Harga Beras yang Dikonsumsi per kg</label>
                <div class="phzakat__money"><span>Rp</span><input id="zf-beras-kg" type="text" inputmode="numeric" value="18.000" oninput="phZakatFormatAndCalc(this)"></div>
                <div class="phzakat__rice-presets">
                    <button type="button" onclick="phZakatPickRice(15000)">Rp 15.000/kg</button>
                    <button type="button" class="is-active" onclick="phZakatPickRice(18000)">Rp 18.000/kg</button>
                    <button type="button" onclick="phZakatPickRice(20000)">Rp 20.000/kg</button>
                </div>
                <small class="phzakat__hint">Takaran syariah: <b>1 sha' = 2,5 kg</b> (setara 3,5 liter) beras per jiwa (SK BAZNAS).</small>
            </div>
        </div>

        {{-- Nisab & Harga Emas Acuan (Maal & Profesi) --}}
        <div class="phzakat__nisab-box" id="zakat-nisab-row">
            <div class="phzakat__nisab-row">
                <span><span class="material-symbols-outlined" aria-hidden="true">info</span> <span id="zakat-nisab-label">Nisab Tahunan (85g Emas)</span></span>
                <b id="zakat-nisab-val">Rp {{ number_format($nisabAnnual, 0, ',', '.') }}</b>
            </div>
            <div class="phzakat__gold-row">
                <small>Acuan harga emas: <b id="zakat-gold-display">Rp {{ number_format($goldPricePerGram, 0, ',', '.') }}/g</b></small>
                <button type="button" class="phzakat__gold-toggle" onclick="var el=document.getElementById('zakat-gold-edit'); el.hidden=!el.hidden;">Ubah harga emas</button>
            </div>
            <div class="phzakat__gold-edit" id="zakat-gold-edit" hidden>
                <label for="z-gold-price">Harga Emas per Gram (Rp)</label>
                <div class="phzakat__money"><span>Rp</span><input id="z-gold-price" type="text" inputmode="numeric" value="{{ number_format($goldPricePerGram, 0, ',', '.') }}" oninput="phZakatFormatAndCalc(this)"></div>
            </div>
        </div>

        {{-- Ringkasan Zakat Card --}}
        <div class="phzakat__summary">
            <div class="phzakat__sum-head">
                <h2>Ringkasan Zakat</h2>
                <span class="phzakat__status-pill is-reached" id="zakat-status-pill">Wajib Zakat</span>
            </div>

            <div class="phzakat__sum-box">
                <div class="phzakat__sum-row">
                    <span id="zakat-base-label">Harta Bersih</span>
                    <b id="zakat-base-val">Rp 145.000.000</b>
                </div>
                <div class="phzakat__sum-row phzakat__sum-row--total">
                    <strong id="zakat-total-label">Total Zakat (2,5%)</strong>
                    <span class="phzakat__total-num" id="zakat-total-val">Rp 3.625.000</span>
                </div>
            </div>

            <p class="phzakat__note" id="zakat-syariah-note" hidden></p>

            <a class="phzakat__cta" id="zakat-cta-link" href="{{ $primaryDonateBaseUrl }}" data-base-url="{{ $primaryDonateBaseUrl }}">
                <span id="zakat-cta-label">Tunaikan Zakat Sekarang</span>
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
    var profesiPeriod = 'monthly';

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

    window.phZakatSetPeriod = function (period, btn) {
        profesiPeriod = period;
        document.querySelectorAll('[data-profesi-period]').forEach(function (b) {
            b.classList.toggle('is-active', b === btn);
        });
        var suffix = period === 'annual' ? 'per Tahun' : 'per Bulan';
        document.getElementById('zp-gaji-label').textContent = 'Penghasilan / Gaji ' + suffix;
        document.getElementById('zp-bonus-label').textContent = 'Pendapatan Lain / Bonus ' + suffix;
        document.getElementById('zp-hutang-label').textContent = 'Pengeluaran Kebutuhan Pokok / Hutang ' + suffix + ' (opsional)';
        window.phZakatCalc();
    };

    window.phZakatStepJiwa = function (delta) {
        var el = document.getElementById('zf-jiwa');
        if (!el) return;
        var next = Math.min(100, Math.max(1, (parseInt(el.value, 10) || 1) + delta));
        el.value = String(next);
        window.phZakatCalc();
    };

    window.phZakatPickRice = function (pricePerKg) {
        var el = document.getElementById('zf-beras-kg');
        if (el) el.value = pricePerKg.toLocaleString('id-ID');
        document.querySelectorAll('.phzakat__rice-presets button').forEach(function (b) {
            b.classList.toggle('is-active', b.textContent.indexOf(pricePerKg.toLocaleString('id-ID')) !== -1);
        });
        window.phZakatCalc();
    };

    window.phZakatCalc = function () {
        var goldPerGram = Math.max(100000, parseNum('z-gold-price') || {{ (int) $goldPricePerGram }});
        var nisabAnnual = goldPerGram * 85;
        var nisabMonthly = Math.round(nisabAnnual / 12);

        document.getElementById('zakat-gold-display').textContent = fmtRp(goldPerGram) + '/g';

        var nisabRow = document.getElementById('zakat-nisab-row');
        var nisabLabel = document.getElementById('zakat-nisab-label');
        var nisabVal = document.getElementById('zakat-nisab-val');
        var bannerDesc = document.getElementById('zakat-banner-desc');
        var baseLabel = document.getElementById('zakat-base-label');
        var baseValEl = document.getElementById('zakat-base-val');
        var totalLabel = document.getElementById('zakat-total-label');
        var statusPill = document.getElementById('zakat-status-pill');
        var noteEl = document.getElementById('zakat-syariah-note');
        var ctaLabel = document.getElementById('zakat-cta-label');

        var zakat = 0;
        var obligated = false;
        var note = '';

        if (activeTab === 'maal') {
            nisabRow.hidden = false;
            bannerDesc.textContent = 'Zakat Maal wajib dikeluarkan 2,5% atas harta bersih yang telah mencapai nisab 85 gram emas dan dimiliki selama 1 tahun (haul).';
            nisabLabel.textContent = 'Nisab Tahunan (85g Emas)';
            nisabVal.textContent = fmtRp(nisabAnnual);

            var hartaBersih = Math.max(0, parseNum('zm-tabungan') + parseNum('zm-emas') + parseNum('zm-aset') - parseNum('zm-hutang'));
            var haulMet = !!document.getElementById('zm-haul')?.checked;

            baseLabel.textContent = 'Harta Bersih';
            baseValEl.textContent = fmtRp(hartaBersih);
            totalLabel.textContent = 'Total Zakat Maal (2,5%)';

            if (hartaBersih < nisabAnnual) {
                statusPill.textContent = 'Belum Mencapai Nisab';
                note = 'Harta bersih Anda belum mencapai batas nisab (85g emas), sehingga belum wajib zakat maal. Anda tetap dapat menyalurkan infaq atau sedekah.';
            } else if (!haulMet) {
                statusPill.textContent = 'Belum Mencapai Haul';
                note = 'Harta Anda sudah mencapai nisab, namun zakat maal baru wajib ditunaikan setelah harta dimiliki genap 1 tahun hijriah (haul).';
            } else {
                obligated = true;
                zakat = Math.round(hartaBersih * 0.025);
                statusPill.textContent = 'Sudah Mencapai Nisab & Haul';
            }
        } else if (activeTab === 'profesi') {
            nisabRow.hidden = false;
            var isAnnual = profesiPeriod === 'annual';
            var activeNisab = isAnnual ? nisabAnnual : nisabMonthly;

            bannerDesc.textContent = 'Zakat Profesi (Penghasilan) sebesar 2,5% wajib ditunaikan bila penghasilan mencapai nisab setara 85 gram emas per tahun (Fatwa MUI No. 3/2003 & BAZNAS).';
            nisabLabel.textContent = isAnnual ? 'Nisab Tahunan (85g Emas)' : 'Nisab Bulanan (85g Emas / 12)';
            nisabVal.textContent = fmtRp(activeNisab);

            var netIncome = Math.max(0, parseNum('zp-gaji') + parseNum('zp-bonus') - parseNum('zp-hutang'));
            baseLabel.textContent = isAnnual ? 'Penghasilan Bersih / Tahun' : 'Penghasilan Bersih / Bulan';
            baseValEl.textContent = fmtRp(netIncome);
            totalLabel.textContent = isAnnual ? 'Total Zakat Profesi / Tahun (2,5%)' : 'Total Zakat Profesi / Bulan (2,5%)';

            if (netIncome >= activeNisab) {
                obligated = true;
                zakat = Math.round(netIncome * 0.025);
                statusPill.textContent = 'Sudah Mencapai Nisab';
            } else {
                statusPill.textContent = 'Belum Mencapai Nisab';
                note = 'Penghasilan Anda belum mencapai batas nisab zakat profesi, sehingga belum wajib zakat. Anda tetap dianjurkan berinfaq atau bersedekah.';
            }
        } else {
            nisabRow.hidden = true;
            bannerDesc.textContent = 'Zakat Fitrah wajib ditunaikan setiap muslim sebesar 1 sha\' (2,5 kg atau 3,5 liter beras) per jiwa sebelum shalat Idul Fitri.';

            var jiwa = Math.min(100, Math.max(1, parseNum('zf-jiwa') || 1));
            var hargaKg = parseNum('zf-beras-kg');
            var totalKg = (jiwa * 2.5);
            var perJiwa = Math.round(hargaKg * 2.5);

            baseLabel.textContent = 'Takaran Beras (2,5 kg / jiwa)';
            baseValEl.textContent = jiwa + ' Jiwa · ' + totalKg.toLocaleString('id-ID') + ' kg (' + fmtRp(perJiwa) + '/jiwa)';
            totalLabel.textContent = 'Total Zakat Fitrah';

            zakat = jiwa * perJiwa;
            obligated = zakat > 0;
            statusPill.textContent = obligated ? 'Wajib Ditunaikan' : 'Masukkan Harga Beras';
        }

        statusPill.classList.toggle('is-reached', obligated);
        statusPill.classList.toggle('is-pending', !obligated);
        document.getElementById('zakat-total-val').textContent = fmtRp(zakat);

        if (note) {
            noteEl.textContent = note;
            noteEl.hidden = false;
        } else {
            noteEl.hidden = true;
        }

        ctaLabel.textContent = obligated ? 'Tunaikan Zakat Sekarang' : 'Salurkan Infaq / Sedekah';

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
