@extends($publicLayout ?? 'public.layouts.app', ['title' => 'Saku Kebaikan'])

@section('content')
@includeWhen($publicLayoutLegacy ?? false, 'public.sections.wallet-legacy')
@includeUnless($publicLayoutLegacy ?? false, 'public.sections.wallet')
@endsection
