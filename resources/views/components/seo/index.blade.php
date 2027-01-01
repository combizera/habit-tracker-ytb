{{-- TITLE --}}
<title>
  @unless($title === config('app.name')){{ $title }} | @endunless{{ config('app.name') }}
</title>

{{-- DESCRIPTION --}}
@if (!empty($resume))
  <meta name="description" content="{{ strip_tags($resume) }}" />
@else
  <meta name="description" content="{{ config('app.name') }}" />
@endif

{{-- FAVICON --}}
<link rel="icon" href="{{ asset('favicon.ico') }}" sizes="32x32">
<link rel="icon" href="{{ asset('favicon.svg') }}" type="image/svg+xml">

{{-- CANONICAL TAG --}}
{{-- TODO: deixar para na pag 404 não exibir isso --}}
<link rel="canonical" href="{{ request()->url() }}">
