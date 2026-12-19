<?php
// Dahiinn P11.S5 ID-0007 LOCKED R1

// Dahiinn P11.S5: Twilio settings. The values come from the project's .env file and are never stored anywhere else.
return [
    'sid' => env('TWILIO_ACCOUNT_SID', ''),
    'token' => env('TWILIO_AUTH_TOKEN', ''),
    // The public address Twilio calls, for example https://hotel.example.com (no slash at the end). Needed to check Twilio's signature.
    'public_url' => env('TWILIO_WEBHOOK_BASE', ''),
];
