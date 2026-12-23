<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#f2f7f5">
    <title>Laporan Kas RT · Kas RT</title>
    <style>
        :root{font-family:Inter,ui-sans-serif,system-ui,-apple-system,"Segoe UI",sans-serif;color:#1c2b3a;background:#f4f7fb;font-synthesis:none}
        *{box-sizing:border-box}
        body{margin:0;min-width:320px}
        a{color:inherit;text-decoration:none}
        a:focus-visible{outline:3px solid #85dbcb;outline-offset:3px}
        .site-header{background:#fff;border-bottom:1px solid #e6ecf2;box-shadow:0 3px 14px #18344d08}
        .nav{width:min(100% - 40px,920px);min-height:72px;margin:auto;display:flex;align-items:center;justify-content:space-between;gap:20px}
        .brand{display:inline-flex;align-items:center;gap:9px;color:#172b3d;font-size:20px;font-weight:800;letter-spacing:-.7px}
        .brand svg{width:22px;height:22px;flex:none}
        .brand span{color:#1769aa}
        .nav-actions{display:flex;align-items:center;gap:10px;color:#34495b;font-size:13px;font-weight:650}
        .nav-link{min-height:40px;padding:9px 14px;display:inline-flex;align-items:center;border-radius:10px;transition:background .16s ease,color .16s ease,transform .16s ease}
        .nav-link:hover{background:#eaf3f9;color:#1769aa}
        .nav-register{background:#1769aa;color:#fff;box-shadow:0 2px 5px #1769aa18}
        .nav-register:hover{transform:translateY(-1px);background:#125b95;color:#fff}
        main{width:min(100% - 40px,840px);margin:18px auto 58px}
        .hero{position:relative;isolation:isolate;overflow:hidden;min-height:250px;padding:42px 46px;display:flex;align-items:center;border-radius:16px;background:linear-gradient(115deg,#122b40 0%,#183c50 100%);color:#f5fbff;box-shadow:0 18px 38px #102a3b18}
        .hero::after{position:absolute;z-index:-1;top:-126px;right:-28px;width:280px;height:280px;border:1px solid #74dfc240;border-radius:50%;box-shadow:0 0 0 24px #74dfc212,0 0 0 48px #74dfc20a;content:""}
        .hero-copy{max-width:540px}
        .eyebrow{margin:0 0 11px;color:#74dfc2;font-size:11px;font-weight:750;letter-spacing:1.15px;text-transform:uppercase}
        h1{max-width:510px;margin:0;color:#fff;font-size:clamp(30px,5vw,43px);line-height:1.12;letter-spacing:-1.1px;text-wrap:balance}
        .hero-description{max-width:465px;margin:13px 0 0;color:#c5d5df;font-size:14px;line-height:1.7}
        .hero-cta{display:inline-flex;align-items:center;justify-content:center;min-height:40px;margin-top:22px;padding:0 15px;border-radius:10px;background:#1769aa;color:#fff;font-size:13px;font-weight:650;box-shadow:0 2px 5px #1769aa18;transition:background .16s ease,transform .16s ease,box-shadow .16s ease}
        .hero-cta:hover{transform:translateY(-1px);background:#125b95;box-shadow:0 5px 12px #1769aa24}
        .report-section{margin-top:27px}
        .section-heading{display:flex;align-items:flex-end;justify-content:space-between;gap:16px;margin-bottom:13px}
        .export-link{min-height:38px;padding:8px 12px;display:inline-flex;align-items:center;border-radius:10px;background:#edf3f7;color:#344a5d;font-size:12px;font-weight:650;transition:background .16s ease,color .16s ease}
        .export-link:hover{background:#e2ebf1;color:#20384d}
        h2{margin:0;color:#23374a;font-size:18px;font-weight:700;letter-spacing:-.35px}
        .section-note{margin:4px 0 0;color:#718091;font-size:12px}
        .summary-grid{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:13px}
        .summary-card{min-width:0;padding:17px 18px;border:1px solid #e6ecf2;border-radius:16px;background:#fff;box-shadow:0 5px 18px #18344d08}
        .summary-label{display:flex;align-items:center;gap:8px;color:#718091;font-size:12px;font-weight:650}
        .summary-dot{width:8px;height:8px;border-radius:50%;background:#16845b}
        .summary-expense .summary-dot{background:#d34f58}
        .summary-balance .summary-dot{background:#1769aa}
        .summary-value{display:block;margin-top:9px;color:#1c2b3a;font-size:clamp(19px,3vw,24px);font-weight:750;letter-spacing:-.55px;font-variant-numeric:tabular-nums;overflow-wrap:anywhere}
        .transactions{overflow:hidden;border:1px solid #e6ecf2;border-radius:16px;background:#fff;box-shadow:0 5px 18px #18344d08}
        .transaction-slide[hidden]{display:none}
        .transaction-row{display:grid;grid-template-columns:minmax(0,1fr) auto;align-items:center;gap:14px;padding:14px 18px;border-bottom:1px solid #edf1f5}
        .transaction-row:last-child{border-bottom:0}
        .transaction-info{display:flex;align-items:center;gap:12px;min-width:0}
        .transaction-icon{width:35px;height:35px;display:grid;place-items:center;flex:none;border-radius:11px;background:#e8f7f0;color:#13754e;font-size:17px;font-weight:750}
        .transaction-icon.expense{background:#fff0ef;color:#bf414a}
        .transaction-copy{min-width:0}
        .transaction-title{display:block;color:#24374a;font-size:13px;font-weight:700;overflow-wrap:anywhere}
        .transaction-meta{display:block;margin-top:3px;color:#778697;font-size:11px}
        .transaction-receipt{display:inline-block;margin-top:6px;border:0;padding:0;background:transparent;color:#1769aa;font:inherit;font-size:11px;font-weight:700;text-decoration:underline;cursor:pointer}
        .transaction-receipt-image-button{display:block;margin-top:8px;border:0;padding:0;background:transparent;cursor:pointer}
        .transaction-description{display:block;margin-top:5px;color:#718091;font-size:12px;line-height:1.5;overflow-wrap:anywhere}
        .transaction-receipt-image{display:block;width:84px;height:84px;margin-top:8px;border:1px solid #dce5ec;border-radius:10px;object-fit:cover;background:#f4f7fb}
        .transaction-amount{font-size:13px;font-weight:750;text-align:right;white-space:nowrap;font-variant-numeric:tabular-nums}
        .income{color:#16845b}.expense{color:#d34f58}
        .empty{padding:34px 20px;color:#718091;font-size:13px;text-align:center}
        .announcements{display:grid;gap:12px}
        .announcement-card{padding:16px 18px;border:1px solid #e6ecf2;border-radius:16px;background:#fff;box-shadow:0 5px 18px #18344d08}
        .announcement-title{display:flex;align-items:center;gap:8px;color:#24374a;font-size:14px;font-weight:750}
        .announcement-badge{padding:3px 7px;border-radius:999px;background:#e9f5ff;color:#1769aa;font-size:10px;font-weight:700}
        .announcement-date,.announcement-body{margin:6px 0 0;color:#718091;font-size:12px;line-height:1.6}
        .announcement-photo{display:block;width:100%;max-height:260px;margin-top:10px;border-radius:12px;object-fit:cover;background:#f4f7fb}
        .transaction-controls{display:flex;align-items:center;justify-content:center;gap:10px;margin-top:14px}
        .slider-button,.slider-indicator{min-width:38px;min-height:38px;padding:8px 12px;border:1px solid #dce5ec;border-radius:10px;background:#fff;color:#344a5d;font:inherit;font-size:12px;font-weight:700;cursor:pointer}
        .slider-button:hover,.slider-indicator:hover{background:#edf3f7}
        .slider-button:disabled{opacity:.45;cursor:not-allowed}
        .privacy-note{margin:12px 2px 0;color:#778697;font-size:11px;line-height:1.6}
        .site-footer{padding:18px 20px;border-top:1px solid #e6ecf2;color:#778697;font-size:11px;text-align:center}
        @media(max-width:600px){
            .nav{width:min(100% - 28px,920px);min-height:64px}
            .brand{font-size:14px}
            .nav-actions{gap:4px;font-size:12px}
            .nav-link{padding:8px 10px}
            main{width:min(100% - 28px,840px);margin-top:13px}
            .hero{min-height:238px;padding:30px 24px;border-radius:14px}
            .hero::after{right:-185px}
            .section-heading{align-items:flex-start;flex-direction:column;gap:4px}
                .summary-grid{grid-template-columns:repeat(2,minmax(0,1fr));gap:9px}
            .summary-card{padding:14px 16px}
            .summary-value{margin-top:5px;font-size:21px}
            .transaction-row{padding:13px 14px}
        }
        @media(prefers-reduced-motion:reduce){*,*::before,*::after{scroll-behavior:auto!important;transition-duration:.01ms!important}}
    </style>
</head>
<body>
    <header class="site-header">
        <nav class="nav" aria-label="Navigasi utama">
            <a class="brand" href="{{ route('dashboard') }}" aria-label="Kas RT, halaman utama">
                <svg viewBox="0 0 24 24" fill="none" aria-hidden="true">
                    <path d="M3 8.5 12 4l9 4.5v11H3v-11Z" stroke="currentColor" stroke-width="1.8" stroke-linejoin="round"/>
                    <path d="M8 19.5v-6h8v6M7 9.5h.01M12 9.5h.01M17 9.5h.01" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/>
                </svg>
                Kas RT
            </a>
            <div class="nav-actions">
                <a class="nav-link" href="{{ route('login') }}">Masuk</a>
                <a class="nav-link nav-register" href="{{ route('register') }}">Daftar</a>
            </div>
        </nav>
    </header>

    <main>
        <section class="hero" aria-labelledby="page-title">
            <div class="hero-copy">
                <p class="eyebrow">Laporan keuangan lingkungan</p>
                <h1 id="page-title">Kas lingkungan, transparan dan mudah dipantau</h1>
                <p class="hero-description">Lihat ringkasan pemasukan dan pengeluaran kas RT bulan ini. Masuk untuk mengakses informasi dan layanan warga.</p>
                <a class="hero-cta" href="{{ route('login') }}">Masuk untuk melihat layanan</a>
            </div>
        </section>

        <section class="report-section" aria-labelledby="announcements-heading">
            <div class="section-heading">
                <div>
                    <h2 id="announcements-heading">Pengumuman terbaru</h2>
                    <p class="section-note">Informasi dan agenda terbaru dari pengurus RT.</p>
                </div>
            </div>
            @if ($latestAnnouncements->isEmpty())
                <div class="transactions"><div class="empty">Belum ada pengumuman dari pengurus.</div></div>
            @else
                <div class="announcements">
                    @foreach ($latestAnnouncements as $item)
                        <article class="announcement-card">
                            <div class="announcement-title">
                                {{ $item->title }}
                                @if ($item->is_pinned)<span class="announcement-badge">Disematkan</span>@endif
                            </div>
                            @if ($item->event_date)<p class="announcement-date">Tanggal acara: {{ $item->event_date->format('d/m/Y') }}</p>@endif
                            <p class="announcement-body">{{ \Illuminate\Support\Str::limit($item->body, 100) }}</p>
                            @if ($item->photo_path)
                                <img class="announcement-photo" src="{{ asset('storage/'.ltrim($item->photo_path, '/')) }}" alt="Foto {{ $item->title }}">
                            @endif
                        </article>
                    @endforeach
                </div>
            @endif
        </section>

        <section class="report-section" aria-labelledby="summary-heading">
            <div class="section-heading">
                <div>
                    <h2 id="summary-heading">Ringkasan kas</h2>
                    <p class="section-note">{{ $reportMonth }}</p>
                </div>
            </div>
            <div class="summary-grid">
                <article class="summary-card">
                    <span class="summary-label"><span class="summary-dot" aria-hidden="true"></span>Total kas</span>
                    <strong class="summary-value">Rp {{ number_format($balance, 0, ',', '.') }}</strong>
                </article>
                <article class="summary-card summary-balance">
                    <span class="summary-label"><span class="summary-dot" aria-hidden="true"></span>Saldo bulan ini</span>
                    <strong class="summary-value">Rp {{ number_format($monthBalance, 0, ',', '.') }}</strong>
                </article>
                <article class="summary-card">
                    <span class="summary-label"><span class="summary-dot" aria-hidden="true"></span>Penerimaan bulan ini</span>
                    <strong class="summary-value">Rp {{ number_format($monthIncome, 0, ',', '.') }}</strong>
                </article>
                <article class="summary-card summary-expense">
                    <span class="summary-label"><span class="summary-dot" aria-hidden="true"></span>Pengeluaran bulan ini</span>
                    <strong class="summary-value">Rp {{ number_format($monthExpense, 0, ',', '.') }}</strong>
                </article>
            </div>
        </section>

        <section class="report-section" aria-labelledby="transactions-heading">
            <div class="section-heading">
                <div>
                    <h2 id="transactions-heading">Aktivitas kas · {{ $reportMonth }}</h2>
                </div>
                <a class="export-link" href="{{ route('laporan.transaksi.export') }}">Ekspor Excel transaksi bulan ini</a>
            </div>
            @if ($recentTransactions->isEmpty())
                <div class="transactions"><div class="empty">Belum ada transaksi kas pada bulan ini.</div></div>
            @else
                <div id="transaction-slider" aria-live="polite">
                    @foreach ($recentTransactions->chunk(8) as $slideIndex => $slide)
                        <div class="transactions transaction-slide" data-slide="{{ $slideIndex }}" @if ($slideIndex > 0) hidden @endif>
                            @foreach ($slide as $transaction)
                                @php($isIncome = $transaction->type === 'income')
                                <article class="transaction-row">
                                    <div class="transaction-info">
                                        <span class="transaction-icon {{ $isIncome ? '' : 'expense' }}" aria-hidden="true">{{ $isIncome ? '+' : '−' }}</span>
                                        <div class="transaction-copy">
                                            <span class="transaction-title">{{ $transaction->category }}</span>
                                            <span class="transaction-meta">{{ $isIncome ? 'Pemasukan' : 'Pengeluaran' }} · {{ $transaction->transaction_date->format('d/m/Y') }}</span>
                                            @if ($transaction->description)
                                                <span class="transaction-description">{{ $transaction->description }}</span>
                                            @endif
                                            @if ($transaction->receipt_path)
                                                @php($receiptUrl = asset('storage/'.ltrim($transaction->receipt_path, '/')))
                                                @php($receiptExtension = strtolower(pathinfo($transaction->receipt_path, PATHINFO_EXTENSION)))
                                                @if (in_array($receiptExtension, ['jpg', 'jpeg', 'png'], true))
                                                    <button class="transaction-receipt-image-button" type="button" data-receipt-preview data-receipt-url="{{ $receiptUrl }}" data-receipt-kind="image" aria-label="Pratinjau bukti {{ $transaction->category }}">
                                                        <img class="transaction-receipt-image" src="{{ $receiptUrl }}" alt="Bukti transaksi {{ $transaction->category }}">
                                                    </button>
                                                @else
                                                    <button class="transaction-receipt" type="button" data-receipt-preview data-receipt-url="{{ $receiptUrl }}" data-receipt-kind="pdf">Lihat bukti transaksi</button>
                                                @endif
                                            @endif
                                        </div>
                                    </div>
                                    <strong class="transaction-amount {{ $isIncome ? 'income' : 'expense' }}">{{ $isIncome ? '+' : '−' }} Rp {{ number_format($transaction->amount, 0, ',', '.') }}</strong>
                                </article>
                            @endforeach
                        </div>
                    @endforeach
                </div>
                @if ($recentTransactions->count() > 8)
                    <div class="transaction-controls" aria-label="Navigasi aktivitas kas">
                        <button class="slider-button" type="button" data-slider-prev aria-label="Halaman sebelumnya">← Sebelumnya</button>
                        <button class="slider-button" type="button" data-slider-next aria-label="Halaman berikutnya">Berikutnya →</button>
                    </div>
                @endif
            @endif
        </section>

    </main>

    @include('layouts._receipt-preview')
    <footer class="site-footer">Kas RT · Informasi kas lingkungan untuk warga</footer>
    <script>
        (() => {
            const slider = document.getElementById('transaction-slider');
            if (!slider) return;

            const slides = [...slider.querySelectorAll('[data-slide]')];
            const previous = document.querySelector('[data-slider-prev]');
            const next = document.querySelector('[data-slider-next]');
            let current = 0;

            const showSlide = (index) => {
                current = Math.max(0, Math.min(index, slides.length - 1));
                slides.forEach((slide, slideIndex) => {
                    slide.hidden = slideIndex !== current;
                });
                if (previous) previous.disabled = current === 0;
                if (next) next.disabled = current === slides.length - 1;
            };

            previous?.addEventListener('click', () => showSlide(current - 1));
            next?.addEventListener('click', () => showSlide(current + 1));
            showSlide(0);
        })();
    </script>
</body>
</html>
