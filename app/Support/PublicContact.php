<?php

namespace App\Support;

use App\Helpers\Helpers;

/**
 * Contact details shown on the public website, taken only from the gym's settings.
 */
final readonly class PublicContact
{
    public function __construct(
        public ?string $phone = null,
        public ?string $email = null,
        public ?string $address = null,
    ) {}

    public static function current(): self
    {
        return self::fromSettings(Helpers::getSettings());
    }

    /**
     * @param  array<string, mixed>  $settings
     */
    public static function fromSettings(array $settings): self
    {
        $general = is_array($settings['general'] ?? null) ? $settings['general'] : [];
        $value = fn (string $key): string => trim(Data::string($general[$key] ?? ''));

        $cityLine = trim($value('zip').' '.$value('city'));
        $address = implode(', ', array_filter([$value('address'), $cityLine]));

        return new self(
            phone: $value('gym_contact') ?: null,
            email: $value('gym_email') ?: null,
            address: $address ?: null,
        );
    }

    public function phoneUrl(): ?string
    {
        return $this->phone === null ? null : 'tel:'.preg_replace('/[^0-9+]/', '', $this->phone);
    }

    public function mapUrl(): ?string
    {
        return $this->address === null
            ? null
            : 'https://www.google.com/maps/search/?api=1&query='.rawurlencode($this->address);
    }

    public function isEmpty(): bool
    {
        return $this->phone === null && $this->email === null && $this->address === null;
    }
}
