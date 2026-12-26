<?php

return [

    'allowed_domain' => env('WORKBOARD_ALLOWED_DOMAIN', 'etb-rights.com'),

    'dev_login' => (bool) env('WORKBOARD_DEV_LOGIN', false),

    'upload_max_kb' => (int) env('WORKBOARD_UPLOAD_MAX_KB', 102400),

];
