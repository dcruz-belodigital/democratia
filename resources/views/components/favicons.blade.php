{{--
    The brand mark, in the three forms browsers actually ask for. All are generated
    from the accent colour in resources/css/app.css by `php artisan brand:icons`,
    so the tab icon is the same dot that sits before the wordmark in the header.

    Order matters: browsers that understand SVG prefer it and get the palette that
    matches their chrome, and everything else falls back to the .ico.
--}}
<link rel="icon" href="{{ asset('favicon.ico') }}" sizes="32x32">
<link rel="icon" href="{{ asset('favicon.svg') }}" type="image/svg+xml">
<link rel="apple-touch-icon" href="{{ asset('apple-touch-icon.png') }}">
