<?php

return [
    // Staff must use a second factor. Only tests switch this off.
    'require_staff_2fa' => env('SAYMHA_REQUIRE_STAFF_2FA', true),
];
