@extends($publicLayout ?? 'public.layouts.app', ['title' => 'Program'])

@section('content')
@includeWhen($publicLayoutLegacy ?? false, 'public.sections.program-legacy')
@includeUnless($publicLayoutLegacy ?? false, 'public.sections.program')
@endsection

@push('scripts')
<script type="application/json" id="public-load-more-state">@json(['campaigns' => $campaigns->nextPageUrl()])</script>
@endpush
