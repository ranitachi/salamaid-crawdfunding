@extends($publicLayout ?? 'public.layouts.app', ['title' => 'Status Pembayaran'])

@section('content')
@includeWhen($publicLayoutLegacy ?? false, 'public.sections.payment-status-legacy')
@includeUnless($publicLayoutLegacy ?? false, 'public.sections.payment-status')
@endsection
