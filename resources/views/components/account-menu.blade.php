@props(['user'])

@php
  $item = 'flex items-center gap-3 w-full min-h-12 px-4 font-bold text-left cursor-pointer hover:bg-[#FFDAAC] outline-none focus-visible:bg-[#FFDAAC]';
@endphp

<details data-menu class="group relative">
  <summary
    aria-label="Menu da conta"
    class="habit-btn habit-shadow-lg h-11 pl-1.5 pr-2.5 flex items-center gap-2 bg-white list-none select-none outline-none focus-visible:ring-2 focus-visible:ring-habit-orange focus-visible:ring-offset-4 [&::-webkit-details-marker]:hidden"
  >
    <span aria-hidden="true" class="size-7 flex items-center justify-center bg-habit-orange">
      {{ Str::upper(Str::substr(trim($user->name) ?: $user->email, 0, 1)) }}
    </span>
    <x-icons.chevron-down class="group-open:rotate-180" />
  </summary>

  <div class="absolute right-0 top-full mt-2.5 z-20 w-64 bg-white border-[3px] border-black shadow-[3px_3px_0_#000]">
    <div class="px-4 py-3 border-b-[3px] border-black">
      <p class="font-bold truncate">{{ $user->name }}</p>
      <p class="text-sm truncate">{{ $user->email }}</p>
    </div>

    <a href="{{ route('account.show') }}" @if(Route::is('account.show')) aria-current="page" @endif class="{{ $item }}">
      <x-icons.user />
      Minha conta
    </a>

    <a href="{{ config('app.repository') }}" target="_blank" rel="noopener noreferrer" class="{{ $item }}">
      <x-icons.github-outline />
      Código no GitHub
    </a>

    <form action="{{ route('auth.logout') }}" method="POST" class="border-t-[3px] border-black">
      @csrf

      <button type="submit" class="{{ $item }}">
        <x-icons.logout />
        Sair
      </button>
    </form>
  </div>
</details>
