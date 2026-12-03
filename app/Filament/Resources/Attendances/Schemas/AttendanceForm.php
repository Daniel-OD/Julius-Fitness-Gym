<?php

namespace App\Filament\Resources\Attendances\Schemas;

use App\Enums\AttendanceMethod;
use App\Enums\AttendanceStatus;
use App\Models\Attendance;
use App\Support\AppConfig;
use Closure;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;

class AttendanceForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->columns(1)
            ->components([
                Select::make('user_id')
                    ->label(__('app.hr.fields.user'))
                    ->relationship('user', 'name')
                    ->searchable()
                    ->preload()
                    ->required(),
                DatePicker::make('date')
                    ->label(__('app.fields.date'))
                    ->default(fn (): string => now()->timezone(AppConfig::timezone())->toDateString())
                    ->required()
                    ->rule(fn (Get $get, ?Attendance $record): Closure => function (string $attribute, mixed $value, Closure $fail) use ($get, $record): void {
                        // Soft-deleted rows still occupy the unique (user_id, date) slot.
                        $taken = Attendance::withTrashed()
                            ->where('user_id', $get('user_id'))
                            ->whereDate('date', Carbon::parse($value)->toDateString())
                            ->when($record, fn (Builder $query) => $query->whereKeyNot($record->getKey()))
                            ->exists();

                        if ($taken) {
                            $fail(__('app.hr.errors.attendance_exists'));
                        }
                    }),
                DateTimePicker::make('check_in')
                    ->label(__('app.hr.fields.check_in'))
                    ->seconds(false)
                    ->timezone(AppConfig::timezone()),
                DateTimePicker::make('check_out')
                    ->label(__('app.hr.fields.check_out'))
                    ->seconds(false)
                    ->timezone(AppConfig::timezone())
                    ->after('check_in'),
                Select::make('method')
                    ->label(__('app.fields.method'))
                    ->options(AttendanceMethod::class)
                    ->default(AttendanceMethod::Manual->value)
                    ->required(),
                Select::make('status')
                    ->label(__('app.fields.status'))
                    ->options(AttendanceStatus::class)
                    ->default(AttendanceStatus::Present->value)
                    ->required(),
                Textarea::make('note')
                    ->label(__('app.fields.note'))
                    ->rows(2),
            ]);
    }
}
