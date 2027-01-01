<x-layout :title="$firstTime ? 'Boas-vindas' : 'Escolher hábitos'">
  <main class="max-w-2xl mx-auto py-10 px-4 min-h-[80vh] w-full">
    <h1 class="font-bold text-2xl md:text-3xl wrap-anywhere">
      {{ $firstTime ? "Oi, {$firstName}!" : 'Escolher hábitos' }}
    </h1>
    <p class="mt-2 md:text-lg">
      @if($firstTime)
        O que você quer fazer todo dia? Comece com poucos, dá para mudar depois.
      @else
        O que você escolher entra na sua lista. Os hábitos que você já tem continuam como estão.
      @endif
    </p>

    @if($habits->isNotEmpty())
      <section class="mt-6">
        <h2 class="font-bold mb-3">Você já tem ({{ $habits->count() }})</h2>
        <ul class="flex flex-wrap gap-2">
          @foreach($habits as $name)
            <li class="border-2 border-black bg-white px-2 py-1 text-sm min-w-0 wrap-anywhere">{{ $name }}</li>
          @endforeach
        </ul>
      </section>
    @endif

    <form id="onboarding" action="{{ route('onboarding.store') }}" method="POST" class="mt-6 flex flex-col gap-6">
      @csrf

      @if($errors->has('habits') || $errors->has('habits.*'))
        <p role="alert" class="bg-white habit-shadow p-3 font-bold text-red-600">
          {{ $errors->first('habits') ?: $errors->first('habits.*') }}
        </p>
      @endif

      @if($suggestions)
        <fieldset>
          <legend class="font-bold mb-3">Sugestões</legend>

          <div class="grid gap-3 md:grid-cols-2">
            @foreach($suggestions as $name)
              <label class="habit-card habit-shadow-lg p-3 bg-[#FFDAAC] flex gap-3 items-center cursor-pointer select-none">
                <input
                  type="checkbox"
                  name="habits[]"
                  value="{{ $name }}"
                  class="shrink-0 cursor-pointer"
                  @checked(in_array($name, (array) old('habits', []), true))
                >
                <span class="font-bold text-lg min-w-0">{{ $name }}</span>
              </label>
            @endforeach
          </div>
        </fieldset>
      @endif

      <div class="flex flex-col gap-2">
        <label for="name" class="font-bold">
          {{ $suggestions ? 'Ou crie o seu' : 'Crie o seu' }}
        </label>
        <input
          type="text"
          id="name"
          name="name"
          value="{{ is_string(old('name')) ? old('name') : '' }}"
          maxlength="255"
          autocomplete="off"
          placeholder="Ex: Caminhar 20 minutos"
          @error('name') aria-invalid="true" aria-describedby="name-error" @enderror
          @class(['border-red-500' => $errors->has('name')])
        >
        @error('name')
          <p id="name-error" class="text-red-600 text-sm">{{ $message }}</p>
        @enderror
      </div>
    </form>

    <div class="mt-6 flex flex-wrap items-center gap-x-6 gap-y-3">
      <button type="submit" form="onboarding" class="habit-btn habit-shadow-lg h-12 px-6 bg-habit-orange max-sm:w-full">
        {{ $firstTime ? 'Começar' : 'Adicionar' }}
      </button>

      @if($firstTime)
        <form action="{{ route('onboarding.skip') }}" method="POST" class="max-sm:w-full">
          @csrf
          <button type="submit" class="h-11 px-2 underline cursor-pointer hover:no-underline max-sm:w-full">
            Pular por enquanto
          </button>
        </form>
      @else
        <a href="{{ route('habits.index') }}" class="h-11 px-2 flex items-center justify-center underline hover:no-underline max-sm:w-full">
          Voltar sem adicionar
        </a>
      @endif
    </div>
  </main>
</x-layout>
