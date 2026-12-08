@extends($publicLayout ?? 'public.layouts.app', ['title' => 'Daftar sebagai Lembaga'])

@section('content')
@includeWhen($publicLayoutLegacy ?? false, 'public.sections.partner-register-legacy')
@includeUnless($publicLayoutLegacy ?? false, 'public.sections.partner-register')
@endsection

@push('scripts')
<script>
(() => {
    const province = document.querySelector('#partner-province');
    const city = document.querySelector('#partner-city');
    if (!province || !city) return;
    const oldCity = city.dataset.oldCity || '';
    const loadCities = async () => {
        const selected = province.options[province.selectedIndex];
        const id = selected?.dataset.provinceId;
        city.innerHTML = '<option value="">Memuat kabupaten/kota...</option>';
        city.disabled = true;
        if (!id) {
            city.innerHTML = '<option value="">Pilih provinsi terlebih dahulu</option>';
            return;
        }
        try {
            const url = province.dataset.citiesUrl.replace('__PROVINCE__', id);
            const response = await fetch(url, { headers: { Accept: 'application/json' } });
            if (!response.ok) throw new Error('location request failed');
            const cities = await response.json();
            city.innerHTML = '<option value="">Pilih kabupaten/kota</option>';
            cities.forEach((item) => {
                const option = new Option(`${item.type} ${item.name}`, item.name, false, item.name === oldCity);
                city.add(option);
            });
            city.disabled = cities.length === 0;
            if (cities.length === 0) city.innerHTML = '<option value="">Data kabupaten/kota belum tersedia</option>';
        } catch (_) {
            city.innerHTML = '<option value="">Gagal memuat data lokasi</option>';
        }
    };
    province.addEventListener('change', loadCities);
    if (province.value) loadCities();
})();
</script>
@endpush
