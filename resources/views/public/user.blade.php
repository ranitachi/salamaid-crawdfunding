@extends($publicLayout ?? 'public.layouts.app', ['title' => 'Akun'])

@section('content')
@includeWhen($publicLayoutLegacy ?? false, 'public.sections.user-legacy')
@includeUnless($publicLayoutLegacy ?? false, 'public.sections.user')
@endsection
