import './bootstrap';

document.querySelectorAll('[data-public-search]').forEach((input) => {
    input.addEventListener('input', (event) => {
        const term = event.target.value.toLowerCase().trim();
        document.querySelectorAll('[data-campaign-card]').forEach((card) => {
            card.hidden = term !== '' && !card.textContent.toLowerCase().includes(term);
        });
    });
});

document.querySelectorAll('[data-auto-submit-search]').forEach((input) => {
    let timer;
    input.addEventListener('input', () => {
        window.clearTimeout(timer);
        timer = window.setTimeout(() => {
            input.form?.requestSubmit();
        }, 350);
    });
});

const loadMoreStateElement = document.querySelector('#public-load-more-state');
if (loadMoreStateElement) {
    const loadMoreState = JSON.parse(loadMoreStateElement.textContent || '{}');
    const loadMoreSections = [
        { key: 'featured', selector: '.public-priority-row' },
        { key: 'programs', selector: '.public-home .public-program-feed, .ph-home .public-program-feed' },
        { key: 'campaigns', selector: '.public-program-page .public-program-feed, .ph-program .public-program-feed' },
    ];

    loadMoreSections.forEach(({ key, selector }) => {
        const target = document.querySelector(selector);
        let nextUrl = loadMoreState[key];
        if (!target || !nextUrl) return;

        const button = document.createElement('button');
        button.type = 'button';
        button.className = 'public-button public-load-more';
        button.textContent = 'Lihat selanjutnya';
        target.after(button);

        button.addEventListener('click', async () => {
            button.disabled = true;
            button.textContent = 'Memuat...';

            try {
                const response = await fetch(nextUrl, { headers: { Accept: 'text/html' } });
                if (!response.ok) throw new Error('Gagal memuat data berikutnya.');

                const html = await response.text();
                const documentFragment = new DOMParser().parseFromString(html, 'text/html');
                const incoming = documentFragment.querySelector(selector);
                const incomingState = documentFragment.querySelector('#public-load-more-state');

                if (!incoming) throw new Error('Data berikutnya tidak tersedia.');
                Array.from(incoming.children).forEach((item) => target.append(item));

                const nextState = incomingState ? JSON.parse(incomingState.textContent || '{}') : {};
                nextUrl = nextState[key] || null;
                if (!nextUrl) {
                    button.remove();
                    return;
                }

                button.disabled = false;
                button.textContent = 'Lihat selanjutnya';
            } catch (error) {
                button.disabled = false;
                button.textContent = 'Coba lagi';
            }
        });
    });
}

document.querySelectorAll('input[name="amount_preset"]').forEach((input) => {
    input.addEventListener('change', () => {
        const amount = document.querySelector('#public-amount');
        if (amount) amount.value = input.value;
        const custom = document.querySelector('#public-amount-custom');
        if (custom) custom.value = '';
    });
});

document.querySelector('#public-amount-custom')?.addEventListener('input', (event) => {
    const amount = document.querySelector('#public-amount');
    if (amount && event.target.value) amount.value = event.target.value;
    document.querySelectorAll('input[name="amount_preset"]').forEach((input) => { input.checked = false; });
});

document.querySelectorAll('[data-toggle-password]').forEach((button) => {
    button.addEventListener('click', () => {
        const input = button.parentElement.querySelector('input');
        const icon = button.querySelector('.material-symbols-outlined');
        const visible = input.type === 'text';
        input.type = visible ? 'password' : 'text';
        icon.textContent = visible ? 'visibility' : 'visibility_off';
        button.setAttribute('aria-label', visible ? 'Tampilkan password' : 'Sembunyikan password');
    });
});

// Pencarian pada header layout publik: tersembunyi sampai tombol kaca pembesar ditekan.
document.querySelectorAll('[data-shell-search-toggle]').forEach((button) => {
    const form = document.querySelector(button.getAttribute('aria-controls') ? `#${button.getAttribute('aria-controls')}` : '#ps-search');
    if (!form) return;

    if (form.querySelector('input[name="q"]')?.value) {
        form.hidden = false;
        button.setAttribute('aria-expanded', 'true');
    }

    button.addEventListener('click', () => {
        const willOpen = form.hidden;
        form.hidden = !willOpen;
        button.setAttribute('aria-expanded', willOpen ? 'true' : 'false');
        if (willOpen) form.querySelector('input[name="q"]')?.focus();
    });
});

// Carousel hero beranda: geser otomatis, berhenti saat disentuh atau tab tidak aktif.
document.querySelectorAll('[data-ph-carousel]').forEach((root) => {
    const track = root.querySelector('[data-ph-carousel-track]');
    const dots = Array.from(root.querySelectorAll('[data-ph-carousel-dot]'));
    const slides = track ? Array.from(track.children) : [];
    if (!track || slides.length < 2) return;

    let index = 0;
    let timer = null;

    const render = () => {
        track.style.transform = `translateX(-${index * 100}%)`;
        dots.forEach((dot, position) => dot.setAttribute('aria-selected', position === index ? 'true' : 'false'));
    };

    const go = (next) => {
        index = (next + slides.length) % slides.length;
        render();
    };

    const stop = () => {
        window.clearInterval(timer);
        timer = null;
    };

    const start = () => {
        if (timer || window.matchMedia('(prefers-reduced-motion: reduce)').matches) return;
        timer = window.setInterval(() => go(index + 1), 5000);
    };

    dots.forEach((dot, position) => {
        dot.addEventListener('click', () => {
            go(position);
            stop();
            start();
        });
    });

    root.addEventListener('pointerenter', stop);
    root.addEventListener('pointerleave', start);
    root.addEventListener('focusin', stop);
    document.addEventListener('visibilitychange', () => (document.hidden ? stop() : start()));

    render();
    start();
});

// Tab halaman publik: tombol role="tab" mengatur panel role="tabpanel" di dalam wadah yang sama.
document.querySelectorAll('[data-ph-tabs]').forEach((root) => {
    const tabs = Array.from(root.querySelectorAll('[data-ph-tab]'));
    const panels = Array.from(root.querySelectorAll('[data-ph-panel]'));
    if (tabs.length < 2 || panels.length < 2) return;

    const activate = (tab) => {
        tabs.forEach((item) => item.setAttribute('aria-selected', item === tab ? 'true' : 'false'));
        panels.forEach((panel) => {
            panel.hidden = panel.id !== tab.getAttribute('aria-controls');
        });
    };

    tabs.forEach((tab, position) => {
        tab.addEventListener('click', () => activate(tab));
        tab.addEventListener('keydown', (event) => {
            const step = event.key === 'ArrowRight' ? 1 : event.key === 'ArrowLeft' ? -1 : 0;
            if (!step) return;
            event.preventDefault();
            const next = tabs[(position + step + tabs.length) % tabs.length];
            next.focus();
            activate(next);
        });
    });
});

// Salin nilai ke clipboard (nomor virtual account pada halaman status pembayaran).
document.querySelectorAll('[data-copy]').forEach((button) => {
    button.addEventListener('click', async () => {
        const value = button.dataset.copy;
        if (!value || !navigator.clipboard) return;
        const label = button.querySelector('.material-symbols-outlined');
        try {
            await navigator.clipboard.writeText(value);
            if (!label) return;
            const previous = label.textContent;
            label.textContent = 'check';
            window.setTimeout(() => { label.textContent = previous; }, 1600);
        } catch (_) {
            /* clipboard ditolak browser; abaikan */
        }
    });
});

// Ajakan berbagi kabar donasi. Web Share API bila tersedia, selebihnya
// menyalin tautan kampanye supaya tombolnya tidak pernah mati.
document.querySelectorAll('[data-share-url]').forEach((button) => {
    button.addEventListener('click', async () => {
        const { shareUrl, shareTitle, shareText } = button.dataset;
        const label = button.querySelector('.material-symbols-outlined');

        if (navigator.share) {
            try {
                await navigator.share({ title: shareTitle, text: shareText, url: shareUrl });
                return;
            } catch (_) {
                return; // dibatalkan pengguna
            }
        }

        try {
            await navigator.clipboard.writeText(`${shareText} ${shareUrl}`);
            if (!label) return;
            const previous = label.textContent;
            label.textContent = 'check';
            window.setTimeout(() => { label.textContent = previous; }, 1600);
        } catch (_) {
            /* clipboard ditolak browser; abaikan */
        }
    });
});

// Ringkasan checkout mengikuti nominal yang sedang dipilih.
//
// Perhitungan biaya di sini hanya untuk pratinjau. Yang mengikat tetap
// PlatformFeeService di server, yang menghitung ulang saat formulir dikirim;
// rumusnya dijaga sama persis dengan kelas itu.
(() => {
    const amount = document.querySelector('#public-amount');
    const summary = document.querySelector('.phc-summary');
    const total = document.querySelector('[data-checkout-total]');
    if (!amount || !total) return;

    const amountCell = document.querySelector('[data-checkout-amount]');
    const feeCell = document.querySelector('[data-checkout-fee]');

    let config = null;
    try {
        config = JSON.parse(summary?.dataset.feeConfig ?? 'null');
    } catch (_) {
        config = null;
    }

    const format = new Intl.NumberFormat('id-ID');
    const rupiah = (value) => `Rp ${format.format(value)}`;

    const feeFor = (value) => {
        if (!config || value <= 0) return 0;
        let fee = Math.round((value * config.percent) / 100) + config.flat;
        if (fee > 0 && config.min > 0) fee = Math.max(fee, config.min);
        if (config.max > 0) fee = Math.min(fee, config.max);
        if (config.mode !== 'donor') fee = Math.min(fee, value);
        return Math.max(0, fee);
    };

    const render = () => {
        const value = Number.parseInt(amount.value, 10);
        const valid = Number.isFinite(value) && value > 0;

        if (amountCell) amountCell.textContent = valid ? rupiah(value) : 'Belum dipilih';

        if (!valid) {
            if (feeCell) feeCell.textContent = rupiah(0);
            total.textContent = 'Belum dipilih';
            return;
        }

        const fee = feeFor(value);
        if (feeCell) feeCell.textContent = rupiah(fee);
        total.textContent = rupiah(config?.mode === 'donor' ? value + fee : value);
    };

    document.querySelectorAll('input[name="amount_preset"]').forEach((input) => input.addEventListener('change', render));
    document.querySelector('#public-amount-custom')?.addEventListener('input', render);
    render();
})();

// PWA Service Worker (hanya di browser web biasa, bukan di dalam WebView Capacitor native)
if ('serviceWorker' in navigator && !window.Capacitor?.isNativePlatform?.()) {
    window.addEventListener('load', () => {
        navigator.serviceWorker.register('/sw.js').catch(() => {});
    });
}

// Jembatan Capacitor Native (Android & iOS): Push Notification FCM/APNs + tombol Back Android
(function () {
    const cap = window.Capacitor;
    if (!cap || !cap.isNativePlatform || !cap.isNativePlatform()) return;

    const plugins = cap.Plugins || {};
    const csrf = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
    const isAuthenticated = document.body?.dataset?.authenticated === '1';

    if (plugins.App && typeof plugins.App.addListener === 'function') {
        plugins.App.addListener('backButton', ({ canGoBack }) => {
            if (canGoBack && window.history.length > 1) {
                window.history.back();
            } else {
                plugins.App.exitApp();
            }
        });
    }

    if (isAuthenticated && plugins.PushNotifications) {
        plugins.PushNotifications.checkPermissions().then((perm) => {
            if (perm.receive === 'prompt') {
                return plugins.PushNotifications.requestPermissions();
            }
            return perm;
        }).then((perm) => {
            if (perm && perm.receive === 'granted') {
                plugins.PushNotifications.register();
            }
        }).catch(() => {});

        plugins.PushNotifications.addListener('registration', (tokenObj) => {
            if (!tokenObj?.value || !csrf) return;
            fetch('/account/devices/token', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': csrf,
                },
                body: JSON.stringify({
                    platform: cap.getPlatform ? cap.getPlatform() : 'android',
                    token: tokenObj.value,
                    device_name: navigator.userAgent.slice(0, 110),
                }),
            }).catch(() => {});
        });
    }
})();
