<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'Karcis Digital') — ParkSpot</title>
    <link rel="icon" type="image/svg+xml" href="{{ asset('images/logos/parkspot_pin_mark.svg') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=JetBrains+Mono:wght@500;600;700&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <script type="speculationrules">
    {
        "prefetch": [{
            "tag": "parkspot-guest-prefetch",
            "where": {
                "and": [
                    { "href_matches": "/guest/*" },
                    { "not": { "href_matches": "/receipt/*" } },
                    { "not": { "selector_matches": ".do-not-prefetch" } }
                ]
            },
            "eagerness": "moderate"
        }]
    }
    </script>
</head>
<body class="min-h-screen bg-[#F7F7F5] text-[#18181B] flex justify-center">
    <div class="w-full max-w-[420px] min-h-screen bg-white border-x border-[#E4E4E7] flex flex-col">
        @yield('content')
    </div>
</body>
</html>
