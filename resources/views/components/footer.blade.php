@php($link = 'font-bold underline hover:text-habit-orange max-md:inline-flex max-md:items-center max-md:min-h-11')
<footer class="bg-white text-xs md:text-sm border-t-2 px-4 md:p-4">
  {{-- On a phone, only the two links, in one line --}}
  <p class="text-center">
    <span class="max-md:hidden">Criado por</span>
    <a class="{{ $link }}" href="https://combizera.com" target="_blank" rel="noopener">Ygor Combi</a><span class="max-md:hidden">. O código fonte está no</span>
    <span aria-hidden="true" class="md:hidden mx-1">·</span>
    <a class="{{ $link }}" href="{{ config('app.repository') }}" target="_blank" rel="noopener noreferrer">GitHub</a><span class="max-md:hidden">.</span>
  </p>
</footer>
