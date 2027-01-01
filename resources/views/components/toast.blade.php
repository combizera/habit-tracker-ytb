@foreach(['success', 'error', 'warning'] as $type)
  @if(session()->has($type))
    <x-toast.message :$type>{{ session($type) }}</x-toast.message>
    @break
  @endif
@endforeach

{{-- Copied by toast.js to show a message without reloading the page --}}
@foreach(['success', 'error', 'warning'] as $type)
  <template id="toast-{{ $type }}">
    <x-toast.message :$type />
  </template>
@endforeach
