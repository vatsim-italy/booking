<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">

<head>
    <meta charset="utf-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <!-- CSRF Token -->
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>{{ config('app.name', 'Laravel') }}</title>

    <!-- Styles & Scripts -->
    @vite(['resources/sass/app.scss', 'resources/js/app.js'])
    @if (request()->routeIs('admin*'))
        @vite(['resources/js/flatpickr.js', 'resources/js/tinymce.js'])
    @endif

    @livewireStyles

    <!-- Robots -->
    <meta name="robots" content="noindex" />
</head>

<body>
    <div id="app">
        <!-- Skip link (accessibility) -->
        <a class="skip-link visually-hidden-focusable position-absolute bg-white p-2" href="#main-content">{{ __('Skip to content') }}</a>

        @include('layouts.navbar')
        <main class="py-4" id="main-content" tabindex="-1">
            <div class="container">

                <nav aria-label="breadcrumb">
                    <ol class="breadcrumb">
                        @foreach (Breadcrumbs::current() as $crumbs)
                            @if ($crumbs->url() && !$loop->last)
                                <li class="breadcrumb-item">
                                    <a href="{{ $crumbs->url() }}">{{ $crumbs->title() }}</a>
                                </li>
                            @else
                                <li class="breadcrumb-item active" aria-current="page">{{ $crumbs->title() }}</li>
                            @endif
                        @endforeach
                    </ol>
                </nav>

                @yield('content')
                @include('layouts.footer')
            </div>
        </main>
    </div>
    @stack('forms')
    <!-- Scripts -->
    @stack('scripts')
    @livewireScripts
</body>

</html>
