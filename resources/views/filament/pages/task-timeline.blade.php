<x-filament-panels::page>
    @php
        $data = $this->getTimelineData();
        $rangeStart = $this->getRangeStart();
        $rangeEnd = $this->getRangeEnd();
        $totalDays = $this->getTotalDays();
    @endphp

    <div class="fi-section rounded-xl border border-gray-200 bg-white shadow-sm dark:border-white/10 dark:bg-gray-900">
        <div class="overflow-x-auto">
            <div class="min-w-[48rem]">
                {{-- Day-of-month header --}}
                <div class="flex border-b border-gray-200 dark:border-white/10">
                    <div class="w-48 shrink-0 px-3 py-2 text-xs font-medium text-gray-500 dark:text-gray-400">
                        Project / Task
                    </div>
                    <div class="relative flex-1 py-2 text-xs text-gray-400 dark:text-gray-500">
                        <div class="flex justify-between px-2">
                            <span>{{ $rangeStart->format('M j') }}</span>
                            <span>{{ $rangeStart->copy()->addDays(intdiv($totalDays, 2))->format('M j') }}</span>
                            <span>{{ $rangeEnd->format('M j') }}</span>
                        </div>
                    </div>
                </div>

                @forelse ($data as $group)
                    <div class="border-b border-gray-100 dark:border-white/5">
                        <div class="bg-gray-50 px-3 py-1.5 text-sm font-semibold text-gray-700 dark:bg-white/5 dark:text-gray-200">
                            {{ $group['project']->name }}
                        </div>

                        @foreach ($group['tasks'] as $row)
                            <div class="flex items-center border-t border-gray-100 dark:border-white/5">
                                <div class="w-48 shrink-0 truncate px-3 py-2 text-sm text-gray-700 dark:text-gray-300">
                                    {{ $row['task']->title }}
                                </div>
                                <div class="relative h-8 flex-1">
                                    <a
                                        href="{{ $this->taskUrl($row['task']) }}"
                                        title="{{ $row['task']->title }} ({{ $row['task']->status->getLabel() }})"
                                        class="absolute top-1/2 h-4 -translate-y-1/2 rounded {{ $this->colorForStatus($row['task']->status) }} hover:opacity-80"
                                        style="left: {{ $row['left'] }}%; width: {{ $row['width'] }}%;"
                                    ></a>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @empty
                    <div class="px-3 py-8 text-center text-sm text-gray-500 dark:text-gray-400">
                        No tasks with due dates in this range.
                    </div>
                @endforelse
            </div>
        </div>
    </div>
</x-filament-panels::page>
