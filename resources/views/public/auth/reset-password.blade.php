@extends($publicLayout ?? 'public.layouts.app', ['title' => 'Reset Password'])
@section('content')
@includeWhen($publicLayoutLegacy ?? false, 'public.sections.auth-reset-legacy')
@includeUnless($publicLayoutLegacy ?? false, 'public.sections.auth-reset')
@endsection
