<?php

return [

    'allowed_domain' => env('WORKBOARD_ALLOWED_DOMAIN', 'etb-rights.com'),

    'dev_login' => (bool) env('WORKBOARD_DEV_LOGIN', false),

    'upload_max_kb' => (int) env('WORKBOARD_UPLOAD_MAX_KB', 102400),

    'hidden_statuses' => ['処理済み', '未対応クローズ'],

];
