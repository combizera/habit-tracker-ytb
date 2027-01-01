<x-layout title="Hoje">
  <main
    class="max-w-5xl mx-auto py-6 md:py-10 px-4 w-full grow"
    @if($day->isToday()) data-today="{{ $day->toDateString() }}" data-timezone="{{ config('app.timezone') }}" @endif
  >
    {{-- NAVBAR --}}
    <x-navbar />

    {{-- CONTENT --}}
    <div class="flex flex-col gap-4 items-start">
      {{-- DAY: the arrows never move, so they can be clicked many times in a row --}}
      <div class="flex gap-3 items-center md:mt-8 w-full">
        <x-day-arrow
          label="Dia anterior"
          :href="$hasPreviousDay ? route('habits.day', $day->copy()->subDay()->toDateString()) : null"
        >
          <x-icons.chevron-left />
        </x-day-arrow>

        <x-day-arrow
          label="Próximo dia"
          :href="$day->isToday() ? null : ($day->isYesterday() ? route('habits.index') : route('habits.day', $day->copy()->addDay()->toDateString()))"
        >
          <x-icons.chevron-left class="rotate-180" />
        </x-day-arrow>

        <h1 class="min-w-0">
          <span class="block text-sm">
            {{ $day->isToday() ? 'Hoje, ' : ($day->isYesterday() ? 'Ontem, ' : '') }}{{ $day->copy()->locale('pt_BR')->translatedFormat('l') }}
          </span>
          <span class="block font-bold md:text-xl">
            {{ $day->copy()->locale('pt_BR')->translatedFormat($day->isCurrentYear() ? 'd \d\e F' : 'd \d\e F \d\e Y') }}
          </span>
        </h1>

        {{-- On a phone, "Hoje" in the menu is right above --}}
        @unless($day->isToday())
          <a href="{{ route('habits.index') }}" class="hidden md:block ml-auto p-2 habit-shadow-lg habit-btn bg-white">
            Voltar para hoje
          </a>
        @endunless
      </div>

      <ul class="flex flex-col gap-3 w-full">
        @forelse($habits as $item)
          <li>
            <form action="{{ route('habits.log', $item) }}" method="POST" data-habit-check>
              @csrf
              @method('PUT')
              <input type="hidden" name="date" value="{{ $day->toDateString() }}">

              <label class="habit-card habit-shadow-lg p-3 bg-[#FFDAAC] flex gap-3 items-center cursor-pointer select-none">
                <input
                  type="checkbox"
                  class="shrink-0 cursor-pointer"
                  autocomplete="off"
                  @checked($item->wasCompletedOn($day))
                />
                <span class="font-bold text-lg min-w-0 wrap-anywhere">
                  <span class="habit-card-name">{{ $item->name }}</span>
                </span>
              </label>
            </form>
          </li>
        @empty
          <p>
            {{ $day->isToday() ? 'Ainda não tem nenhum hábito cadastrado' : 'Você ainda não tinha hábitos neste dia' }}
          </p>
          @if($day->isToday())
            <a href="{{ route('onboarding.show') }}" class="underline font-bold hover:no-underline self-start">
              Ver sugestões de hábitos
            </a>
          @endif
        @endforelse
      </ul>

      <a href="{{ route('habits.create') }}" class="p-2 habit-shadow-lg bg-habit-orange habit-btn">
        + Adicionar
      </a>
    </div>
  </main>
</x-layout>
