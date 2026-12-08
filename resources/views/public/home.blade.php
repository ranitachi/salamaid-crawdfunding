@extends($publicLayout ?? 'public.layouts.app', ['title' => 'Beranda'])

@section('content')
@includeWhen($publicLayoutLegacy ?? false, 'public.sections.home-legacy')
@includeUnless($publicLayoutLegacy ?? false, 'public.sections.home')
@endsection

@push('scripts')
<script type="application/json" id="public-load-more-state">@json(['featured' => $featured->nextPageUrl(), 'programs' => $programs->nextPageUrl()])</script>
@endpush
