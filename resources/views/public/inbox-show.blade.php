@extends($publicLayout ?? 'public.layouts.app', ['title' => 'Detail notifikasi'])

@section('content')
@includeWhen($publicLayoutLegacy ?? false, 'public.sections.inbox-show-legacy')
@includeUnless($publicLayoutLegacy ?? false, 'public.sections.inbox-show')
@endsection
