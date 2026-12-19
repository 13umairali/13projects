<?php
// Dahiinn P1.S3 ID-0006 LOCKED R8

/*
 | Dahiinn defaults. Every value here is "default, owner to confirm".
 | The real values live in the `settings` table (platform scope) and can be edited by the Platform Owner.
 | This file is only the fallback when no setting row exists.
 */
return [
    'product' => 'Dahiinn',
    'version' => '1.3',

    'defaults' => [
        'trial.days' => 180,                       // trial length from the registration date
        'referral.percent' => 20,                  // % of the referred hotel's paid subscription, to the referrer
        'network.earning_percent' => 1,            // % earned by a Network Admin on his network's hotels
        'registration.discount_domain' => 'dahimail.com', // e-mail domain that gets the discount ("DahiMail")
        'registration.discount_percent' => 10,
        'subscription.grace_days' => 7,
        'plans.public_count' => 4,
        'hotel.url_pattern' => '{slug}.dahiinn.com',
        'hotel.local_url_pattern' => '/h/{slug}',  // used on a laptop until a real domain exists
    ],

    // Sign-in and password rules (sub-phase 1.2). They are still set here; a Settings screen for them is planned with the security work.
    'security' => [
        'password_min_length' => 10,
        'idle_minutes' => 30,              // signed out after this many minutes without a click
        'idle_minutes_remembered' => 480,  // the same, when "Keep me signed in" was ticked
        'max_failed_logins' => 10,         // wrong passwords in a row before a temporary lock
        'lock_minutes' => 15,
    ],

    // Help assistant (sub-phase 1.3). Put ANTHROPIC_API_KEY in the project .env to switch the AI answers on.
    // Without a key (or when the call fails) the built-in keyword help answers.
    'anthropic' => [
        'key' => env('ANTHROPIC_API_KEY', ''),
        'model' => env('ANTHROPIC_MODEL', 'claude-sonnet-5-5'),
    ],
];
