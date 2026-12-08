@extends($publicLayout ?? 'public.layouts.app', ['title' => 'Donasi Saya'])
@section('content')
@includeWhen($publicLayoutLegacy ?? false, 'public.sections.donations-legacy')
@includeUnless($publicLayoutLegacy ?? false, 'public.sections.donations')
@endsection
