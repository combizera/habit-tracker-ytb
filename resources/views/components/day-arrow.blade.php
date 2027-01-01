@props([
  'label',
  'href' => null,
])
{{-- Without a link, the arrow keeps its place but cannot be used --}}
@if($href)
  <a href="{{ $href }}" aria-label="{{ $label }}" title="{{ $label }}" class="habit-shadow-lg bg-white size-11 flex items-center justify-center shrink-0">
    {{ $slot }}
  </a>
@else
  <span class="habit-shadow-lg bg-white size-11 flex items-center justify-center shrink-0 opacity-30 pointer-events-none" aria-hidden="true">
    {{ $slot }}
  </span>
@endif
