<x-layout title="Entrar">
  <main class="py-6 md:py-10 px-4">
    {{-- CARD --}}
    <x-card
      title="Entrar"
      resume="Entre na sua conta para gerenciar seus hábitos"
    >
      {{-- SOCIAL --}}
      <x-social-login />

      {{-- EMAIL LOGIN --}}
      <form action="{{ route('login') }}" method="POST" class="flex flex-col gap-4">
        @csrf

        <x-field name="email" type="email" label="E-mail" :value="is_string(old('email')) ? old('email') : ''" placeholder="voce@email.com" autocomplete="username" required />

        <x-field name="password" type="password" label="Senha" placeholder="********" autocomplete="current-password" required />

        {{-- REMEMBER ME --}}
        <label class="flex items-center gap-2 min-h-11 cursor-pointer select-none">
          <input
            type="checkbox"
            name="remember"
            @checked(old('remember'))
            class="w-5 h-5 cursor-pointer"
          >
          Lembrar de mim
        </label>

        <button
          type="submit"
          class="p-2 bg-habit-orange habit-shadow-lg habit-btn"
        >
          Entrar
        </button>

        <a href="{{ route('password.forgot') }}" class="flex items-center justify-center min-h-11 underline hover:no-underline">
          Esqueci minha senha
        </a>
      </form>

      <p class="text-center">
        Ainda não tem uma conta?
        <a href="{{ route('register') }}" class="inline-flex items-center min-h-11 font-bold underline hover:no-underline">
          Criar conta
        </a>
      </p>
    </x-card>
  </main>
</x-layout>
