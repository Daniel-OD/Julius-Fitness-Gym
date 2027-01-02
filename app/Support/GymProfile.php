<?php

namespace App\Support;

use App\Helpers\Helpers;

/**
 * Public facts about the gym: shown on the home page and described to search engines.
 */
final class GymProfile
{
    public const string STREET = 'Str. Wesselényi Miklós nr. 2';

    public const string CITY = 'Jibou';

    public const string COUNTY = 'Sălaj';

    /**
     * @var list<string>
     */
    private const array SOCIAL_PAGES = [
        'https://www.facebook.com/JuliusFitnessGym/',
        'https://www.instagram.com/fitgym.jibou/',
        'https://www.tiktok.com/@fit.gym.jibou',
    ];

    public static function address(): string
    {
        return implode(', ', [self::STREET, self::CITY, self::COUNTY]);
    }

    public static function mapUrl(): string
    {
        return 'https://www.google.com/maps/search/?api=1&query='.rawurlencode('Julius Fitness Gym, '.self::address());
    }

    /**
     * The setting may hold several numbers, written as "first / second".
     *
     * @return list<string>
     */
    public static function phones(): array
    {
        $setting = Data::string(data_get(Helpers::getSettings(), 'general.gym_contact', ''));

        return preg_split('~\s+/\s+|\s*[,;]\s*~', trim($setting), -1, PREG_SPLIT_NO_EMPTY) ?: [];
    }

    /**
     * The gym in the schema.org format read by search engines. Keep the opening
     * hours the same as public.schedule.
     *
     * @return array<string, mixed>
     */
    public static function structuredData(): array
    {
        return array_filter([
            '@context' => 'https://schema.org',
            '@type' => 'ExerciseGym',
            '@id' => url('/').'#gym',
            'name' => 'Julius Fitness Gym',
            'url' => url('/'),
            'logo' => asset('images/app/icon-512.png'),
            'image' => asset('images/app/share.png'),
            'telephone' => self::phones()[0] ?? null,
            'email' => Data::nullableString(data_get(Helpers::getSettings(), 'general.gym_email')),
            'address' => [
                '@type' => 'PostalAddress',
                'streetAddress' => self::STREET,
                'addressLocality' => self::CITY,
                'addressRegion' => self::COUNTY,
                'addressCountry' => 'RO',
            ],
            'hasMap' => self::mapUrl(),
            'openingHoursSpecification' => [
                self::hours(['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday'], '22:00'),
                self::hours(['Saturday'], '16:00'),
            ],
            'sameAs' => self::SOCIAL_PAGES,
        ]);
    }

    /**
     * @param  list<string>  $days
     * @return array<string, mixed>
     */
    private static function hours(array $days, string $closes): array
    {
        return [
            '@type' => 'OpeningHoursSpecification',
            'dayOfWeek' => $days,
            'opens' => '07:00',
            'closes' => $closes,
        ];
    }
}
