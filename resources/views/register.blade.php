<x-layout title="Criar conta">
  <main class="py-6 md:py-10 px-4">
    {{-- CARD --}}
    <x-card
      title="Criar conta"
      resume="Comece a organizar seus hábitos"
    >
      {{-- SOCIAL --}}
      <x-social-login />

      <form action="{{ route('auth.register') }}" method="POST" class="flex flex-col gap-4">
        @csrf
        <x-field name="name" label="Nome" :value="is_string(old('name')) ? old('name') : ''" placeholder="Seu nome" autocomplete="name" autocapitalize="words" required />

        <x-field name="email" type="email" label="E-mail" :value="is_string(old('email')) ? old('email') : ''" placeholder="voce@email.com" autocomplete="email" required />

        <x-field name="password" type="password" label="Senha" placeholder="********" autocomplete="new-password" required />

        <x-field name="password_confirmation" type="password" label="Repita sua senha" placeholder="********" autocomplete="new-password" required />

        <button
          type="submit"
          class="p-2 bg-habit-orange habit-shadow-lg habit-btn"
        >
          Criar conta
        </button>
      </form>

      <p class="text-center">
        Já tem uma conta?
        <a href="{{ route('login') }}" class="inline-flex items-center min-h-11 font-bold underline hover:no-underline">
          Entrar
        </a>
      </p>
    </x-card>
  </main>
</x-layout>
