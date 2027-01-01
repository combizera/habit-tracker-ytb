{{-- The menu of a phone. On larger screens the navbar takes its place. --}}
@php
  $tabs = [
    ['Hoje', 'check', route('habits.index'), Route::is('habits.index', 'habits.day')],
    ['Histórico', 'grid', route('habits.history'), Route::is('habits.history')],
    ['Gerenciar', 'pencil', route('habits.settings'), Route::is('habits.settings', 'habits.create', 'habits.edit')],
  ];
@endphp
<nav aria-label="Páginas" class="md:hidden fixed inset-x-0 bottom-0 z-10 h-13 flex bg-white border-t-2">
  @foreach($tabs as [$label, $icon, $url, $active])
    <a
      href="{{ $url }}"
      @if($active) aria-current="page" @endif
      @class([
        'flex-1 flex flex-col items-center justify-center gap-0.5 text-xs [&_svg]:size-5 outline-none focus-visible:underline active:bg-[#FFDAAC]',
        'bg-habit-orange font-bold' => $active,
      ])
    >
      <x-dynamic-component :component="'icons.'.$icon" />
      {{ $label }}
    </a>
  @endforeach
</nav>
