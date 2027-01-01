@props([
  'title',
  'action' => 'Voltar ao início',
  'href' => '/',
])
{{-- Without the header: an error page cannot tell who is signed in --}}
<x-layout :$title bare>
  <main class="grow flex flex-col items-center justify-center gap-4 p-4 text-center">
    <x-icons.flame class="h-16 text-habit-orange" />
    <h1 class="font-bold text-2xl">
      {{ $title }}
    </h1>
    <p class="max-w-sm">
      {{ $slot }}
    </p>
    <a href="{{ $href }}" class="habit-btn habit-shadow-lg h-12 px-6 flex items-center bg-habit-orange mt-2">
      {{ $action }}
    </a>
  </main>
</x-layout>
