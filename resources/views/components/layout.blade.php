@props([
  'title' => null,
  'resume' => null,
  'image' => null,
  'bare' => false,
])
@php($hasTabBar = ! $bare && auth()->check() && Route::is('habits.*', 'account.*'))

<!doctype html>
<html lang="pt-br">
  <head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">

    {{-- SEO [Title/Description/Favicon/Canonical] --}}
    <x-seo :$title :$resume />

    {{-- OG Meta Tags --}}
    <x-seo.og-tags :$title :$resume :$image />

    {{-- Twitter Meta Tags --}}
    <x-seo.twitter-tags :$title :$resume />

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=IBM+Plex+Mono:ital,wght@0,100;0,200;0,300;0,400;0,500;0,600;0,700;1,100;1,200;1,300;1,400;1,500;1,600;1,700&family=Lato:ital,wght@0,100;0,300;0,400;0,700;0,900;1,100;1,300;1,400;1,700;1,900&display=swap" rel="stylesheet">

    @vite('resources/css/app.css')
  </head>

  <body @class(['font-mono relative habit-bg min-h-dvh flex flex-col justify-between', 'max-md:pb-13' => $hasTabBar])>
    {{-- HEADER --}}
    @unless($bare)
      <x-header />
    @endunless

    {{ $slot }}

    {{-- FOOTER --}}
    @unless($bare)
      <x-footer />
    @endunless

    @if($hasTabBar)
      <x-tab-bar />
    @endif

    {{-- TOAST --}}
    <x-toast />

    <script type="module" src="{{ Vite::asset('resources/js/app.js') }}"></script>
  </body>
</html>
