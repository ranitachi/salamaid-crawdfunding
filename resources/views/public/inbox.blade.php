@extends($publicLayout ?? 'public.layouts.app', ['title' => 'Inbox'])

@section('content')
@includeWhen($publicLayoutLegacy ?? false, 'public.sections.inbox-legacy')
@includeUnless($publicLayoutLegacy ?? false, 'public.sections.inbox')
@endsection
