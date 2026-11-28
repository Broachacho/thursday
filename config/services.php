<?php

return [
    // Used when MAIL_MAILER=resend. Railway blocks outbound SMTP, so mail goes over HTTPS instead.
    'resend' => [
        'key' => env('RESEND_API_KEY'),
    ],
];
