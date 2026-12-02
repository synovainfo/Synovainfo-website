<?php

namespace App\Enums;

enum UserRole: string
{
    case SUPER_ADMIN = 'SUPER_ADMIN';
    case ADMIN = 'ADMIN';
    case EDITOR = 'EDITOR';
    case VIEWER = 'VIEWER';

    public function label(): string
    {
        return match ($this) {
            self::SUPER_ADMIN => 'Super Admin',
            self::ADMIN => 'Admin',
            self::EDITOR => 'Editor',
            self::VIEWER => 'Viewer',
        };
    }

    /** Numeric rank used for "this role or higher" checks. */
    public function level(): int
    {
        return match ($this) {
            self::SUPER_ADMIN => 40,
            self::ADMIN => 30,
            self::EDITOR => 20,
            self::VIEWER => 10,
        };
    }

    /**
     * Resolve a stored role value. Accepts the enum value ("SUPER_ADMIN")
     * or the Spatie role name ("Super Admin").
     */
    public static function fromLoose(?string $value): ?self
    {
        if ($value === null || $value === '') {
            return null;
        }

        $normalised = strtoupper(str_replace([' ', '-'], '_', trim($value)));

        return self::tryFrom($normalised);
    }

    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }

    /** @return array<string, string> value => human label */
    public static function labels(): array
    {
        $labels = [];
        foreach (self::cases() as $case) {
            $labels[$case->value] = $case->label();
        }
        return $labels;
    }
}
