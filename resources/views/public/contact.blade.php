@extends($publicLayout ?? 'public.layouts.app', ['title' => 'Kontak Kami'])

@section('content')
@includeWhen($publicLayoutLegacy ?? false, 'public.sections.contact-legacy')
@includeUnless($publicLayoutLegacy ?? false, 'public.sections.contact')
@endsection
