<?php

return [
    'sid' => env('TWILIO_SID'),
    'token' => env('TWILIO_TOKEN'),
    'phone' => env('TWILIO_PHONE'),
    'whatsapp_from' => env('TWILIO_WHATSAPP_FROM', 'whatsapp:+14155238886'),
];
