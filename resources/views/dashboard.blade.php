<x-layout>
  <main class="max-w-5xl mx-auto py-10 px-4 min-h-[80vh] w-full">
    {{-- NAVBAR --}}
    <x-navbar />

    {{-- CONTENT --}}
    <div class="flex flex-col gap-4 items-start">
      <x-title>
        {{ $today->locale('pt_BR')->translatedFormat('l, d \d\e F') }}
      </x-title>

      <ul class="flex flex-col gap-3 w-full">
        @forelse($habits as $item)
          <li>
            <form action="{{ route('habits.log', $item) }}" method="POST" data-habit-check>
              @csrf
              @method('PUT')
              <input type="hidden" name="date" value="{{ $today->toDateString() }}">

              <label class="habit-card habit-shadow-lg p-3 bg-[#FFDAAC] flex gap-3 items-center cursor-pointer select-none">
                <input
                  type="checkbox"
                  class="shrink-0 cursor-pointer"
                  autocomplete="off"
                  @checked($item->wasCompletedOn($today))
                />
                <span class="font-bold text-lg min-w-0 wrap-anywhere">
                  <span class="habit-card-name">{{ $item->name }}</span>
                </span>
              </label>
            </form>
          </li>
        @empty
          <p>
            Ainda não tem nenhum hábito cadastrado
          </p>
        @endforelse
      </ul>

      <a href="{{ route('habits.create') }}" class="p-2 habit-shadow-lg bg-habit-orange habit-btn">
        + Adicionar
      </a>
    </div>
  </main>
</x-layout>
