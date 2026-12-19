<?php
// Dahiinn P11.S5 ID-0028 LOCKED R1

/*
 * Which edition of Dahiinn this folder is (sub-phase 11.1).
 *   platform : the full multi-hotel platform (default, nothing changes)
 *   single   : DahiInnSingle / DahiInnApp - one hotel for its own use
 *   chain    : DahiInnChain - one chain of hotels for its own use
 * An own-use edition has no hotel registration, no demo tab, no platform console, no plans or network pages,
 * and it runs under a signed licence (365 days from the first start, renewed with a key from the vendor).
 */
return [
    'mode' => env('DAHIINN_EDITION', 'platform'),
    'license_public_key' => env('DAHIINN_LICENSE_PUBKEY', ''),
    'license_days' => 365,
    // Days of the first run before a registration code is needed (the trial), per edition.
    'trial_days' => ['single' => 30, 'chain' => 365],
    // Who to call for a registration code or help (shown on Home and on the licence page).
    'support_phone' => env('DAHIINN_SUPPORT_PHONE', '+923139038053'),
    'support_email' => env('DAHIINN_SUPPORT_EMAIL', 'zulfiqarkheshgi@gmail.com'),
];
