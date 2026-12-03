@if ($day->exercises->isEmpty())
    <p class="mt-3 text-sm text-zinc-600 dark:text-zinc-400">{{ __('app.member_ui.fitness.no_exercises') }}</p>
@else
    <ol class="mt-2 divide-y divide-zinc-200 dark:divide-white/10">
        @foreach ($day->exercises as $item)
            @php
                $details = array_filter([
                    $item->sets && $item->reps ? $item->sets.' × '.$item->reps.' '.__('app.fitness.reps') : null,
                    $item->duration_seconds ? $item->duration_seconds.'s' : null,
                    $item->rest_seconds ? __('app.fitness.rest').' '.$item->rest_seconds.'s' : null,
                ]);
            @endphp
            <li class="flex gap-3 py-3">
                <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-zinc-100 text-sm font-bold tabular-nums dark:bg-white/10" aria-hidden="true">{{ $loop->iteration }}</span>
                <div class="min-w-0">
                    <p class="font-medium">{{ $item->exercise?->name }}</p>
                    @if ($details)
                        <p class="text-sm text-zinc-600 tabular-nums dark:text-zinc-400">{{ implode(', ', $details) }}</p>
                    @endif
                    @if ($item->notes)
                        <p class="text-sm text-zinc-600 dark:text-zinc-400">{{ $item->notes }}</p>
                    @endif
                </div>
            </li>
        @endforeach
    </ol>
@endif
