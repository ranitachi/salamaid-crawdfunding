@extends($publicLayout ?? 'public.layouts.app', ['title' => 'Akun'])

@section('content')
@includeWhen($publicLayoutLegacy ?? false, 'public.sections.account-legacy')
@includeUnless($publicLayoutLegacy ?? false, 'public.sections.account')
@endsection
