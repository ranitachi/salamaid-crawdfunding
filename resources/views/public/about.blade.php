@extends($publicLayout ?? 'public.layouts.app', ['title' => $brand['about_title'] ?? 'Tentang Kami'])

@section('content')
@includeWhen($publicLayoutLegacy ?? false, 'public.sections.about-legacy')
@includeUnless($publicLayoutLegacy ?? false, 'public.sections.about')
@endsection
