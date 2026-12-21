<?php

/*
| Platform-wide settings. Each clinic's own name, address, phone and
| hours live on its record (clinics table) and print on its prescriptions.
*/
return [
    // International dialling code used to open WhatsApp chats (Egypt: 20).
    'country_code' => env('CLINIC_COUNTRY_CODE', '20'),
];
