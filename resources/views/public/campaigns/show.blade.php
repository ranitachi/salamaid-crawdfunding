@extends($publicLayout ?? 'public.layouts.app', ['title' => $campaign->title])

@push('head')
    <meta property="og:type" content="article">
    <meta property="article:section" content="Campaign">
    <style>
        .public-campaign-route .public-main{padding:16px 16px 112px}
    </style>
    <script type="application/ld+json">{!! json_encode(['@context' => 'https://schema.org', '@type' => 'WebPage', 'name' => $campaign->title, 'description' => str($campaign->description)->squish()->limit(160)->toString(), 'url' => route('public.campaigns.show', $campaign->slug)], JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) !!}</script>
@endpush

@section('content')
@includeWhen($publicLayoutLegacy ?? false, 'public.sections.campaign-show-legacy')
@includeUnless($publicLayoutLegacy ?? false, 'public.sections.campaign-show')
@endsection

@push('scripts')
<script>
    (() => { const share = async () => { const data = { title: @json($campaign->title), text: 'Mari dukung kampanye ini melalui Salamaid.', url: window.location.href }; if (navigator.share) { try { await navigator.share(data); } catch (_) {} } else if (navigator.clipboard) { await navigator.clipboard.writeText(window.location.href); } }; document.querySelectorAll('[data-share]').forEach((button) => button.addEventListener('click', share)); document.querySelectorAll('[data-bookmark]').forEach((button) => button.addEventListener('click', () => { const icon = button.querySelector('.material-symbols-outlined'); icon.textContent = icon.textContent === 'bookmark' ? 'bookmark_border' : 'bookmark'; button.classList.toggle('is-active'); })); })();
</script>
@endpush
