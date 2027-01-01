<x-layout title="Digite o código">
  <main class="py-6 md:py-10 px-4">
    <x-card
      title="Digite o código"
      resume="Enviamos 6 números para:"
    >
      <p class="font-bold wrap-anywhere">
        {{ $email }}
      </p>

      @error('email')
        <p role="alert" class="text-red-600 font-bold">
          {{ $message }}
        </p>
      @enderror

      <form action="{{ route('code.check') }}" method="POST" class="flex flex-col gap-4">
        @csrf
        <x-field name="code" label="Código" inputmode="numeric" autocomplete="one-time-code" placeholder="000000" maxlength="20" required autofocus />

        <button type="submit" class="p-2 bg-habit-orange habit-shadow-lg habit-btn">
          Continuar
        </button>
      </form>

      <p class="text-sm">
        Não chegou? Olhe na caixa de spam ou peça outro.
      </p>

      <div class="flex flex-wrap items-center justify-between gap-x-4">
        <form action="{{ route('code.send') }}" method="POST">
          @csrf
          <input type="hidden" name="email" value="{{ $email }}">
          <button type="submit" class="min-h-11 font-bold underline hover:no-underline cursor-pointer">
            Enviar outro código
          </button>
        </form>

        <a href="{{ route('register') }}" class="inline-flex items-center min-h-11 font-bold underline hover:no-underline">
          Trocar o e-mail
        </a>
      </div>
    </x-card>
  </main>
</x-layout>
