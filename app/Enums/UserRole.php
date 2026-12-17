<?php

namespace App\Enums;

enum UserRole: string
{
    case Admin = 'admin';
    case ServiceAdvisor = 'service_advisor';

    public function label(): string
    {
        return match ($this) {
            self::Admin => 'Administrator',
            self::ServiceAdvisor => 'Service Advisor',
        };
    }

    public function badgeClass(): string
    {
        return match ($this) {
            self::Admin => 'bg-indigo-100 text-indigo-800 border-indigo-200',
            self::ServiceAdvisor => 'bg-sky-100 text-sky-800 border-sky-200',
        };
    }
}
