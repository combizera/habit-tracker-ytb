@props([
  'id',
  'title',
  'action',
  'method' => 'DELETE',
  'confirm' => 'Excluir',
  'open' => false,
  'fields' => null,
])

<dialog
  id="{{ $id }}"
  tabindex="-1"
  data-dialog
  @if($open) data-dialog-starts-open @endif
  aria-labelledby="{{ $id }}-title"
  aria-describedby="{{ $id }}-description"
  class="habit-shadow-lg m-auto w-[calc(100%-2rem)] max-w-md bg-white outline-none backdrop:bg-black/50"
>
  <form action="{{ $action }}" method="POST" class="flex flex-col gap-4 p-6">
    @csrf
    @method($method)

    <h2 id="{{ $id }}-title" class="font-bold text-xl wrap-anywhere">
      {{ $title }}
    </h2>

    <div id="{{ $id }}-description">
      {{ $slot }}
    </div>

    {{ $fields }}

    <div class="flex flex-wrap justify-end gap-3">
      {{-- Not a submit button, or Enter in a field would cancel --}}
      <button
        type="button"
        data-dialog-close
        class="habit-shadow-lg habit-btn bg-white p-2"
      >
        Cancelar
      </button>

      <button type="submit" class="habit-shadow-lg habit-btn bg-red-500 text-white p-2">
        {{ $confirm }}
      </button>
    </div>
  </form>
</dialog>
