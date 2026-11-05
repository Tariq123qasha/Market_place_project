<?php

namespace App\Settings;

use Spatie\LaravelSettings\Settings;

class SecuritySettings extends Settings
{
    public int $session_lifetime_minutes;
    public int $max_login_attempts;
    public bool $force_2fa_for_branches;
    public bool $allow_branch_registration;
    public ?array $blocked_ips;
    public ?string $cors_allowed_origins;
    public ?string $csp_policy;

    public static function group(): string
    {
        return 'security';
    }

    public static function defaults(): array
    {
        return [
            'session_lifetime_minutes' => 120,
            'max_login_attempts' => 5,
            'force_2fa_for_branchs' => false,
            'allow_branch_registration' => true,
            'blocked_ips' => [],
            'cors_allowed_origins' => '*',
            'csp_policy' => null,
        ];
    }
}