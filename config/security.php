<?php

return [
    'max_login_attempts' => env('SECURITY_MAX_LOGIN_ATTEMPTS', 5),
    'force_2fa_for_branchs' => env('SECURITY_FORCE_2FA_BRANCH', false),
    'allow_branch_registration' => env('SECURITY_ALLOW_BRANCH_REG', true),
    'blocked_ips' => [],
    'cors_allowed_origins' => '*',
    'csp_policy' => null,
];