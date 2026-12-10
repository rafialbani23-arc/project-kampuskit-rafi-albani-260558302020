<?php

use Laravel\Fortify\Features;

return [
    'guard' => 'web', 'username' => 'email', 'email' => 'email',
    'features' => [Features::twoFactorAuthentication(['confirm' => true])],
];
