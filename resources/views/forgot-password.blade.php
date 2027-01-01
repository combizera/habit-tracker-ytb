<x-layout title="Esqueci minha senha">
  <main class="py-6 md:py-10 px-4">
    <x-card
      title="Esqueci minha senha"
      resume="Enviamos um código para o seu e-mail, e você escolhe uma senha nova."
    >
      <form action="{{ route('code.send') }}" method="POST" class="flex flex-col gap-4">
        @csrf
        <x-field name="email" type="email" label="E-mail" :value="is_string(old('email')) ? old('email') : ''" placeholder="voce@email.com" autocomplete="email" required />

        <button type="submit" class="p-2 bg-habit-orange habit-shadow-lg habit-btn">
          Enviar código
        </button>
      </form>

      <a href="{{ route('login') }}" class="flex items-center justify-center min-h-11 underline hover:no-underline">
        Cancelar
      </a>
    </x-card>
  </main>
</x-layout>
