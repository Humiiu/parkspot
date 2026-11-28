<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'ParkSpot') — ParkSpot</title>
    <link rel="icon" type="image/svg+xml" href="{{ asset('images/logos/parkspot_pin_mark.svg') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=JetBrains+Mono:wght@500;600;700&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <script type="speculationrules">
    {
        "prefetch": [{
            "tag": "parkspot-nav-prefetch",
            "where": {
                "and": [
                    { "href_matches": "/*" },
                    { "not": { "href_matches": "/logout*" } },
                    { "not": { "href_matches": "/receipt/*" } },
                    { "not": { "href_matches": "/owner/rekap/pdf*" } },
                    { "not": { "href_matches": "/owner/rekap/excel*" } },
                    { "not": { "href_matches": "/*\\?*(^|&)refresh=*" } },
                    { "not": { "selector_matches": ".do-not-prefetch" } },
                    { "not": { "selector_matches": "[rel~=nofollow]" } }
                ]
            },
            "eagerness": "moderate"
        }]
    }
    </script>
</head>
<body class="min-h-screen bg-white text-[#18181B] flex flex-col">
    <div id="parkspot-nav-progress" aria-hidden="true"></div>
    @php
        $user = $user ?? session('parkspot_user', []);
        $role = $user['role'] ?? '';
        $nama = $user['nama_lengkap'] ?? 'Pengguna';
        $inisial = collect(explode(' ', trim($nama)))->filter()->map(fn($w) => strtoupper($w[0]))->take(2)->implode('') ?: 'PS';
        $navItems = match ($role) {
            'petugas' => [
                ['label' => 'Gerbang Masuk & Keluar', 'route' => 'pos.gate_in', 'active' => request()->routeIs('pos.gate_in', 'pos.gate_out')],
                ['label' => 'Denah Slot (2×6)', 'route' => 'pos.denah', 'active' => request()->routeIs('pos.denah')],
                ['label' => 'Tutup Shift', 'route' => 'pos.close_shift', 'active' => request()->routeIs('pos.close_shift')],
            ],
            'admin' => [
                ['label' => 'Denah Slot (2×6)', 'route' => 'admin.denah', 'active' => request()->routeIs('admin.denah')],
                ['label' => 'Master Data', 'route' => 'admin.master', 'active' => request()->routeIs('admin.master*')],
                ['label' => 'Jadwal & Shift', 'route' => 'admin.shift', 'active' => request()->routeIs('admin.shift*')],
                ['label' => 'Log Aktivitas', 'route' => 'admin.logs', 'active' => request()->routeIs('admin.logs')],
            ],
            'owner' => [
                ['label' => 'Rekap & Audit Shift', 'route' => 'owner.rekap', 'active' => request()->routeIs('owner.rekap*')],
                ['label' => 'Jadwal & Tutup Shift', 'route' => 'owner.shift', 'active' => request()->routeIs('owner.shift*')],
            ],
            default => [],
        };
        $hideNav = $hideNav ?? false;
    @endphp

    {{-- TOP BAR HORIZONTAL 64PX SERAGAM (PATOKAN A2a v2) --}}
    <header class="parkspot-topbar h-16 w-full bg-white border-b border-[#E4E4E7] px-6 lg:px-10 flex items-center justify-between shrink-0">
        <div class="flex items-center gap-8 lg:gap-10 h-full">
            <a href="{{ $role === 'admin' ? route('admin.denah') : ($role === 'owner' ? route('owner.rekap') : route('pos.gate_in')) }}" class="flex items-center gap-3 shrink-0">
                <img src="{{ asset('images/logos/parkspot_pin_mark.svg') }}" alt="ParkSpot" class="w-8 h-9 object-contain">
                <span class="text-xl font-bold tracking-tight">
                    <span class="text-[#1B365D]">Park</span><span class="text-[#2E5A88]">Spot</span>
                </span>
            </a>

            @if(!$hideNav && count($navItems) > 0)
                <nav class="hidden md:flex items-center gap-2 h-full">
                    @foreach($navItems as $item)
                        <a href="{{ route($item['route']) }}"
                           class="h-full px-4 flex items-center text-[15px] border-b-[3px] transition-colors {{ $item['active'] ? 'border-[#1B365D] text-[#18181B] font-bold' : 'border-transparent text-[#52525B] font-medium hover:text-[#18181B]' }}">
                            {{ $item['label'] }}
                        </a>
                    @endforeach
                </nav>
            @endif
        </div>

        <div class="flex items-center gap-5">
            @if(!empty($user['id_user']))
                <div class="flex items-center gap-3">
                    <div class="w-9 h-9 rounded-full bg-[#F4F4F5] text-[#1B365D] font-bold text-sm flex items-center justify-center">
                        {{ $inisial }}
                    </div>
                    <span class="hidden sm:inline text-sm font-medium text-[#18181B]">{{ $nama }}</span>
                </div>
                <div class="w-px h-6 bg-[#E4E4E7]"></div>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="text-sm font-medium text-[#52525B] hover:text-[#18181B] px-2 py-2 cursor-pointer">
                        Keluar Akun
                    </button>
                </form>
            @else
                <span class="text-[13px] font-medium text-[#71717A]">Portal Staf · Admin, Petugas &amp; Owner</span>
            @endif
        </div>
    </header>

    {{-- FLASH NOTIFICATION BAR --}}
    @if(session('success') || session('error') || $errors->any())
        <div class="px-6 lg:px-10 pt-4">
            @if(session('success'))
                <div class="rounded-lg border border-[#4ADE80] bg-[#F0FDF4] px-4 py-3 text-sm font-medium text-[#15803D] flex items-center justify-between">
                    <span>{{ session('success') }}</span>
                    <button onclick="this.parentElement.remove()" class="text-xs underline ml-4 cursor-pointer">Tutup</button>
                </div>
            @endif
            @if(session('error'))
                <div class="rounded-lg border-l-4 border-[#DC2626] bg-[#FEF2F2] px-4 py-3 text-sm font-medium text-[#991B1B] flex items-center justify-between">
                    <span>{{ session('error') }}</span>
                    <button onclick="this.parentElement.remove()" class="text-xs underline ml-4 cursor-pointer">Tutup</button>
                </div>
            @endif
            @if($errors->any())
                <div class="rounded-lg border-l-4 border-[#DC2626] bg-[#FEF2F2] px-4 py-3 text-sm text-[#991B1B]">
                    <ul class="list-disc pl-5 space-y-0.5">
                        @foreach($errors->all() as $err)
                            <li>{{ $err }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif
        </div>
    @endif

    <main class="flex-1 flex flex-col">
        @yield('content')
    </main>

    {{-- HIDDEN IFRAME UNTUK DIRECT PRINT THERMAL 58MM --}}
    <iframe id="parkspot-print-frame" class="hidden" title="Direct Print 58mm"></iframe>
    <script>
        function directPrintReceipt(url) {
            const iframe = document.getElementById('parkspot-print-frame');
            iframe.onload = function () {
                try {
                    iframe.contentWindow.focus();
                    iframe.contentWindow.print();
                } catch (e) {
                    window.open(url, '_blank');
                }
            };
            iframe.src = url;
        }

        // Top loading bar & fallback hover-prefetch (untuk browser tanpa Speculation Rules)
        (function () {
            const bar = document.getElementById('parkspot-nav-progress');
            let timer = null;

            function startBar() {
                if (!bar) return;
                clearTimeout(timer);
                bar.style.width = '18%';
                bar.classList.add('is-active');
                timer = setTimeout(() => { bar.style.width = '68%'; }, 90);
            }

            function resetBar() {
                if (!bar) return;
                clearTimeout(timer);
                bar.classList.remove('is-active');
                bar.style.width = '0%';
            }

            window.addEventListener('pageshow', resetBar);

            document.addEventListener('click', (e) => {
                if (e.defaultPrevented || e.metaKey || e.ctrlKey || e.shiftKey || e.altKey || e.button !== 0) return;
                const a = e.target.closest('a[href]');
                if (!a) return;
                if (a.target === '_blank' || a.hasAttribute('download')) return;
                const href = a.getAttribute('href') || '';
                if (!href || href.startsWith('#') || href.startsWith('javascript:')) return;
                try {
                    const url = new URL(a.href, window.location.origin);
                    if (url.origin !== window.location.origin) return;
                    if (url.pathname.startsWith('/receipt/') || url.pathname.endsWith('/pdf') || url.pathname.endsWith('/excel')) return;
                    if (url.href === window.location.href) return;
                    startBar();
                } catch {}
            });

            document.addEventListener('submit', (e) => {
                if (e.defaultPrevented) return;
                const form = e.target;
                if (form && form.target !== '_blank') startBar();
            });

            const supportsSpeculation = typeof HTMLScriptElement !== 'undefined'
                && typeof HTMLScriptElement.supports === 'function'
                && HTMLScriptElement.supports('speculationrules');

            if (!supportsSpeculation) {
                const prefetched = new Set();
                const maybePrefetch = (e) => {
                    const a = e.target.closest('a[href]');
                    if (!a || a.target === '_blank' || a.hasAttribute('download') || a.classList.contains('do-not-prefetch')) return;
                    try {
                        const url = new URL(a.href, window.location.origin);
                        if (url.origin !== window.location.origin || url.href === window.location.href) return;
                        if (url.pathname.startsWith('/logout') || url.pathname.startsWith('/receipt/') || url.pathname.endsWith('/pdf') || url.pathname.endsWith('/excel')) return;
                        if (url.searchParams.has('refresh') || prefetched.has(url.href)) return;
                        prefetched.add(url.href);
                        const link = document.createElement('link');
                        link.rel = 'prefetch';
                        link.href = url.href;
                        document.head.appendChild(link);
                    } catch {}
                };
                document.addEventListener('pointerenter', maybePrefetch, true);
                document.addEventListener('touchstart', maybePrefetch, { passive: true, capture: true });
            }
        })();
    </script>
    @stack('scripts')
</body>
</html>
