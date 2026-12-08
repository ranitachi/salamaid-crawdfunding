@extends($publicLayout ?? 'public.layouts.app', ['title' => 'Menjadi Mitra'])

@section('content')
@includeWhen($publicLayoutLegacy ?? false, 'public.sections.partner-legacy')
@includeUnless($publicLayoutLegacy ?? false, 'public.sections.partner')
@endsection
