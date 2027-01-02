<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="X-UA-Compatible" content="ie=edge">

    {{-- SEO & Open Graph --}}
    <title>@yield('title', 'ARFAKA Tour & Travel - Tour Organizer Terpercaya')</title>
    <meta name="description" content="@yield('meta_description', 'ARFAKA Tour Organizer (PT. Arfaka Pratama Abadi) melayani paket wisata domestik & mancanegara, private trip, open trip, family gathering, corporate outing, dan study tour.')">
    <link rel="canonical" href="{{ url()->current() }}">

    <meta property="og:type" content="website">
    <meta property="og:site_name" content="ARFAKA Tour Organizer">
    <meta property="og:title" content="@yield('title', 'ARFAKA Tour & Travel - Tour Organizer Terpercaya')">
    <meta property="og:description" content="@yield('meta_description', 'ARFAKA Tour Organizer melayani paket wisata domestik & mancanegara, private trip, open trip, family gathering, corporate outing, dan study tour.')">
    <meta property="og:url" content="{{ url()->current() }}">
    <meta property="og:image" content="@yield('og_image', asset('img/posterHome.webp'))">

    {{-- Vite CSS & JS --}}
    @vite(['resources/css/app.css', 'resources/js/app.js'])

    {{-- Favicon --}}
    <link rel="icon" type="image/webp" href="{{ asset('img/logoWeb.webp') }}">
</head>

<body class="font-sans antialiased text-gray-950 bg-white flex flex-col min-h-screen overflow-x-hidden">

    {{-- Navbar selalu tampil di atas --}}
    <x-navbar />

    {{-- Di sinilah konten spesifik dari halaman (Home, About, dll) akan masuk --}}
    <main class="grow">
        @yield('content')
    </main>

    {{-- Footer selalu tampil di bawah --}}
    <x-footer />

    {{-- untuk script animasi dll --}}
    @stack('scripts')
</body>

</html>
