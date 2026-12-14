<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="csrf-token" content="{{ csrf_token() }}">
<meta name="theme-color" content="#071426">
<title>{{ $title ? $title.' · SecuZorg Group' : 'SecuZorg Group · Uw beveiliging, onze zorg' }}</title>
@isset($description)
    <meta name="description" content="{{ $description }}">
@endisset
<link rel="icon" href="{{ asset('favicon.svg') }}" type="image/svg+xml">
@vite(['resources/css/app.css', 'resources/js/app.js'])
