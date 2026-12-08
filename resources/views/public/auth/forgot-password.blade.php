@extends($publicLayout ?? 'public.layouts.app', ['title' => 'Lupa Password'])
@section('content')
@includeWhen($publicLayoutLegacy ?? false, 'public.sections.auth-forgot-legacy')
@includeUnless($publicLayoutLegacy ?? false, 'public.sections.auth-forgot')
@endsection
