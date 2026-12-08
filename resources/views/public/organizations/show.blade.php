@extends($publicLayout ?? 'public.layouts.app', ['title' => $organization->name, 'description' => str($organization->description ?: 'Profil lembaga dan program kebaikan '.$organization->name.'.')->squish()->limit(160)])

@section('content')
@includeWhen($publicLayoutLegacy ?? false, 'public.sections.organization-show-legacy')
@includeUnless($publicLayoutLegacy ?? false, 'public.sections.organization-show')
@endsection

@push('scripts')
<script>
    (() => {
        const tabs = [...document.querySelectorAll('[data-organization-tab]')];
        const panels = { program: document.getElementById('program'), tentang: document.getElementById('tentang') };
        const activate = (name, updateHash = true) => {
            tabs.forEach((tab) => tab.classList.toggle('is-active', tab.dataset.organizationTab === name));
            Object.entries(panels).forEach(([key, panel]) => panel?.classList.toggle('is-hidden', key !== name));
            if (updateHash) history.replaceState(null, '', `#${name}`);
        };
        tabs.forEach((tab) => tab.addEventListener('click', (event) => { event.preventDefault(); activate(tab.dataset.organizationTab); }));
        activate(window.location.hash === '#tentang' ? 'tentang' : 'program', false);
    })();
</script>
@endpush
