<?php

return [
    // Comma-separated IPs/CIDRs of the reverse proxy in front of the app. '*' trusts any caller, which lets a client
    // that reaches the app directly forge X-Forwarded-For (and dodge the per-IP login throttle).
    'proxies' => env('TRUSTED_PROXIES', '*'),
];
