<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Translation\PotentiallyTranslatedString;

/**
 * Eloquent-based "exists" rule (respects global scopes like tenancy / soft deletes).
 *
 * @template TModel of \Illuminate\Database\Eloquent\Model
 */
final readonly class ModelExists implements ValidationRule
{
    /**
     * @param  class-string<TModel>  $modelClass
     */
    public function __construct(private string $modelClass) {}

    /**
     * @param  Closure(string, string|null=): PotentiallyTranslatedString  $fail
     */
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if ($value === null || $value === '') {
            return;
        }

        if (! is_scalar($value)) {
            $fail(__('validation.exists', ['attribute' => $attribute]));

            return;
        }

        $modelClass = $this->modelClass;

        // PostgreSQL raises a query error when a non-numeric value meets an integer key.
        if ((new $modelClass)->getKeyType() === 'int' && preg_match('/^\d{1,18}$/', (string) $value) !== 1) {
            $fail(__('validation.exists', ['attribute' => $attribute]));

            return;
        }

        $exists = $modelClass::query()
            ->whereKey($value)
            ->exists();

        if (! $exists) {
            $fail(__('validation.exists', ['attribute' => $attribute]));
        }
    }
}
