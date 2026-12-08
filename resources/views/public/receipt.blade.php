@extends($publicLayout ?? 'public.layouts.app', ['title' => 'Receipt Donasi'])

@section('content')
@includeWhen($publicLayoutLegacy ?? false, 'public.sections.receipt-legacy')
@includeUnless($publicLayoutLegacy ?? false, 'public.sections.receipt')
@endsection
