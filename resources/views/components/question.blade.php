@props([
  'question' => null,
])
<details class="habit-shadow-lg md:min-w-xl w-full">
  <summary class="flex items-center justify-between gap-3 font-bold text-lg bg-habit-orange px-3 py-2 min-h-12 cursor-pointer list-none [&::-webkit-details-marker]:hidden">
    {{ $question }}
    <span aria-hidden="true" class="text-2xl leading-none transition">+</span>
  </summary>
  <div class="bg-white border-t-4 p-2 px-4">
    <p>
      {{ $slot }}
    </p>
  </div>
</details>
