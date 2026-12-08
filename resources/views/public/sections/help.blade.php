{{-- Pusat bantuan mengikuti desain Stitch Des 2026. Artikel berasal dari database. --}}
<section class="phinfo">
    <header class="ph-topbar">
        <a class="ph-topbar__icon" href="{{ route('public.account') }}" aria-label="Kembali ke akun"><span class="material-symbols-outlined" aria-hidden="true">arrow_back</span></a>
        <h1>Pusat bantuan</h1>
        <span class="ph-topbar__icon" aria-hidden="true"><span class="material-symbols-outlined">quiz</span></span>
    </header>

    <section class="phinfo-hero">
        <h2>Tanya jawab Salamaid</h2>
        <p>Temukan jawaban tentang donasi, pembayaran, dan akun Anda.</p>
    </section>

    @forelse ($articles as $category => $categoryArticles)
        <section class="ph-panel">
            <div class="ph-panel__head"><h3>{{ $category }}</h3><span>{{ $categoryArticles->count() }} artikel</span></div>
            <div class="ph-faq">
                @foreach ($categoryArticles as $article)
                    <details @if ($loop->parent->first && $loop->first) open @endif>
                        <summary>{{ $article->question }}</summary>
                        <p>{!! nl2br(e($article->answer)) !!}</p>
                    </details>
                @endforeach
            </div>
        </section>
    @empty
        <p class="ph-empty">Tim Salamaid sedang menyiapkan artikel bantuan untuk Anda.</p>
    @endforelse

    <section class="php-admin">
        <span class="material-symbols-outlined" aria-hidden="true">support_agent</span>
        <span><b>Masih membutuhkan bantuan?</b><small>Tim Salamaid siap membantu Anda.</small></span>
        <a href="mailto:{{ config('mail.from.address', 'support@salamaid.test') }}">Hubungi</a>
    </section>
</section>
