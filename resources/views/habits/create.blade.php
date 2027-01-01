<x-layout title="Adicionar hábito">
  <main class="py-6 md:py-10 px-4">
    {{-- CARD --}}
    <x-card
      title="Adicionar hábito"
      resume="O que você quer fazer todo dia?"
    >
      <form action="{{ route('habits.store') }}" method="POST" class="flex flex-col gap-4">
        @csrf

        <x-field name="name" label="Nome do hábito" :value="is_string(old('name')) ? old('name') : ''" placeholder="Ex: Ler 10 páginas" maxlength="255" autocomplete="off" required />

        <button
          type="submit"
          class="bg-habit-orange habit-btn habit-shadow-lg p-2"
        >
          Adicionar
        </button>
      </form>
      <a href="{{ route('habits.index') }}" class="flex items-center justify-center min-h-11 underline hover:no-underline">
        Cancelar
      </a>
    </x-card>
  </main>
</x-layout>
