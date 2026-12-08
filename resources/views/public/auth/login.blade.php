@extends($publicLayout ?? 'public.layouts.app', ['title' => 'Masuk'])
@section('content')
@includeWhen($publicLayoutLegacy ?? false, 'public.sections.auth-login-legacy')
@includeUnless($publicLayoutLegacy ?? false, 'public.sections.auth-login')
@endsection
