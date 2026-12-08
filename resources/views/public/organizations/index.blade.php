@extends($publicLayout ?? 'public.layouts.app', ['title' => 'Lembaga'])

@section('content')
@includeWhen($publicLayoutLegacy ?? false, 'public.sections.organizations-legacy')
@includeUnless($publicLayoutLegacy ?? false, 'public.sections.organizations')
@endsection
