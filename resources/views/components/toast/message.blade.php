@props([
  'type' => 'warning',
])
@php
 $styles = [
    'success' => 'bg-green-100 border-green-400 text-green-700',
    'error' => 'bg-red-100 border-red-400 text-red-700',
    'warning' => 'bg-yellow-100 border-yellow-400 text-yellow-700',
 ];
@endphp
<div
  data-toast
  role="{{ $type === 'error' ? 'alert' : 'status' }}"
  class="toast pointer-events-none fixed bottom-20 right-4 left-4 md:bottom-auto md:top-22 md:left-auto md:right-20 z-10 border-2 p-3 flex gap-2 items-center {{ $styles[$type] }}"
>
  {{-- ICON --}}
  <x-dynamic-component :component="'icons.' . $type" class="shrink-0" />

  {{-- MESSAGE --}}
  <p data-toast-message>{{ $slot }}</p>
</div>
