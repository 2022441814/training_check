<?php

namespace App\Enums;

class UserRoles
{
    public const SUPER_ADMIN = 'super_admin';

    public const ORGANIZATION_ADMIN = 'organization_admin';

    public const TRAINING_COORDINATOR = 'training_coordinator';

    public const AUDITOR = 'auditor';

    public const USER = 'user';

    public static function all(): array
    {
        return [
            self::SUPER_ADMIN,
            self::ORGANIZATION_ADMIN,
            self::TRAINING_COORDINATOR,
            self::AUDITOR,
            self::USER,
        ];
    }

    public static function labels(): array
    {
        return [
            self::SUPER_ADMIN => 'Super Admin',
            self::ORGANIZATION_ADMIN => 'Organization Admin',
            self::TRAINING_COORDINATOR => 'Training Coordinator',
            self::AUDITOR => 'Auditor',
            self::USER => 'User',
        ];
    }

    public static function label(string $role): string
    {
        return self::labels()[$role] ?? ucfirst(str_replace('_', ' ', $role));
    }
}
