@extends($publicLayout ?? 'public.layouts.app', ['title' => 'Daftar akun'])

@section('content')
@includeWhen($publicLayoutLegacy ?? false, 'public.sections.auth-register-legacy')
@includeUnless($publicLayoutLegacy ?? false, 'public.sections.auth-register')
@endsection
