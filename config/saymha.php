<?php

return [
    // Staff must use a second factor. Only tests switch this off.
    'require_staff_2fa' => env('SAYMHA_REQUIRE_STAFF_2FA', true),

    // Password policy: breach check against Have I Been Pwned (k-anonymity range API). Fails open if unreachable.
    'check_breached_passwords' => env('SAYMHA_CHECK_PWNED', true),

    // Administration access. ADMIN_ALLOWED_IPS is a comma separated list of addresses or CIDR ranges; empty means no IP restriction.
    'admin_allowed_ips' => array_values(array_filter(array_map('trim', explode(',', (string) env('ADMIN_ALLOWED_IPS', ''))))),
    // Idle time (minutes) after which an administration session must be started again; the public session is longer.
    'admin_idle_minutes' => (int) env('ADMIN_IDLE_MINUTES', 20),

    // Smallest figure the home page trust band will print.
    'proof_min' => (int) env('PROOF_MIN', 25),
];
