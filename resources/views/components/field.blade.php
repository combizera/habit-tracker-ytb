@props([
  'name',
  'label',
  'type' => 'text',
  'value' => null,
])
@php($invalid = $errors->has($name))
<div class="flex flex-col-reverse gap-2">
  @if($invalid)
    <p id="{{ $name }}-error" class="text-red-600 text-sm">
      {{ $errors->first($name) }}
    </p>
  @endif
  <input
    type="{{ $type }}"
    id="{{ $name }}"
    name="{{ $name }}"
    value="{{ $value }}"
    @if($invalid) aria-invalid="true" aria-describedby="{{ $name }}-error" @endif
    {{ $attributes }}
  >
  <label for="{{ $name }}">
    {{ $label }}
  </label>
</div>
