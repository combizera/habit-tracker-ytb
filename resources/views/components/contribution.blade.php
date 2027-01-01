@props([
  'habit',
  'year' => null
])
@php
    $selectedYear = $year ?? now()->year;
    $weeks = App\Models\Habit::generateYearGrid($selectedYear);

    // Not done is only for a day that could have been done
    $states = [
        'done' => ['Feito', 'bg-[#FF7A05]'],
        'missed' => ['Não feito', 'bg-[#DADFE9]'],
        'before' => ['Ainda não existia', 'habit-day-before'],
        'future' => ['Dia futuro', 'border border-[#B8BFCC] opacity-50'],
    ];
    // By date, because looking through every log on each day of the year is slow
    $doneDays = $habit->habitLogs->pluck('completed_at')->flip();
    $stateOn = fn (Carbon\Carbon $day): string => match (true) {
        $doneDays->has($day->toDateString()) => 'done',
        $day->isFuture() => 'future',
        ! $habit->isOpenOn($day) => 'before',
        default => 'missed',
    };
    $shown = [];
@endphp

<div class="mb-6">
  <h2 class="font-bold text-lg">
    {{ $habit->name }}
  </h2>

  {{-- GRID --}}
  <div class="bg-orange-50 p-2 habit-shadow-lg overflow-x-auto" data-history>
    <div class="flex gap-1 justify-between w-full">

      @foreach($weeks as $week)
        <div class="flex flex-col gap-1">
          @foreach($week as $day)
            @if($day === null)
              {{-- Espaço vazio para alinhar semanas --}}
              <div class="w-3 h-3"></div>
            @else
              {{-- DIA --}}
              @php
                $state = $stateOn($day);
                [$label, $look] = $states[$state];
                $shown[$state] = true;
              @endphp
              <div class="w-3 h-3 rounded-xs cursor-pointer transition hover:ring-2 hover:ring-blue-400 {{ $look }}"
                @if($day->isToday()) data-history-today @endif
                title="{{ $day->format('d/m/Y') }} - {{ $day->locale('pt_BR')->translatedFormat('l') }} - {{ $state === 'missed' && $day->isToday() ? 'Ainda não feito' : $label }}"
              >
              </div>
            @endif
          @endforeach
        </div>
      @endforeach
    </div>
  </div>

  {{-- LEGENDA: only what the grid above has --}}
  <div class="flex flex-wrap items-center gap-x-4 gap-y-1 mt-2 text-sm text-gray-600">
    @foreach(array_intersect_key($states, $shown) as [$label, $look])
      <div class="flex items-center gap-1.5">
        <div class="w-3 h-3 rounded-xs {{ $look }}"></div>
        <span>{{ $label }}</span>
      </div>
    @endforeach
  </div>
</div>
