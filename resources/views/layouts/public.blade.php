<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>@yield('title', config('hugo.nama'))</title>
    <meta name="description" content="@yield('description', 'Grooming dan Pet Hotel dengan laporan perawatan di setiap kunjungan. Reservasi online, bayar DP lewat QRIS, dan unduh Healthy Report Card dari akun Anda.')">

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Bricolage+Grotesque:opsz,wght@12..96,600;12..96,800&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
{{-- x-data kosong: supaya atribut Alpine di seluruh halaman (menu seluler, dll.) punya scope --}}
<body x-data class="bg-bubble-50 font-sans text-ink antialiased">
    @yield('content')
    @stack('modals')
</body>
</html>
