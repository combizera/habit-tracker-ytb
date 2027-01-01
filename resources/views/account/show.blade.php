<x-layout title="Minha conta">
  <main class="max-w-5xl mx-auto py-10 min-h-[calc(100vh-160px)] px-4 w-full">

    {{-- NAVBAR --}}
    <x-navbar />

    <x-title>
      Minha conta
    </x-title>

    {{-- DATA --}}
    <dl class="bg-white habit-shadow-lg p-4 mt-4 flex flex-col gap-3">
      <div>
        <dt class="text-sm">Nome</dt>
        <dd class="font-bold wrap-anywhere">{{ $user->name }}</dd>
      </div>
      <div>
        <dt class="text-sm">E-mail</dt>
        <dd class="font-bold wrap-anywhere">{{ $user->email }}</dd>
      </div>
    </dl>

    {{-- ONBOARDING --}}
    <section class="bg-white habit-shadow-lg p-4 mt-6 flex flex-col gap-3 items-start">
      <h2 class="font-bold text-lg">
        Refazer a introdução
      </h2>
      <p>
        Veja de novo as sugestões e escolha mais hábitos. Os que você já tem continuam como estão.
      </p>
      <a href="{{ route('onboarding.show') }}" class="habit-shadow-lg habit-btn bg-white p-2">
        Ver sugestões
      </a>
    </section>

    {{-- DELETE --}}
    <section class="bg-white habit-shadow-lg p-4 mt-6 flex flex-col gap-3 items-start">
      <h2 class="font-bold text-lg">
        Excluir conta
      </h2>
      <p>
        Apaga sua conta, seus hábitos e todo o histórico. Não dá para desfazer.
      </p>
      <button
        type="button"
        data-dialog-open="delete-account"
        aria-haspopup="dialog"
        class="habit-shadow-lg habit-btn bg-red-500 text-white p-2"
      >
        Excluir minha conta
      </button>
    </section>

    <x-confirm-dialog
      id="delete-account"
      title="Excluir sua conta?"
      :action="route('account.destroy')"
      confirm="Excluir conta"
      :open="$errors->has('email')"
    >
      <p>
        Sua conta, seus hábitos e todo o histórico serão apagados. Não dá para desfazer.
      </p>

      <x-slot:fields>
        <div class="flex flex-col gap-2">
          <label for="confirm-email">
            Para confirmar, digite seu e-mail: <strong class="wrap-anywhere">{{ $user->email }}</strong>
          </label>
          <input
            type="email"
            id="confirm-email"
            name="email"
            autocomplete="off"
            required
            @error('email') aria-invalid="true" aria-describedby="confirm-email-error" @enderror
            @class(['border-red-500' => $errors->has('email')])
          >
          @error('email')
            <p id="confirm-email-error" class="text-red-600 text-sm">
              {{ $message }}
            </p>
          @enderror
        </div>
      </x-slot:fields>
    </x-confirm-dialog>
  </main>
</x-layout>
