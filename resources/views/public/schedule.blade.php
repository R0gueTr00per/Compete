<x-layouts.public>
    <x-slot name="title">Schedule — {{ $competition->name }}</x-slot>

    <x-slot name="head">
        @if ($competition->status !== 'complete')
            <meta http-equiv="refresh" content="60">
        @endif
        <style>[x-cloak]{display:none!important}</style>
    </x-slot>

    @php
        $compDateStr  = tenant_date($competition->competition_date);
        $compStartStr = $competition->start_time ? tenant_time($competition->start_time) : null;
        $compEndStr   = $competition->end_time   ? tenant_time($competition->end_time)   : null;
        $isMultiDay   = $compDays->isNotEmpty();
        $dayInfoJs    = $compDays->mapWithKeys(fn ($d) => [
            (string) $d->id => [
                'date'  => tenant_date($d->date),
                'start' => $d->start_time ? tenant_time($d->start_time) : null,
                'end'   => $d->end_time   ? tenant_time($d->end_time)   : null,
            ]
        ])->all();
    @endphp

    <div x-data="{ selected: null, day: '{{ $initialDay }}', dayInfo: {{ json_encode($dayInfoJs) }} }" @sched-panel-close.window="selected = null"
         id="sched-root" class="relative flex flex-col" style="height:calc(100vh - 57px); height:calc(100dvh - 57px);">

    {{-- Page header --}}
    <div class="shrink-0 bg-white border-b border-gray-200">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-5">
            <h1 class="text-xl font-bold text-gray-900">{{ $competition->name }}</h1>
            <div class="flex flex-wrap items-center gap-x-4 gap-y-1 mt-1 text-sm text-gray-600">
                @if ($isMultiDay)
                    <span x-text="(day !== 'all' && dayInfo[day]?.date) || {{ json_encode($compDateStr) }}"></span>
                @else
                    <span>{{ $compDateStr }}</span>
                @endif
                @if ($competition->location_name)
                    <span>&middot; {{ $competition->location_name }}</span>
                @endif
                @if ($isMultiDay)
                    <span x-show="(day !== 'all' && dayInfo[day]?.start) || {{ json_encode(!!$compStartStr) }}"
                          x-cloak
                          x-text="'· Starts ' + ((day !== 'all' && dayInfo[day]?.start) || {{ json_encode($compStartStr ?? '') }})"></span>
                    <span x-show="(day !== 'all' && dayInfo[day]?.end) || {{ json_encode(!!$compEndStr) }}"
                          x-cloak
                          x-text="'· Ends ' + ((day !== 'all' && dayInfo[day]?.end) || {{ json_encode($compEndStr ?? '') }})"></span>
                @else
                    @if ($competition->start_time)
                        <span>&middot; Starts {{ tenant_time($competition->start_time) }}</span>
                    @endif
                    @if ($competition->end_time)
                        <span>&middot; Ends {{ tenant_time($competition->end_time) }}</span>
                    @endif
                @endif
                @if ($competition->status !== 'complete')
                    <span class="sm:ml-auto text-xs text-gray-500">Auto-refreshes every 60 s &middot; Updated {{ tenant_time(now()) }}</span>
                @else
                    <span class="sm:ml-auto text-xs text-gray-500">Final results</span>
                @endif
            </div>
        </div>
    </div>

    @if ($divisions->isEmpty())
        <p class="text-center text-gray-400 py-16">No divisions scheduled yet.</p>
    @else
        @php
            $placementLabels = ['1st', '2nd', '3rd'];
            $placementColors = [
                1 => 'bg-yellow-100 text-yellow-800 border border-yellow-300',
                2 => 'bg-gray-100 text-gray-700 border border-gray-300',
                3 => 'bg-orange-100 text-orange-800 border border-orange-300',
            ];
            $allDivisions = $divisions->flatten(1);
            $compDate     = \Carbon\Carbon::parse($competition->competition_date)->format('Y-m-d');

            $buildDayTimeline = function ($dayDivisions, $dayDate, $dayId = null) use ($breaks) {
                $dayBreaks = $breaks
                    ->filter(fn ($b) => (string) $b->competition_day_id === (string) $dayId)
                    ->map(fn ($b) => [
                        'name'      => $b->name,
                        'start_str' => substr($b->start_time, 0, 5),
                        'end_str'   => $b->endTime(),
                        'ts'        => \Carbon\Carbon::parse($dayDate . ' ' . $b->start_time)->timestamp,
                    ])->sortBy('ts')->values();
                $timeline = [];
                $bIdx = 0;
                foreach (collect($dayDivisions)->sortBy('running_order') as $div) {
                    if ($div->planned_start_at) {
                        while ($bIdx < $dayBreaks->count() && $dayBreaks[$bIdx]['ts'] <= $div->planned_start_at->timestamp) {
                            $timeline[] = array_merge(['type' => 'break'], $dayBreaks[$bIdx]);
                            $bIdx++;
                        }
                    }
                    $timeline[] = ['type' => 'div', 'div' => $div];
                }
                while ($bIdx < $dayBreaks->count()) {
                    $timeline[] = array_merge(['type' => 'break'], $dayBreaks[$bIdx]);
                    $bIdx++;
                }
                return $timeline;
            };

            if ($compDays->isNotEmpty()) {
                $perLocPerDay = [];
                foreach ($divisions as $location => $locationDivisions) {
                    foreach ($compDays as $cday) {
                        $dayDate = \Carbon\Carbon::parse($cday->date)->format('Y-m-d');
                        $perLocPerDay[$location][$cday->id] = $buildDayTimeline(
                            collect($locationDivisions)->where('competition_day_id', $cday->id),
                            $dayDate,
                            $cday->id
                        );
                    }
                }
            }

            // Fallback single-day breaks (only used when $compDays is empty)
            $colSortedBreaks = $breaks->map(fn ($b) => [
                'name'      => $b->name,
                'start_str' => substr($b->start_time, 0, 5),
                'end_str'   => $b->endTime(),
                'ts'        => \Carbon\Carbon::parse($compDate . ' ' . $b->start_time)->timestamp,
            ])->sortBy('ts')->values();
        @endphp

            {{-- Day filter --}}
            @if ($compDays->isNotEmpty())
                <div class="shrink-0 w-full max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-3 flex items-center gap-2 flex-wrap border-b border-gray-200">
                    @foreach ($compDays as $cday)
                        <button type="button"
                            x-on:click="day = '{{ $cday->id }}'; $nextTick(() => window.scheduleDayPicked(day))"
                            :style="day === '{{ $cday->id }}'
                                ? 'background:#111827;color:#fff;border-color:#111827;'
                                : 'background:#fff;color:#374151;border-color:#d1d5db;'"
                            class="px-3 py-1 rounded-full text-xs font-medium border transition-colors">
                            {{ tenant_date($cday->date) }}@if($cday->label) &mdash; {{ $cday->label }}@endif
                        </button>
                    @endforeach
                </div>
            @endif

            <div id="sched-scroll" class="flex-1 min-h-0 overflow-auto">

            {{-- ── Mobile: compact all-mats grid ── --}}
            <div class="sm:hidden px-3" :class="selected !== null ? 'pb-56' : 'pb-6'">
                <div class="flex gap-1.5">
                    @foreach ($divisions as $location => $locationDivisions)
                        @php
                            if ($compDays->isEmpty()) {
                                $mobileTimeline = $buildDayTimeline(collect($locationDivisions)->sortBy('running_order'), $compDate);
                            }
                        @endphp
                        <div class="flex-1 min-w-0" data-column>
                            <div data-column-head class="sticky top-0 z-10 bg-gray-50 pt-3 text-center text-xs font-bold text-gray-700 truncate mb-2 pb-1.5 border-b-2 border-gray-300">
                                {{ $location }}
                            </div>
                            <div class="space-y-1">
                                @if ($compDays->isNotEmpty())
                                    @foreach ($compDays as $cday)
                                        <div x-show="day === '{{ $cday->id }}'">
                                            @foreach ($perLocPerDay[$location][$cday->id] as $row)
                                                @if ($row['type'] === 'break')
                                                    <div class="w-full rounded bg-amber-100 border border-amber-500 px-1 py-1.5 text-center mb-1">
                                                        <span class="text-xs font-semibold text-amber-900 leading-none">Break</span>
                                                    </div>
                                                @else
                                                    @php
                                                        $div = $row['div'];
                                                        $cardBg = $div->in_progress ? 'bg-amber-200 border-2 border-amber-600' : match ($div->status) {
                                                            'complete'           => 'bg-green-200 border-green-600',
                                                            'assigned','running' => 'bg-blue-100 border-blue-500',
                                                            'cancelled'          => 'bg-red-100 border-red-500 opacity-60',
                                                            default              => 'bg-white border-gray-300',
                                                        };
                                                    @endphp
                                                    <button
                                                        type="button"
                                                        @if (! in_array($div->status, ['complete', 'cancelled'])) data-pending @endif @if ($div->in_progress) data-running @endif
                                                        @click="selected === {{ $div->id }} ? (selected = null, $dispatch('sched-panel-close')) : (selected = {{ $div->id }}, $dispatch('sched-panel-open', { id: {{ $div->id }} }))"
                                                        :class="selected === {{ $div->id }} ? 'ring-2 ring-offset-1 ring-gray-800' : ''"
                                                        class="w-full rounded border {{ $cardBg }} px-1.5 py-1.5 text-left transition-shadow"
                                                    >
                                                        <div class="flex flex-wrap items-center justify-between gap-1">
                                                            <span class="rounded bg-gray-900 text-white font-mono font-bold leading-none text-xs px-1 py-0.5">{{ $div->code }}</span>
                                                            @if ($div->status === 'complete')
                                                                <svg class="flex-none h-2.5 w-2.5 text-green-600" fill="currentColor" viewBox="0 0 20 20">
                                                                    <path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd"/>
                                                                </svg>
                                                            @elseif ($div->in_progress)
                                                                <span class="flex-none h-2.5 w-2.5 rounded-full bg-amber-700 animate-pulse" role="img" aria-label="In progress"></span>
                                                            @elseif ($div->planned_start_at)
                                                                <span class="rounded-full border border-gray-400 bg-white px-1.5 py-0.5 font-semibold leading-none tabular-nums whitespace-nowrap text-gray-900" style="font-size:10px">{{ tenant_time($div->planned_start_at) }}</span>
                                                            @endif
                                                        </div>
                                                        <div class="text-xs font-bold text-gray-900 leading-tight mt-1 truncate">{{ $div->competitionEvent->name }}</div>
                                                        <div class="text-gray-700 leading-tight truncate" style="font-size:10px">{{ $div->label }}</div>
                                                    </button>
                                                @endif
                                            @endforeach
                                        </div>
                                    @endforeach
                                @else
                                    @foreach ($mobileTimeline as $row)
                                        @if ($row['type'] === 'break')
                                            <div class="w-full rounded bg-amber-100 border border-amber-500 px-1 py-1.5 text-center">
                                                <span class="text-xs font-semibold text-amber-900 leading-none">Break</span>
                                            </div>
                                        @else
                                            @php
                                                $div = $row['div'];
                                                $cardBg = $div->in_progress ? 'bg-amber-200 border-2 border-amber-600' : match ($div->status) {
                                                    'complete'           => 'bg-green-200 border-green-600',
                                                    'assigned','running' => 'bg-blue-100 border-blue-500',
                                                    'cancelled'          => 'bg-red-100 border-red-500 opacity-60',
                                                    default              => 'bg-white border-gray-300',
                                                };
                                            @endphp
                                            <button
                                                type="button"
                                                @if (! in_array($div->status, ['complete', 'cancelled'])) data-pending @endif @if ($div->in_progress) data-running @endif
                                                @click="selected === {{ $div->id }} ? (selected = null, $dispatch('sched-panel-close')) : (selected = {{ $div->id }}, $dispatch('sched-panel-open', { id: {{ $div->id }} }))"
                                                :class="selected === {{ $div->id }} ? 'ring-2 ring-offset-1 ring-gray-800' : ''"
                                                class="w-full rounded border {{ $cardBg }} px-1.5 py-1.5 text-left transition-shadow"
                                            >
                                                <div class="flex flex-wrap items-center justify-between gap-1">
                                                    <span class="rounded bg-gray-900 text-white font-mono font-bold leading-none text-xs px-1 py-0.5">{{ $div->code }}</span>
                                                    @if ($div->status === 'complete')
                                                        <svg class="flex-none h-2.5 w-2.5 text-green-600" fill="currentColor" viewBox="0 0 20 20">
                                                            <path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd"/>
                                                        </svg>
                                                    @elseif ($div->in_progress)
                                                        <span class="flex-none h-2.5 w-2.5 rounded-full bg-amber-700 animate-pulse" role="img" aria-label="In progress"></span>
                                                    @elseif ($div->planned_start_at)
                                                        <span class="rounded-full border border-gray-400 bg-white px-1.5 py-0.5 font-semibold leading-none tabular-nums whitespace-nowrap text-gray-900" style="font-size:10px">{{ tenant_time($div->planned_start_at) }}</span>
                                                    @endif
                                                </div>
                                                <div class="text-xs font-bold text-gray-900 leading-tight mt-1 truncate">{{ $div->competitionEvent->name }}</div>
                                                <div class="text-gray-700 leading-tight truncate" style="font-size:10px">{{ $div->label }}</div>
                                            </button>
                                        @endif
                                    @endforeach
                                @endif
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>

            {{-- ── Mobile: slide-up detail panel ── --}}
            <template x-teleport="body">
            <div
                x-data="{ selected: null }"
                @sched-panel-open.window="selected = $event.detail.id"
                @sched-panel-close.window="selected = null"
                x-show="selected !== null"
                style="display:none;"
                class="sm:hidden fixed bottom-0 inset-x-0 z-[200] bg-white border-t border-gray-200 shadow-xl rounded-t-xl"
            >
                <div class="flex items-center justify-between px-4 pt-3 pb-2 border-b border-gray-100">
                    <span class="text-sm font-semibold text-gray-700">Division Details</span>
                    <button type="button" @click="selected = null; $dispatch('sched-panel-close')" class="p-1 text-gray-400 hover:text-gray-600">
                        <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                        </svg>
                    </button>
                </div>

                <div class="px-4 py-4 overflow-y-auto max-h-48">
                    @foreach ($allDivisions as $div)
                        <div x-show="selected === {{ $div->id }}" style="display:none;">
                            <div class="flex items-start gap-3">
                                <div class="font-mono text-xl font-bold text-gray-900 leading-none pt-0.5">{{ $div->code }}</div>
                                <div class="flex-1 min-w-0">
                                    <div class="text-xs text-gray-500">{{ $div->competitionEvent->name }}</div>
                                    <div class="text-sm font-medium text-gray-800">{{ $div->label }}</div>
                                    @if ($div->planned_start_at)
                                        @php
                                            $driftMin = $div->actual_start_at
                                                ? (int) round($div->planned_start_at->diffInMinutes($div->actual_start_at, false))
                                                : null;
                                        @endphp
                                        <div class="flex items-center gap-1.5 mt-1">
                                            <span class="text-xs text-gray-600 tabular-nums">{{ tenant_time($div->planned_start_at) }}</span>
                                            @if ($driftMin !== null && abs($driftMin) < 1440)
                                                @php
                                                    if ($driftMin < 0)      $driftCls = 'bg-blue-200 text-blue-900';
                                                    elseif ($driftMin === 0) $driftCls = 'bg-green-200 text-green-900';
                                                    elseif ($driftMin <= 5)  $driftCls = 'bg-green-200 text-green-900';
                                                    elseif ($driftMin <= 15) $driftCls = 'bg-amber-200 text-amber-900';
                                                    else                    $driftCls = 'bg-red-200 text-red-900';
                                                    $driftLabel = $driftMin < 0 ? abs($driftMin) . 'm early' : ($driftMin === 0 ? 'On time' : '+' . $driftMin . 'm');
                                                @endphp
                                                <span class="inline-block rounded px-1 py-0.5 text-xs font-medium {{ $driftCls }}">{{ $driftLabel }}</span>
                                            @endif
                                        </div>
                                    @endif
                                </div>
                            </div>

                            @if ($div->status === 'complete' && $div->results->isNotEmpty())
                                <div class="mt-3 space-y-1.5 border-t border-gray-100 pt-3">
                                    @foreach ($div->results->whereNotNull('placement')->where('disqualified', false)->sortBy('placement')->take(3) as $result)
                                        @php $competitor = $result->enrolmentEvent?->competitor; @endphp
                                        <div class="flex items-center gap-2 text-sm">
                                            <span class="flex-none inline-block px-2 py-0.5 rounded text-xs font-bold {{ $placementColors[$result->placement] ?? 'bg-gray-100 text-gray-600' }}">
                                                {{ $placementLabels[$result->placement - 1] ?? $result->placement . 'th' }}
                                            </span>
                                            <span class="text-gray-700 {{ $result->placement === 1 ? 'font-bold' : '' }}">
                                                @if ($result->disqualified)
                                                    <span class="text-red-600">DQ</span>
                                                @elseif ($competitor)
                                                    {{ $competitor->first_name }} {{ $competitor->surname }}
                                                @else
                                                    &mdash;
                                                @endif
                                            </span>
                                        </div>
                                    @endforeach
                                </div>
                            @endif
                        </div>
                    @endforeach
                </div>
            </div>
            </template>

            {{-- ── Desktop: full-detail horizontal scroll ── --}}
            <div class="hidden sm:block max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 pb-6">
                <div class="flex gap-4">
                    @foreach ($divisions as $location => $locationDivisions)
                        @php
                            if ($compDays->isEmpty()) {
                                $desktopTimeline = $buildDayTimeline(collect($locationDivisions)->sortBy('running_order'), $compDate);
                            }
                        @endphp
                        <div class="flex-none w-64" data-column>
                            <h2 data-column-head class="sticky top-0 z-10 bg-gray-50 pt-4 text-xs font-bold uppercase tracking-widest text-gray-700 mb-3 pb-2 border-b-2 border-gray-300">
                                {{ $location }}
                            </h2>
                            <div class="space-y-2">
                                @if ($compDays->isNotEmpty())
                                    @foreach ($compDays as $cday)
                                        <div x-show="day === '{{ $cday->id }}'">
                                            @foreach ($perLocPerDay[$location][$cday->id] as $row)
                                                @if ($row['type'] === 'break')
                                                    <div class="px-3 py-2 my-1 rounded bg-amber-100 border border-amber-500">
                                                        <div class="flex items-center gap-2">
                                                            <svg class="h-3.5 w-3.5 shrink-0 text-amber-600" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor">
                                                                <path d="M5.75 3a.75.75 0 0 0-.75.75v12.5c0 .414.336.75.75.75h1.5a.75.75 0 0 0 .75-.75V3.75A.75.75 0 0 0 7.25 3h-1.5ZM12.75 3a.75.75 0 0 0-.75.75v12.5c0 .414.336.75.75.75h1.5a.75.75 0 0 0 .75-.75V3.75a.75.75 0 0 0-.75-.75h-1.5Z"/>
                                                            </svg>
                                                            <span class="text-xs font-semibold text-amber-900 truncate">{{ $row['name'] }}</span>
                                                        </div>
                                                        <div class="text-xs text-amber-800 mt-0.5 pl-5">{{ $row['start_str'] }}–{{ $row['end_str'] }}</div>
                                                    </div>
                                                @else
                                                    @php
                                                        $div = $row['div'];
                                                        $cardClass = $div->in_progress ? 'bg-amber-200 border-2 border-amber-600' : match ($div->status) {
                                                            'complete'           => 'bg-green-200 border-green-600',
                                                            'assigned','running' => 'bg-blue-100 border-blue-500',
                                                            'cancelled'          => 'bg-red-100 border-red-500 opacity-60',
                                                            default              => 'bg-white border-gray-300',
                                                        };
                                                        $badgeClass = $div->in_progress ? 'bg-amber-800 text-white' : match ($div->status) {
                                                            'complete'  => 'bg-green-700 text-white',
                                                            'cancelled' => 'bg-red-700 text-white',
                                                            default     => null,
                                                        };
                                                    @endphp
                                                    <div @if (! in_array($div->status, ['complete', 'cancelled'])) data-pending @endif @if ($div->in_progress) data-running @endif class="rounded-lg border {{ $cardClass }} px-3 py-2.5">
                                                        <div class="flex items-center justify-between gap-2">
                                                            <span class="rounded bg-gray-900 text-white font-mono font-bold leading-none text-sm px-1.5 py-1">{{ $div->code }}</span>
                                                            @if ($div->planned_start_at)
                                                                @php
                                                                    $driftMin = $div->actual_start_at
                                                                        ? (int) round($div->planned_start_at->diffInMinutes($div->actual_start_at, false))
                                                                        : null;
                                                                @endphp
                                                                <span class="flex items-center gap-1 shrink-0">
                                                                    <span class="rounded-full border border-gray-400 bg-white px-2 py-0.5 text-xs font-semibold tabular-nums whitespace-nowrap text-gray-900">{{ tenant_time($div->planned_start_at) }}</span>
                                                                    @if ($driftMin !== null && abs($driftMin) < 1440)
                                                                        @php
                                                                            if ($driftMin < 0)      $driftCls = 'bg-blue-200 text-blue-900';
                                                                            elseif ($driftMin === 0) $driftCls = 'bg-green-200 text-green-900';
                                                                            elseif ($driftMin <= 5)  $driftCls = 'bg-green-200 text-green-900';
                                                                            elseif ($driftMin <= 15) $driftCls = 'bg-amber-200 text-amber-900';
                                                                            else                    $driftCls = 'bg-red-200 text-red-900';
                                                                            $driftLabel = $driftMin < 0 ? abs($driftMin) . 'm early' : ($driftMin === 0 ? 'On time' : '+' . $driftMin . 'm');
                                                                        @endphp
                                                                        <span class="inline-block rounded px-1 py-0.5 text-xs font-medium {{ $driftCls }}">{{ $driftLabel }}</span>
                                                                    @endif
                                                                </span>
                                                            @endif
                                                        </div>
                                                        <div class="text-sm font-bold text-gray-900 leading-snug mt-1.5">{{ $div->competitionEvent->name }}</div>
                                                        <div class="text-xs text-gray-700 mt-0.5">{{ $div->label }}</div>
                                                        @if ($badgeClass)
                                                            <span class="inline-block mt-1.5 px-2 py-0.5 rounded-full text-xs font-semibold {{ $badgeClass }}">
                                                                {{ $div->in_progress ? 'In progress' : ucfirst($div->status) }}
                                                            </span>
                                                        @endif
                                                        @if ($div->status === 'complete' && $div->results->isNotEmpty())
                                                            <div class="mt-2 space-y-1 border-t border-green-500 pt-2">
                                                                @foreach ($div->results->whereNotNull('placement')->where('disqualified', false)->sortBy('placement')->take(3) as $result)
                                                                    @php $competitor = $result->enrolmentEvent?->competitor; @endphp
                                                                    <div class="flex items-center gap-1.5 text-xs">
                                                                        <span class="flex-none inline-block px-1.5 py-0.5 rounded text-xs font-bold {{ $placementColors[$result->placement] ?? 'bg-gray-100 text-gray-600' }}">
                                                                            {{ $placementLabels[$result->placement - 1] ?? $result->placement . 'th' }}
                                                                        </span>
                                                                        <span class="truncate text-gray-700 {{ $result->placement === 1 ? 'font-bold' : '' }}">
                                                                            @if ($result->disqualified)
                                                                                <span class="text-red-600">DQ</span>
                                                                            @elseif ($competitor)
                                                                                {{ $competitor->first_name }} {{ $competitor->surname }}
                                                                            @else
                                                                                &mdash;
                                                                            @endif
                                                                        </span>
                                                                    </div>
                                                                @endforeach
                                                            </div>
                                                        @endif
                                                    </div>
                                                @endif
                                            @endforeach
                                        </div>
                                    @endforeach
                                @else
                                    @foreach ($desktopTimeline as $row)
                                        @if ($row['type'] === 'break')
                                            <div class="px-3 py-2 my-1 rounded bg-amber-100 border border-amber-500">
                                                <div class="flex items-center gap-2">
                                                    <svg class="h-3.5 w-3.5 shrink-0 text-amber-600" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor">
                                                        <path d="M5.75 3a.75.75 0 0 0-.75.75v12.5c0 .414.336.75.75.75h1.5a.75.75 0 0 0 .75-.75V3.75A.75.75 0 0 0 7.25 3h-1.5ZM12.75 3a.75.75 0 0 0-.75.75v12.5c0 .414.336.75.75.75h1.5a.75.75 0 0 0 .75-.75V3.75a.75.75 0 0 0-.75-.75h-1.5Z"/>
                                                    </svg>
                                                    <span class="text-xs font-semibold text-amber-900 truncate">{{ $row['name'] }}</span>
                                                </div>
                                                <div class="text-xs text-amber-800 mt-0.5 pl-5">{{ $row['start_str'] }}–{{ $row['end_str'] }}</div>
                                            </div>
                                        @else
                                            @php
                                                $div = $row['div'];
                                                $cardClass = $div->in_progress ? 'bg-amber-200 border-2 border-amber-600' : match ($div->status) {
                                                    'complete'           => 'bg-green-200 border-green-600',
                                                    'assigned','running' => 'bg-blue-100 border-blue-500',
                                                    'cancelled'          => 'bg-red-100 border-red-500 opacity-60',
                                                    default              => 'bg-white border-gray-300',
                                                };
                                                $badgeClass = $div->in_progress ? 'bg-amber-800 text-white' : match ($div->status) {
                                                    'complete'  => 'bg-green-700 text-white',
                                                    'cancelled' => 'bg-red-700 text-white',
                                                    default     => null,
                                                };
                                            @endphp
                                            <div @if (! in_array($div->status, ['complete', 'cancelled'])) data-pending @endif @if ($div->in_progress) data-running @endif class="rounded-lg border {{ $cardClass }} px-3 py-2.5">
                                                <div class="flex items-center justify-between gap-2">
                                                    <span class="rounded bg-gray-900 text-white font-mono font-bold leading-none text-sm px-1.5 py-1">{{ $div->code }}</span>
                                                    @if ($div->planned_start_at)
                                                        @php
                                                            $driftMin = $div->actual_start_at
                                                                ? (int) round($div->planned_start_at->diffInMinutes($div->actual_start_at, false))
                                                                : null;
                                                        @endphp
                                                        <span class="flex items-center gap-1 shrink-0">
                                                            <span class="rounded-full border border-gray-400 bg-white px-2 py-0.5 text-xs font-semibold tabular-nums whitespace-nowrap text-gray-900">{{ tenant_time($div->planned_start_at) }}</span>
                                                            @if ($driftMin !== null && abs($driftMin) < 1440)
                                                                @php
                                                                    if ($driftMin < 0)      $driftCls = 'bg-blue-200 text-blue-900';
                                                                    elseif ($driftMin === 0) $driftCls = 'bg-green-200 text-green-900';
                                                                    elseif ($driftMin <= 5)  $driftCls = 'bg-green-200 text-green-900';
                                                                    elseif ($driftMin <= 15) $driftCls = 'bg-amber-200 text-amber-900';
                                                                    else                    $driftCls = 'bg-red-200 text-red-900';
                                                                    $driftLabel = $driftMin < 0 ? abs($driftMin) . 'm early' : ($driftMin === 0 ? 'On time' : '+' . $driftMin . 'm');
                                                                @endphp
                                                                <span class="inline-block rounded px-1 py-0.5 text-xs font-medium {{ $driftCls }}">{{ $driftLabel }}</span>
                                                            @endif
                                                        </span>
                                                    @endif
                                                </div>
                                                <div class="text-sm font-bold text-gray-900 leading-snug mt-1.5">{{ $div->competitionEvent->name }}</div>
                                                <div class="text-xs text-gray-700 mt-0.5">{{ $div->label }}</div>
                                                @if ($badgeClass)
                                                    <span class="inline-block mt-1.5 px-2 py-0.5 rounded-full text-xs font-semibold {{ $badgeClass }}">
                                                        {{ $div->in_progress ? 'In progress' : ucfirst($div->status) }}
                                                    </span>
                                                @endif
                                                @if ($div->status === 'complete' && $div->results->isNotEmpty())
                                                    <div class="mt-2 space-y-1 border-t border-green-500 pt-2">
                                                        @foreach ($div->results->whereNotNull('placement')->where('disqualified', false)->sortBy('placement')->take(3) as $result)
                                                            @php $competitor = $result->enrolmentEvent?->competitor; @endphp
                                                            <div class="flex items-center gap-1.5 text-xs">
                                                                <span class="flex-none inline-block px-1.5 py-0.5 rounded text-xs font-bold {{ $placementColors[$result->placement] ?? 'bg-gray-100 text-gray-600' }}">
                                                                    {{ $placementLabels[$result->placement - 1] ?? $result->placement . 'th' }}
                                                                </span>
                                                                <span class="truncate text-gray-700 {{ $result->placement === 1 ? 'font-bold' : '' }}">
                                                                    @if ($result->disqualified)
                                                                        <span class="text-red-600">DQ</span>
                                                                    @elseif ($competitor)
                                                                        {{ $competitor->first_name }} {{ $competitor->surname }}
                                                                    @else
                                                                        &mdash;
                                                                    @endif
                                                                </span>
                                                            </div>
                                                        @endforeach
                                                    </div>
                                                @endif
                                            </div>
                                        @endif
                                    @endforeach
                                @endif
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>

            </div>{{-- /sched-scroll --}}

            @if ($competition->status !== 'complete')
                <button type="button" id="sched-jump" hidden
                    class="absolute bottom-4 right-4 z-20 rounded-full bg-gray-900 px-4 py-2.5 text-sm font-semibold text-white shadow-lg">
                    Jump to current
                </button>
            @endif

    @endif

    </div>

    <script>
        // The view follows the current event until the viewer scrolls away. After that, the
        // 60 s refresh keeps their place and day, and "Jump to current" resumes following.
        (function () {
            const key        = 'schedule:{{ $competition->id }}';
            const defaultDay = @js($initialDay);
            const maxAge     = 5 * 60 * 1000;   // older saved positions are ignored
            let following    = true;
            let autoUntil    = 0;               // scroll events before this time are our own

            const box  = () => document.getElementById('sched-scroll');
            const data = () => Alpine.$data(document.getElementById('sched-root'));

            // Current = an event in progress. If none, the first unfinished one in each column.
            // With several candidates, use whichever is highest.
            function currentEvent() {
                const visible = el => el.offsetParent !== null;
                let found = [...box().querySelectorAll('[data-running]')].filter(visible);
                if (! found.length) {
                    found = [...box().querySelectorAll('[data-column]')]
                        .map(col => [...col.querySelectorAll('[data-pending]')].find(visible))
                        .filter(Boolean);
                }
                if (! found.length) return null;
                return found.reduce((a, b) => b.getBoundingClientRect().top < a.getBoundingClientRect().top ? b : a);
            }

            // Centre it, leaving earlier results above and upcoming events below.
            function centreCurrent() {
                const target = currentEvent();
                if (! target) return false;
                const el     = box();
                const head   = target.closest('[data-column]').querySelector('[data-column-head]');
                const rect   = target.getBoundingClientRect();
                const middle = el.getBoundingClientRect().top + (head.offsetHeight + el.clientHeight) / 2;
                autoUntil = Date.now() + 1500;
                el.scrollTo({ top: Math.max(el.scrollTop + rect.top + rect.height / 2 - middle, 0), behavior: 'smooth' });
                return true;
            }

            function updateButton() {
                const button = document.getElementById('sched-jump');
                if (button) button.hidden = following;
            }

            function save() {
                try {
                    sessionStorage.setItem(key, JSON.stringify({
                        following, day: data().day, top: box().scrollTop, left: box().scrollLeft, at: Date.now(),
                    }));
                } catch (e) {}
            }

            function load() {
                try {
                    const saved = JSON.parse(sessionStorage.getItem(key));
                    return saved && Date.now() - saved.at < maxAge ? saved : null;
                } catch (e) { return null; }
            }

            window.scheduleDayPicked = function (day) {
                following = day === defaultDay;
                if (! centreCurrent()) box().scrollTop = 0;
                updateButton();
                save();
            };

            document.addEventListener('alpine:initialized', () => {
                const el = box();
                if (! el) return;
                const saved = load();
                following = saved ? saved.following : true;
                if (saved && ! following) data().day = saved.day;

                Alpine.nextTick(() => requestAnimationFrame(() => {
                    if (saved) {
                        autoUntil = Date.now() + 300;
                        el.scrollLeft = saved.left;
                        el.scrollTop  = saved.top;
                    }
                    if (following) centreCurrent();
                    updateButton();

                    let lastTop = el.scrollTop;
                    // Any touch, click or wheel means the next scroll is the viewer's.
                    ['wheel', 'touchstart', 'pointerdown'].forEach(type =>
                        el.addEventListener(type, () => { autoUntil = 0; lastTop = el.scrollTop; }, { passive: true }));
                    window.addEventListener('keydown', () => { autoUntil = 0; }, { passive: true });

                    el.addEventListener('scroll', () => {
                        // Sideways scrolling between mats doesn't stop following.
                        if (Date.now() > autoUntil && Math.abs(el.scrollTop - lastTop) > 4 && following) {
                            following = false;
                            updateButton();
                        }
                        lastTop = el.scrollTop;
                        save();
                    }, { passive: true });

                    document.getElementById('sched-jump')?.addEventListener('click', () => {
                        following = true;
                        data().day = defaultDay;
                        Alpine.nextTick(() => { centreCurrent(); updateButton(); save(); });
                    });
                    window.addEventListener('pagehide', save);
                }));
            });
        })();
    </script>

</x-layouts.public>
