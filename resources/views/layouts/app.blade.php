<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Painel') · {{ \App\Models\Setting::get('brand.name') }}</title>
    <link rel="icon" type="image/svg+xml" href="{{ asset('images/logo.svg') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Figtree:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="{{ asset('css/sgpa.css') }}" rel="stylesheet">
    @stack('styles')
</head>
<body x-data="{ menu: false }" @keydown.escape.window="menu = false">
<div class="sg-shell">
    <aside class="sg-sidebar" :class="{ 'is-open': menu }" aria-label="Menu principal">
        @include('layouts.partials.sidebar')
    </aside>
    <div class="sg-backdrop" x-show="menu" x-cloak @click="menu = false"></div>

    <div class="sg-main">
        <header class="sg-topbar">
            <button class="btn btn-light d-lg-none" type="button" @click="menu = true" aria-label="Abrir menu">
                <i class="bi bi-list fs-5"></i>
            </button>
            <span class="text-muted small d-none d-lg-inline">{{ now()->translatedFormat('l, j \d\e F \d\e Y') }}</span>

            <div class="dropdown ms-auto">
                <button class="btn btn-link text-decoration-none text-reset d-flex align-items-center gap-2 p-0" data-bs-toggle="dropdown" aria-expanded="false">
                    <span class="sg-avatar">{{ mb_strtoupper(mb_substr(auth()->user()->name, 0, 1)) }}</span>
                    <span class="text-start d-none d-sm-block lh-sm">
                        <span class="d-block fw-semibold small">{{ auth()->user()->name }}</span>
                        <span class="d-block text-muted" style="font-size:.76rem">{{ auth()->user()->getRoleNames()->first() ?? 'Sem perfil' }}</span>
                    </span>
                    <i class="bi bi-chevron-down small text-muted"></i>
                </button>
                <ul class="dropdown-menu dropdown-menu-end">
                    <li><a class="dropdown-item" href="{{ route('profile.edit') }}"><i class="bi bi-key me-2"></i>Alterar palavra-passe</a></li>
                    <li><hr class="dropdown-divider"></li>
                    <li>
                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <button class="dropdown-item" type="submit"><i class="bi bi-box-arrow-right me-2"></i>Terminar sessão</button>
                        </form>
                    </li>
                </ul>
            </div>
        </header>

        <main class="sg-content">
            @if (session('portal_preview') && ! auth()->user()->customer_id)
                <div class="alert alert-warning d-flex justify-content-between align-items-center flex-wrap gap-2" role="status">
                    <span><i class="bi bi-eye me-2"></i>Pré-visualização: está a ver o portal de <strong>{{ session('portal_preview_name') }}</strong>. É só de leitura.</span>
                    <a href="{{ route('portal.preview.exit') }}" class="btn btn-sm btn-outline-dark">Sair da pré-visualização</a>
                </div>
            @endif
            @if (session('status'))
                <div class="alert alert-success d-flex align-items-center gap-2" role="status">
                    <i class="bi bi-check-circle-fill"></i> {{ session('status') }}
                </div>
            @endif
            @if (session('error'))
                <div class="alert alert-danger d-flex align-items-center gap-2" role="alert">
                    <i class="bi bi-exclamation-triangle-fill"></i> {{ session('error') }}
                </div>
            @endif

            @yield('content')
        </main>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/alpinejs@3.14.1/dist/cdn.min.js" defer></script>
<script>
    /* Reduz as fotografias antes de as enviar: menos dados, menos memória e nunca ultrapassa o limite do servidor. */
    (function () {
        var MAX = 1600;

        function dims(file) {
            return file.slice(0, 65536).arrayBuffer().then(function (ab) {
                var b = new Uint8Array(ab);
                if (b[0] === 0x89 && b[1] === 0x50) {
                    var dv = new DataView(ab);
                    return { w: dv.getUint32(16), h: dv.getUint32(20) };
                }
                if (b[0] === 0xFF && b[1] === 0xD8) {
                    var i = 2;
                    while (i < b.length - 9) {
                        if (b[i] !== 0xFF) { i++; continue; }
                        var m = b[i + 1];
                        if (m === 0xFF) { i++; continue; }
                        if (m >= 0xC0 && m <= 0xCF && m !== 0xC4 && m !== 0xC8 && m !== 0xCC) {
                            return { h: (b[i + 5] << 8) | b[i + 6], w: (b[i + 7] << 8) | b[i + 8] };
                        }
                        i += 2 + ((b[i + 2] << 8) | b[i + 3]);
                    }
                }
                return null;
            }).catch(function () { return null; });
        }

        document.addEventListener('change', function (e) {
            var input = e.target;
            if (!(input instanceof HTMLInputElement) || input.type !== 'file' || !input.files || input.files.length !== 1) return;

            var file = input.files[0];
            if (!/^image\/(jpeg|png|webp)$/.test(file.type) || file.size < 400 * 1024) return;
            if (!window.createImageBitmap || !window.DataTransfer || input.dataset.reducing) return;

            input.dataset.reducing = '1';

            dims(file).then(function (d) {
                var opts = { imageOrientation: 'from-image', resizeQuality: 'medium' };

                if (d) {
                    if (Math.max(d.w, d.h) <= MAX && file.size < 1500000) return null;
                    if (d.w >= d.h) { opts.resizeWidth = Math.min(d.w, MAX); } else { opts.resizeHeight = Math.min(d.h, MAX); }
                } else {
                    opts.resizeWidth = MAX;
                }

                return createImageBitmap(file, opts);
            }).then(function (bmp) {
                if (!bmp) return null;

                var canvas = document.createElement('canvas');
                canvas.width = bmp.width;
                canvas.height = bmp.height;
                canvas.getContext('2d').drawImage(bmp, 0, 0);
                if (bmp.close) bmp.close();

                return new Promise(function (resolve) {
                    canvas.toBlob(function (blob) { canvas.width = canvas.height = 0; resolve(blob); }, 'image/jpeg', 0.78);
                });
            }).then(function (blob) {
                if (!blob || blob.size >= file.size) return;

                var dt = new DataTransfer();
                dt.items.add(new File([blob], file.name.replace(/\.[^.]+$/, '') + '.jpg', { type: 'image/jpeg', lastModified: Date.now() }));
                input.files = dt.files;
            }).catch(function () { /* se não for possível reduzir, envia-se a original */ })
              .then(function () { delete input.dataset.reducing; });
        });
    })();
</script>
@stack('scripts')
</body>
</html>
