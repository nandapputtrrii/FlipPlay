<?php

return [

    'secret' => env('JWT_SECRET'),

    'algo' => 'HS256',

    'ttl' => (int) env('JWT_TTL', 60),

    'issuer' => env('JWT_ISSUER', 'flipplay-api'),

];
