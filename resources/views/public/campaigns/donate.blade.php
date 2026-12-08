@extends($publicLayout ?? 'public.layouts.app', ['title' => 'Donasi · '.$campaign->title])

@section('content')
@includeWhen($publicLayoutLegacy ?? false, 'public.sections.checkout-legacy')
@includeUnless($publicLayoutLegacy ?? false, 'public.sections.checkout')
@endsection
