<?php

declare(strict_types=1);

namespace App\Domain\Authorization\Enums;

use Illuminate\Support\Facades\Lang;
use Illuminate\Support\Str;

enum RoleEnum: string
{
    case SuperAdmin = 'super_admin';
    case Foundation = 'foundation';
    case SchoolAdmin = 'school_admin';
    case Staff = 'staff';
    case HomeroomTeacher = 'homeroom_teacher';
    case Guardian = 'guardian';

    /**
     * Get the numerical hierarchy order (1 is highest privilege).
     */
    public function order(): int
    {
        return match ($this) {
            self::SuperAdmin => 1,
            self::Foundation => 2,
            self::SchoolAdmin => 3,
            self::Staff => 4,
            self::HomeroomTeacher => 5,
            self::Guardian => 6,
        };
    }

    /**
     * Get the localized human-readable label.
     */
    public function label(): string
    {
        $key = 'role.roles.'.$this->value;

        return Lang::has($key) ? __($key) : Str::headline($this->value);
    }

    /**
     * Get all role string values.
     *
     * @return array<string>
     */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }

    /**
     * Get roles available for assignment within a school/tenant context.
     *
     * @return array<self>
     */
    public static function schoolRoles(): array
    {
        return [
            self::Foundation,
            self::SchoolAdmin,
            self::Staff,
            self::HomeroomTeacher,
            self::Guardian,
        ];
    }

    /**
     * Get roles eligible to access the admin panel.
     *
     * @return array<string>
     */
    public static function panelEligibleRoles(): array
    {
        return [
            self::SuperAdmin->value,
            self::Foundation->value,
            self::SchoolAdmin->value,
            self::Staff->value,
            self::HomeroomTeacher->value,
        ];
    }
}
