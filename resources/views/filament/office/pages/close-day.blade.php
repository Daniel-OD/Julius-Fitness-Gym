<x-filament-panels::page>
    @php
        $money = fn (float $value): string => \App\Helpers\Helpers::formatCurrency($value);
        $totals = $this->totals();
        $closing = $this->closing();
        $opening = $this->amount($this->opening);
        $counted = $this->amount($this->counted);
        $z = $this->amount($this->zTotal);
        $differences = array_filter([
            'cash_difference' => $counted === null || $opening === null ? null : round($counted - $opening - $totals['cash'], 2),
            'z_difference' => $z === null ? null : round($z - $totals['cash'] - $totals['card'], 2),
        ], fn (?float $value): bool => $value !== null);
    @endphp

    <div class="mx-auto flex w-full max-w-xl flex-col gap-4">
        <div class="grid grid-cols-2 gap-2" role="radiogroup" aria-label="{{ __('app.fields.date') }}">
            @foreach (['today', 'yesterday'] as $option)
                <x-filament::button role="radio" wire:click="$set('day', '{{ $option }}')"
                    :aria-checked="$day === $option ? 'true' : 'false'" :color="$day === $option ? 'primary' : 'gray'">
                    {{ __('app.closing.'.$option) }}
                </x-filament::button>
            @endforeach
        </div>

        @if ($closing)
            <x-filament::section>
                <p class="font-semibold">
                    {{ __('app.closing.closed_by', ['name' => $closing->author?->name, 'time' => $closing->created_at->setTimezone(\App\Support\AppConfig::timezone())->format('H:i')]) }}
                </p>
                <p class="text-sm text-gray-500 dark:text-gray-400">{{ __('app.closing.correct_help') }}</p>
            </x-filament::section>
        @endif

        <x-filament::section :heading="__('app.closing.expected')">
            <dl class="grid grid-cols-2 gap-y-1 text-lg">
                <dt>{{ __('app.desk.cash') }}</dt>
                <dd class="text-end font-semibold tabular-nums">{{ $money($totals['cash']) }}</dd>
                <dt>{{ __('app.desk.card') }}</dt>
                <dd class="text-end font-semibold tabular-nums">{{ $money($totals['card']) }}</dd>
                @if ($totals['other'] != 0)
                    <dt>{{ __('app.closing.other') }}</dt>
                    <dd class="text-end tabular-nums">{{ $money($totals['other']) }}</dd>
                @endif
            </dl>
        </x-filament::section>

        @if ($given = $this->givenAway())
            <x-filament::section :heading="__('app.closing.unpaid')">
                <ul>
                    @foreach ($given as $line)
                        <li>{{ $line }}</li>
                    @endforeach
                </ul>
            </x-filament::section>
        @endif

        <form wire:submit="save" class="flex flex-col gap-3">
            @foreach (['opening', 'counted', 'zTotal'] as $field)
                <label class="block">
                    <span class="text-sm font-medium">{{ __('app.closing.fields.'.$field) }}</span>
                    <x-filament::input.wrapper :valid="! $errors->has($field)" class="mt-1">
                        <x-filament::input type="text" inputmode="decimal" autocomplete="off" wire:model.live.blur="{{ $field }}" />
                    </x-filament::input.wrapper>
                    @error($field) <span class="text-sm text-danger-600 dark:text-danger-400">{{ $message }}</span> @enderror
                </label>
            @endforeach

            @foreach ($differences as $key => $difference)
                <p @class([
                    'flex justify-between gap-3 font-semibold',
                    'text-success-600 dark:text-success-400' => $difference == 0,
                    'text-danger-600 dark:text-danger-400' => $difference != 0,
                ])>
                    <span>{{ __('app.closing.'.$key) }}</span>
                    <span class="tabular-nums">{{ $difference == 0 ? __('app.closing.matches') : ($difference > 0 ? '+' : '').$money($difference) }}</span>
                </p>
            @endforeach

            <label class="block">
                <span class="text-sm font-medium">{{ __('app.fields.note') }}</span>
                <x-filament::input.wrapper :valid="! $errors->has('note')" class="mt-1">
                    <textarea wire:model="note" rows="2" maxlength="1000" class="block w-full border-0 bg-transparent px-3 py-2 text-base"></textarea>
                </x-filament::input.wrapper>
                @error('note') <span class="text-sm text-danger-600 dark:text-danger-400">{{ $message }}</span> @enderror
            </label>

            <x-filament::button type="submit" size="xl" color="success" icon="heroicon-o-lock-closed" wire:loading.attr="disabled">
                {{ __($closing ? 'app.closing.correct' : 'app.closing.confirm') }}
            </x-filament::button>
        </form>
    </div>
</x-filament-panels::page>
