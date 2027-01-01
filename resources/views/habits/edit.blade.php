<x-layout title="Editar hábito">
  <main class="py-6 md:py-10 px-4">
    {{-- CARD --}}
    <x-card
      title="Editar hábito"
      resume="Altere o nome do seu hábito abaixo."
    >
      <form action="{{ route('habits.update', $habit->id) }}" method="POST" class="flex flex-col gap-4">
        @csrf
        @method('PUT')

        <x-field name="name" label="Nome do hábito" :value="is_string(old('name')) ? old('name') : $habit->name" placeholder="Ex: Ler 10 páginas" maxlength="255" autocomplete="off" required />

        <button
          type="submit"
          class="bg-habit-orange habit-btn habit-shadow-lg p-2"
        >
          Salvar
        </button>
      </form>
      <a href="{{ route('habits.settings') }}" class="flex items-center justify-center min-h-11 underline hover:no-underline">
        Cancelar
      </a>
    </x-card>
  </main>
</x-layout>
