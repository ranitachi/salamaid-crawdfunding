@extends($publicLayout ?? 'public.layouts.app', ['title' => 'Syarat & Ketentuan'])

@section('content')
@includeWhen($publicLayoutLegacy ?? false, 'public.sections.terms-legacy')
@includeUnless($publicLayoutLegacy ?? false, 'public.sections.terms')
@endsection
