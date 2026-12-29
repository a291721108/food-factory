<?php
return [
    // The permanent public application base (optional subdirectory), NOT a QR image service.
    // Set explicitly in .env before printing real labels.
    'public_base_url'=>env('BISCUIT_TRACE_BASE_URL',env('APP_URL','http://localhost')),
];
