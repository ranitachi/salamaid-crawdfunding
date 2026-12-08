@extends($publicLayout ?? 'public.layouts.app', ['title' => 'Transparansi · '.$campaign->title, 'ogType' => 'article'])

@section('content')
@includeWhen($publicLayoutLegacy ?? false, 'public.sections.transparency-legacy')
@includeUnless($publicLayoutLegacy ?? false, 'public.sections.transparency')
@endsection
