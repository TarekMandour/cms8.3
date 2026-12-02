<?php

return [
    'length' => 6,

    /* Minutes a code stays valid. */
    'ttl' => (int) env('OTP_TTL', 5),

    /* Wrong guesses allowed before the code is burned. */
    'max_attempts' => 5,
];
