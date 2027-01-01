<x-layout :title="$hasAccount ? 'Nova senha' : 'Criar conta'">
  <main class="py-6 md:py-10 px-4">
    <x-card
      :title="$hasAccount ? 'Nova senha' : 'Falta pouco'"
      :resume="$hasAccount
        ? 'Você já tem uma conta com este e-mail. Escolha uma senha nova para entrar. Os outros aparelhos vão sair da conta.'
        : 'E-mail confirmado. Agora escolha seu nome e sua senha.'"
    >
      <form action="{{ route('password.store') }}" method="POST" class="flex flex-col gap-4">
        @csrf
        {{-- So the password manager saves the password with the email --}}
        <input type="email" name="username" value="{{ $email }}" autocomplete="username" class="hidden" readonly tabindex="-1" aria-hidden="true">

        @unless($hasAccount)
          <x-field name="name" label="Nome" :value="is_string(old('name')) ? old('name') : ''" placeholder="Seu nome" autocomplete="name" autocapitalize="words" maxlength="255" required />
        @endunless

        <x-field name="password" type="password" label="Senha" placeholder="********" autocomplete="new-password" required />

        <x-field name="password_confirmation" type="password" label="Repita sua senha" placeholder="********" autocomplete="new-password" required />

        <button type="submit" class="p-2 bg-habit-orange habit-shadow-lg habit-btn">
          {{ $hasAccount ? 'Salvar e entrar' : 'Criar conta' }}
        </button>
      </form>

      <a href="{{ route('login') }}" class="flex items-center justify-center min-h-11 underline hover:no-underline">
        Cancelar
      </a>
    </x-card>
  </main>
</x-layout>
