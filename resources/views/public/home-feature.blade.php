@extends('public.layouts.app', ['title' => $feature['label'], 'hideBack' => false])

@section('content')
<section class="phfeat">
    <header class="phorg__topbar">
        <a class="phorg__back" href="{{ route('public.home') }}" aria-label="Kembali ke beranda">
            <span class="material-symbols-outlined" aria-hidden="true">arrow_back</span>
        </a>
        <div class="phorg__topbar-text">
            <h1>{{ $feature['label'] }}</h1>
            <small>Fitur Salamaid</small>
        </div>
    </header>

    <div class="phfeat__body">
        <div class="phfeat__hero">
            <span class="ph-action__icon ph-action__icon--{{ $feature['tint'] }} material-symbols-outlined" aria-hidden="true">{{ $feature['icon'] }}</span>
            <h2>{{ $feature['label'] }}</h2>
            <p>{{ $feature['summary'] }}</p>
            <span class="phfeat__soon">Halaman contoh · segera hadir</span>
        </div>

        <div class="phorg__card">
            <h3>Tentang fitur ini</h3>
            <p class="phfeat__text">Ini adalah halaman sementara (dummy) untuk fitur <b>{{ $feature['label'] }}</b>. Konten, alur, dan pengaturan lengkap akan ditambahkan pada tahap berikutnya.</p>
        </div>

        <a class="phorg__btn-primary" href="{{ route('public.program') }}">Jelajahi Program Kebaikan</a>
        <a class="phorg__btn-ghost" href="{{ route('public.home') }}">Kembali ke Beranda</a>
    </div>
</section>
@endsection
