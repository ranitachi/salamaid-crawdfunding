@extends($publicLayout ?? 'public.layouts.app', ['title' => 'Status Pengajuan Mitra'])

@section('content')
@includeWhen($publicLayoutLegacy ?? false, 'public.sections.partner-status-legacy')
@includeUnless($publicLayoutLegacy ?? false, 'public.sections.partner-status')
@endsection
