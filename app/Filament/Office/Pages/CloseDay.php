<?php

namespace App\Filament\Office\Pages;

use App\Filament\Office\Actions\DeskActions;
use App\Models\DayClosing;
use App\Services\Closing\DayClosingService;
use App\Services\Closing\DayLedger;
use App\Support\AppConfig;
use Carbon\CarbonImmutable;
use Filament\Notifications\Notification;
use Filament\Pages\Page;

/**
 * End of the day: what should be there, what is there, and why they differ.
 */
class CloseDay extends Page
{
    protected static ?string $panel = 'office';

    protected static ?string $slug = 'close-day';

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-calculator';

    protected string $view = 'filament.office.pages.close-day';

    public string $day = 'today';

    public string $opening = '';

    public string $counted = '';

    public string $zTotal = '';

    public string $note = '';

    public function mount(): void
    {
        $previous = DayClosing::query()->orderByDesc('date')->orderByDesc('id')->first();
        $this->opening = $previous === null ? '0' : (string) $previous->opening_cash;
    }

    #[\Override]
    public static function canAccess(): bool
    {
        return DeskActions::allowed();
    }

    #[\Override]
    public static function getNavigationLabel(): string
    {
        return __('app.closing.title');
    }

    #[\Override]
    public function getTitle(): string
    {
        return __('app.closing.title');
    }

    public function updatedDay(): void
    {
        $this->reset('counted', 'zTotal', 'note');
        $this->resetErrorBag();
    }

    public function date(): string
    {
        $today = CarbonImmutable::today(AppConfig::timezone());

        return ($this->day === 'yesterday' ? $today->subDay() : $today)->toDateString();
    }

    /**
     * @return array{cash: float, card: float, other: float}
     */
    public function totals(): array
    {
        return app(DayLedger::class)->totals($this->date());
    }

    /**
     * @return list<string>
     */
    public function givenAway(): array
    {
        return app(DayLedger::class)->givenAway($this->date());
    }

    public function closing(): ?DayClosing
    {
        return app(DayClosingService::class)->latest($this->date());
    }

    /**
     * Amounts are typed with a comma or a dot. Null while the field is empty or not a number.
     */
    public function amount(string $value): ?float
    {
        $value = str_replace([' ', ','], ['', '.'], $value);

        return preg_match('/^\d{1,7}(\.\d{1,2})?$/', $value) === 1 ? (float) $value : null;
    }

    public function save(DayClosingService $closings): void
    {
        abort_unless(DeskActions::allowed(), 403);
        $this->resetErrorBag();

        $values = [];

        foreach (['opening', 'counted', 'zTotal'] as $field) {
            $values[$field] = $this->amount($this->{$field});

            if ($values[$field] === null) {
                $this->addError($field, __('app.closing.invalid_amount'));
            }
        }

        if ($this->getErrorBag()->isNotEmpty()) {
            return;
        }

        $totals = $this->totals();
        $draft = new DayClosing([
            'date' => $this->date(),
            'expected_cash' => $totals['cash'],
            'expected_card' => $totals['card'],
            'opening_cash' => $values['opening'],
            'counted_cash' => $values['counted'],
            'z_total' => $values['zTotal'],
        ]);

        if (trim($this->note) === '' && $closings->needsNote($draft)) {
            $this->addError('note', __('app.closing.note_required'));

            return;
        }

        $closings->close($this->date(), $values['opening'], $values['counted'], $values['zTotal'], mb_substr($this->note, 0, 1000));
        $this->reset('counted', 'zTotal', 'note');

        Notification::make()->title(__('app.closing.saved'))->success()->send();
    }
}
