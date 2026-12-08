@extends($publicLayout ?? 'public.layouts.app', ['title' => 'Pusat Bantuan'])

@section('content')
@includeWhen($publicLayoutLegacy ?? false, 'public.sections.help-legacy')
@includeUnless($publicLayoutLegacy ?? false, 'public.sections.help')
@endsection
