@extends($publicLayout ?? 'public.layouts.app', ['title' => 'Keamanan dan Privasi'])

@section('content')
@includeWhen($publicLayoutLegacy ?? false, 'public.sections.privacy-legacy')
@includeUnless($publicLayoutLegacy ?? false, 'public.sections.privacy')
@endsection
