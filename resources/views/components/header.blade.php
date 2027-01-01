<header class="bg-white border-b-2">
  <div class="max-w-7xl mx-auto flex items-center justify-between gap-3 px-4 py-3">

    {{-- LOGO --}}
    <a
      href="{{ auth()->check() ? route('habits.index') : route('index') }}"
      aria-label="Habit Tracker"
      class="flex items-center gap-3 font-bold"
    >
      <span class="habit-shadow-lg size-11 shrink-0 flex items-center justify-center bg-[#FFEDD6]">
        <x-icons.flame class="h-[30px] text-habit-orange" />
      </span>
      {{-- On a phone it only fits where there is no other button --}}
      <span @class(['select-none', 'max-md:hidden' => ! Route::is('habits.*', 'account.*', 'onboarding.*'), 'max-[359px]:hidden'])>
        Habit Tracker
      </span>
    </a>

    {{-- NAV --}}
    <div class="flex gap-2.5 items-center">
      @auth
        {{-- These pages already lead to the habits --}}
        @unless(Route::is('habits.*', 'account.*', 'onboarding.*'))
          <a href="{{ route('habits.index') }}" data-header-habits class="habit-btn habit-shadow-lg h-11 px-3 flex items-center bg-habit-orange">
            <span class="hidden md:inline">Meus hábitos</span><span class="md:hidden">Hábitos</span>
          </a>
        @endunless

        <x-account-menu :user="auth()->user()" />
      @endauth

      @guest
        <a href="{{ route('login') }}" class="habit-btn habit-shadow-lg h-11 px-3 flex items-center">
          Entrar
        </a>

        <a href="{{ route('register') }}" class="habit-btn habit-shadow-lg h-11 px-3 flex items-center bg-habit-orange">
          Criar conta
        </a>
      @endguest
    </div>
  </div>
</header>
