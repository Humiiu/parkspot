<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'ParkSpot') — ParkSpot</title>
    <link rel="icon" type="image/svg+xml" href="{{ asset('images/logos/parkspot_pin_mark.svg') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=JetBrains+Mono:wght@500;600;700&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet" media="print" onload="this.media='all'">
    <noscript><link href="https://fonts.googleapis.com/css2?family=JetBrains+Mono:wght@500;600;700&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet"></noscript>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-white text-[#18181B] flex flex-col">
    <div id="parkspot-nav-progress" aria-hidden="true"></div>
    @php
        $user = $user ?? session('parkspot_user', []);
        $role = $user['role'] ?? '';
        $nama = $user['nama_lengkap'] ?? 'User';
        $inisial = collect(explode(' ', trim($nama)))->filter()->map(fn($w) => strtoupper($w[0]))->take(2)->implode('') ?: 'PS';
        $navItems = match ($role) {
            'petugas' => [
                ['label' => 'Gate POS', 'route' => 'pos.gate_in', 'active' => request()->routeIs('pos.gate_in', 'pos.gate_out')],
                ['label' => 'History', 'route' => 'pos.history', 'active' => request()->routeIs('pos.history')],
                ['label' => 'Parking Map', 'route' => 'pos.denah', 'active' => request()->routeIs('pos.denah')],
                ['label' => 'Close Shift', 'route' => 'pos.close_shift', 'active' => request()->routeIs('pos.close_shift')],
            ],
            'admin' => [
                ['label' => 'Parking Map', 'route' => 'admin.denah', 'active' => request()->routeIs('admin.denah')],
                ['label' => 'Transactions', 'route' => 'admin.transactions', 'active' => request()->routeIs('admin.transactions')],
                ['label' => 'Master Data', 'route' => 'admin.master', 'active' => request()->routeIs('admin.master*')],
                ['label' => 'Shifts', 'route' => 'admin.shift', 'active' => request()->routeIs('admin.shift*')],
                ['label' => 'Activity Log', 'route' => 'admin.logs', 'active' => request()->routeIs('admin.logs')],
            ],
            'owner' => [
                ['label' => 'Reports', 'route' => 'owner.rekap', 'active' => request()->routeIs('owner.rekap*')],
                ['label' => 'Transactions', 'route' => 'owner.transactions', 'active' => request()->routeIs('owner.transactions')],
                ['label' => 'Shifts', 'route' => 'owner.shift', 'active' => request()->routeIs('owner.shift*')],
            ],
            default => [],
        };
        $hideNav = $hideNav ?? false;
    @endphp

    {{-- TOP BAR HORIZONTAL 64PX SERAGAM (PATOKAN A2a v2) --}}
    <header id="parkspot-header" class="parkspot-topbar h-16 w-full bg-white border-b border-[#E4E4E7] px-6 lg:px-10 flex items-center justify-between shrink-0">
        <div class="flex items-center gap-8 lg:gap-10 h-full">
            <a href="{{ $role === 'admin' ? route('admin.denah') : ($role === 'owner' ? route('owner.rekap') : route('pos.gate_in')) }}" class="flex items-center gap-3 shrink-0">
                <img src="{{ asset('images/logos/parkspot_pin_mark.svg') }}" alt="" aria-hidden="true" class="w-8 h-9 object-contain">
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
                        Sign Out
                    </button>
                </form>
            @endif
        </div>
    </header>

    {{-- FLASH NOTIFICATION BAR --}}
    <div id="parkspot-flash">
    @if(session('success') || session('error') || $errors->any())
        <div class="parkspot-flash-enter px-6 lg:px-10 pt-4">
            @if(session('success'))
                <div class="rounded-lg border border-[#4ADE80] bg-[#F0FDF4] px-4 py-3 text-sm font-medium text-[#15803D] flex items-center justify-between">
                    <span>{{ session('success') }}</span>
                    <button onclick="this.parentElement.remove()" class="text-xs underline ml-4 cursor-pointer">Dismiss</button>
                </div>
            @endif
            @if(session('error'))
                <div class="rounded-lg border-l-4 border-[#DC2626] bg-[#FEF2F2] px-4 py-3 text-sm font-medium text-[#991B1B] flex items-center justify-between">
                    <span>{{ session('error') }}</span>
                    <button onclick="this.parentElement.remove()" class="text-xs underline ml-4 cursor-pointer">Dismiss</button>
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
    </div>

    <main id="parkspot-main" class="flex-1 flex flex-col">
        @yield('content')
    </main>

    {{-- HIDDEN IFRAME UNTUK DIRECT PRINT THERMAL 58MM --}}
    <iframe id="parkspot-print-frame" class="hidden" title="Direct Print 58mm"></iframe>
    <script>
        window.__parkspotTimers = window.__parkspotTimers || [];
        window.__parkspotRegisterTimer = function (id) {
            window.__parkspotTimers.push(id);
            return id;
        };
        window.__parkspotClearTimers = function () {
            while (window.__parkspotTimers.length) {
                clearInterval(window.__parkspotTimers.pop());
            }
        };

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

        // SPA-style PJAX navigation + pointerdown pre-fetch (tanpa full reload, tanpa hover-spam server)
        (function () {
            const bar = document.getElementById('parkspot-nav-progress');
            let barTimer = null;
            let activeAbort = null;
            let prefetched = null;

            function startBar() {
                if (!bar) return;
                clearTimeout(barTimer);
                bar.style.width = '25%';
                bar.classList.add('is-active');
                barTimer = setTimeout(() => { bar.style.width = '78%'; }, 70);
            }

            function finishBar() {
                if (!bar) return;
                clearTimeout(barTimer);
                bar.style.width = '100%';
                setTimeout(() => {
                    bar.classList.remove('is-active');
                    bar.style.width = '0%';
                }, 90);
            }

            function resetBar() {
                if (!bar) return;
                clearTimeout(barTimer);
                bar.classList.remove('is-active');
                bar.style.width = '0%';
            }

            function getEligibleUrl(anchor) {
                if (!anchor || anchor.target === '_blank' || anchor.hasAttribute('download') || anchor.dataset.noPjax !== undefined) {
                    return null;
                }
                const href = anchor.getAttribute('href') || '';
                if (!href || href.startsWith('#') || href.startsWith('javascript:')) return null;
                try {
                    const url = new URL(anchor.href, window.location.origin);
                    if (url.origin !== window.location.origin) return null;
                    if (url.pathname.startsWith('/receipt/') || url.pathname.endsWith('/pdf') || url.pathname.endsWith('/excel') || url.pathname === '/logout') {
                        return null;
                    }
                    return url;
                } catch {
                    return null;
                }
            }

            function executeScripts(container) {
                if (!container) return;
                const scripts = container.querySelectorAll('script');
                scripts.forEach((oldScript) => {
                    const fresh = document.createElement('script');
                    for (const attr of oldScript.attributes) {
                        fresh.setAttribute(attr.name, attr.value);
                    }
                    fresh.textContent = oldScript.textContent;
                    oldScript.parentNode.replaceChild(fresh, oldScript);
                });
            }

            async function navigatePjax(targetUrl, pushState = true) {
                if (activeAbort) activeAbort.abort();
                const controller = new AbortController();
                activeAbort = controller;
                startBar();

                try {
                    let res;
                    if (prefetched && prefetched.url === targetUrl && (Date.now() - prefetched.ts) < 4000) {
                        const p = prefetched;
                        prefetched = null;
                        res = await p.promise;
                    } else {
                        res = await fetch(targetUrl, {
                            credentials: 'same-origin',
                            headers: { 'X-Requested-With': 'ParkSpot-PJAX' },
                            signal: controller.signal,
                        });
                    }

                    if (!res.ok) {
                        window.location.href = targetUrl;
                        return;
                    }

                    const html = await res.text();
                    const doc = new DOMParser().parseFromString(html, 'text/html');
                    const nextMain = doc.getElementById('parkspot-main');
                    if (!nextMain) {
                        window.location.href = res.url || targetUrl;
                        return;
                    }

                    window.__parkspotClearTimers();

                    const curHeader = document.getElementById('parkspot-header');
                    const nextHeader = doc.getElementById('parkspot-header');
                    if (curHeader && nextHeader) {
                        curHeader.innerHTML = nextHeader.innerHTML;
                    }

                    const curFlash = document.getElementById('parkspot-flash');
                    const nextFlash = doc.getElementById('parkspot-flash');
                    if (curFlash && nextFlash) {
                        curFlash.innerHTML = nextFlash.innerHTML;
                    }

                    const curMain = document.getElementById('parkspot-main');
                    curMain.classList.remove('parkspot-swap-in');
                    curMain.innerHTML = nextMain.innerHTML;
                    void curMain.offsetWidth;
                    curMain.classList.add('parkspot-swap-in');

                    const curScripts = document.getElementById('parkspot-page-scripts');
                    const nextScripts = doc.getElementById('parkspot-page-scripts');
                    if (curScripts && nextScripts) {
                        curScripts.innerHTML = nextScripts.innerHTML;
                    }

                    if (doc.title) document.title = doc.title;
                    if (pushState) {
                        history.pushState({ pjax: true }, '', res.url || targetUrl);
                    }

                    executeScripts(curMain);
                    executeScripts(curScripts);
                    window.scrollTo(0, 0);
                    finishBar();
                } catch (err) {
                    if (err && err.name === 'AbortError') return;
                    window.location.href = targetUrl;
                } finally {
                    if (activeAbort === controller) activeAbort = null;
                }
            }

            window.addEventListener('pageshow', resetBar);

            // Head-start ~80-120ms gratis saat mouse/jari mulai menekan link (tidak spam server saat cuma hover)
            document.addEventListener('pointerdown', (e) => {
                if (e.button !== 0 || e.metaKey || e.ctrlKey || e.shiftKey || e.altKey) return;
                const a = e.target.closest('a[href]');
                const url = getEligibleUrl(a);
                if (!url || url.href === window.location.href) return;
                if (prefetched && prefetched.url === url.href && (Date.now() - prefetched.ts) < 2500) return;

                prefetched = {
                    url: url.href,
                    ts: Date.now(),
                    promise: fetch(url.href, {
                        credentials: 'same-origin',
                        headers: { 'X-Requested-With': 'ParkSpot-PJAX' },
                    }),
                };
            }, { passive: true });

            document.addEventListener('click', (e) => {
                if (e.defaultPrevented || e.metaKey || e.ctrlKey || e.shiftKey || e.altKey || e.button !== 0) return;
                const a = e.target.closest('a[href]');
                const url = getEligibleUrl(a);
                if (!url) return;
                if (url.href === window.location.href) {
                    e.preventDefault();
                    return;
                }
                e.preventDefault();
                navigatePjax(url.href, true);
            });

            window.addEventListener('popstate', () => {
                navigatePjax(window.location.href, false);
            });

            document.addEventListener('submit', (e) => {
                if (e.defaultPrevented) return;
                const form = e.target;
                if (form && form.target !== '_blank') {
                    window.__parkspotClearTimers();
                    startBar();
                    const btn = e.submitter || form.querySelector('button[type="submit"]');
                    if (btn && !btn.disabled && (form.method || '').toLowerCase() === 'post') {
                        btn.style.opacity = '0.75';
                    }
                }
            });
        })();
    </script>
    <div id="parkspot-page-scripts">@stack('scripts')</div>
</body>
</html>
