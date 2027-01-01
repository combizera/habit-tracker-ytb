<x-layout title="Gerenciar hábitos">
  <main class="max-w-5xl mx-auto py-6 md:py-10 px-4 w-full grow">

    {{-- NAVBAR --}}
    <x-navbar />

    <div class="flex flex-col gap-4 items-start">
      <x-title>
        Gerenciar hábitos
      </x-title>

      <ul class="flex flex-col gap-2 mt-2 w-full">
          @forelse($habits as $item)
            <li class="flex gap-2 items-center justify-between w-full">
              {{-- ITEM --}}
              <div class="habit-shadow-lg p-2 bg-[#FFDAAC] w-full min-w-0">
                <p class="font-bold text-lg wrap-anywhere">
                  {{ $item->name }}
                </p>
              </div>

              {{-- EDIT --}}
              <a
                class="bg-white habit-shadow-lg size-11 shrink-0 flex items-center justify-center hover:opacity-50"
                aria-label="Editar {{ $item->name }}"
                href="{{ route('habits.edit', $item->id) }}"
              >
                <x-icons.edit />
              </a>

              {{-- DELETE --}}
              <button
                type="button"
                data-dialog-open="delete-habit-{{ $item->id }}"
                aria-haspopup="dialog"
                aria-label="Excluir {{ $item->name }}"
                class="habit-shadow-lg bg-red-500 text-white size-11 shrink-0 flex items-center justify-center hover:opacity-50 cursor-pointer"
              >
                <x-icons.trash />
              </button>

              <x-confirm-dialog
                id="delete-habit-{{ $item->id }}"
                :title="'Excluir “'.$item->name.'”?'"
                :action="route('habits.destroy', $item)"
                confirm="Excluir hábito"
              >
                <p>
                  Todo o histórico desse hábito também será apagado. Não dá para desfazer.
                </p>
              </x-confirm-dialog>
            </li>
          @empty
            <li>
              Ainda não tem nenhum hábito cadastrado
            </li>
          @endforelse
        </ul>

      <a href="{{ route('habits.create') }}" class="p-2 habit-shadow-lg bg-habit-orange habit-btn">
        + Adicionar
      </a>
    </div>
  </main>
</x-layout>
