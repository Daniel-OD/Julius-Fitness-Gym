<?php

namespace App\Support\Roles;

/**
 * Translates the simple per-area choices of the role screen into Shield permissions.
 *
 * An area is only rewritten when its choice differs from what the role already has,
 * so saving a role never changes rights nobody touched.
 */
final class RoleAccess
{
    public const NONE = 'none';

    public const VIEW = 'view';

    public const EDIT = 'edit';

    /** Front desk: add members, sell subscriptions and take cash or card (POS) payments in /office. */
    public const DESK_SALES = 'Use:DeskSales';

    /** Area key => models whose permissions it controls. */
    public const AREAS = [
        'reception' => ['CheckIn'],
        'members' => ['Member'],
        'subscriptions' => ['Subscription'],
        'plans' => ['Plan', 'Service'],
        'enquiries' => ['Enquiry', 'FollowUp'],
        'invoices' => ['Invoice'],
        'expenses' => ['Expense'],
        'team' => ['User', 'Role'],
    ];

    private const VIEW_PREFIXES = ['ViewAny', 'View'];

    private const EDIT_PREFIXES = ['Create', 'Update'];

    private const DELETE_PREFIXES = ['Delete', 'DeleteAny', 'Restore', 'RestoreAny'];

    private const ALL_DELETE_PREFIXES = [...self::DELETE_PREFIXES, 'ForceDelete', 'ForceDeleteAny'];

    /**
     * @param  list<string>  $permissions
     * @return array{level: string, delete: bool}
     */
    public static function choice(string $area, array $permissions): array
    {
        $has = fn (array $prefixes): bool => array_intersect(self::names($area, $prefixes), $permissions) !== [];

        return [
            'level' => match (true) {
                $has(self::EDIT_PREFIXES) => self::EDIT,
                $has(self::VIEW_PREFIXES) => self::VIEW,
                default => self::NONE,
            },
            'delete' => $has(['Delete', 'DeleteAny', 'ForceDelete', 'ForceDeleteAny']),
        ];
    }

    /**
     * @param  list<string>  $permissions
     * @return array<string, array{level: string, delete: bool}>
     */
    public static function choices(array $permissions): array
    {
        $choices = [];

        foreach (array_keys(self::AREAS) as $area) {
            $choices[$area] = self::choice($area, $permissions);
        }

        return $choices;
    }

    /**
     * @param  list<string>  $current
     * @param  array<string, array{level?: string|null, delete?: bool|null}>  $choices
     * @return list<string>
     */
    public static function apply(array $current, array $choices): array
    {
        $permissions = $current;

        foreach (array_intersect_key($choices, self::AREAS) as $area => $choice) {
            $before = self::choice($area, $current);
            $level = $choice['level'] ?? $before['level'];
            // With no access there is nothing to delete, unless the role already was like that.
            $delete = $level === self::NONE
                ? $before['level'] === self::NONE && $before['delete']
                : ($choice['delete'] ?? $before['delete']);

            if ($level !== $before['level']) {
                $permissions = array_diff($permissions, self::names($area, [...self::VIEW_PREFIXES, ...self::EDIT_PREFIXES]));

                if ($level !== self::NONE) {
                    $permissions = [...$permissions, ...self::names($area, self::VIEW_PREFIXES)];
                }

                if ($level === self::EDIT) {
                    $permissions = [...$permissions, ...self::names($area, self::EDIT_PREFIXES)];
                }
            }

            if ($delete !== $before['delete']) {
                $permissions = array_diff($permissions, self::names($area, self::ALL_DELETE_PREFIXES));

                if ($delete) {
                    $permissions = [...$permissions, ...self::names($area, self::DELETE_PREFIXES)];
                }
            }
        }

        return array_values(array_unique($permissions));
    }

    /**
     * @param  list<string>  $prefixes
     * @return list<string>
     */
    private static function names(string $area, array $prefixes): array
    {
        $names = [];

        foreach (self::AREAS[$area] as $model) {
            foreach ($prefixes as $prefix) {
                $names[] = "{$prefix}:{$model}";
            }
        }

        return $names;
    }
}
