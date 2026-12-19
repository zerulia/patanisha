<?php

return [
    // Secret the phone sends as a Bearer token. The SMS endpoint refuses everything while this is empty.
    'sms_device_key' => env('SMS_DEVICE_KEY'),

    // Sender names accepted as M-Pesa, separated by commas. Compared without case.
    'sms_senders' => array_map('trim', explode(',', (string) env('SMS_SENDERS', 'M-PESA'))),
];
