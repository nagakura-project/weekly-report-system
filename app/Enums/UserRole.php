<?php

namespace App\Enums;

enum UserRole: string
{
    case MEMBER = 'member';
    case ADMIN = 'admin';

    public function label(): string
    {
        return match ($this) {
            self::MEMBER => 'メンバー',
            self::ADMIN => '管理者',
        };
    }

    /**
     * @return array<int, array{value: string, label: string}>
     */
    public static function options(): array
    {
        return array_map(
            static fn (self $role): array => ['value' => $role->value, 'label' => $role->label()],
            self::cases()
        );
    }
}
