@foreach(['success', 'error', 'warning'] as $type)
  @if(session()->has($type))
    <x-toast.message :$type>{{ session($type) }}</x-toast.message>
    @break
  @endif
@endforeach

{{-- Copied by toast.js to show an error without reloading the page --}}
<template id="toast-error">
  <x-toast.message type="error" />
</template>
