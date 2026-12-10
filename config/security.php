<?php

return [
    // Enable with a working mail transport at deployment; enforced for all web/Livewire requests.
    'require_verified_email' => env('REQUIRE_VERIFIED_EMAIL', env('APP_ENV') === 'production'),
    'require_admin_two_factor' => env('REQUIRE_ADMIN_TWO_FACTOR', env('APP_ENV') === 'production'),
];
