<?php

/*
|--------------------------------------------------------------------------
| Mobile App Version Control (Chuo Credit)
|--------------------------------------------------------------------------
|
| Used by GET /api/V2/app-version to tell the mobile app whether it must
| update from the store.
|
| min_version    : installed versions BELOW this are blocked (force update)
| latest_version : installed versions below this get a dismissible prompt
|
| Change the values in .env, then run `php artisan config:cache` on the
| server if config is cached.
|
*/

return [

    'android' => [
        'min_version'    => env('MOBILE_ANDROID_MIN_VERSION', '1.0.0'),
        'latest_version' => env('MOBILE_ANDROID_LATEST_VERSION', '1.0.0'),
        'store_url'      => env('MOBILE_ANDROID_STORE_URL', 'https://play.google.com/store/apps/details?id=com.lupenza.Eldizer'),
    ],

    'ios' => [
        'min_version'    => env('MOBILE_IOS_MIN_VERSION', '1.0.0'),
        'latest_version' => env('MOBILE_IOS_LATEST_VERSION', '1.0.0'),
        'store_url'      => env('MOBILE_IOS_STORE_URL', ''),
    ],

    'messages' => [
        'force' => [
            'en' => env('MOBILE_FORCE_UPDATE_MESSAGE_EN', 'A new version of Chuo Credit is required. Please update the app to continue.'),
            'sw' => env('MOBILE_FORCE_UPDATE_MESSAGE_SW', 'Toleo jipya la Chuo Credit linahitajika. Tafadhali sasisha programu ili kuendelea.'),
        ],
        'soft' => [
            'en' => env('MOBILE_SOFT_UPDATE_MESSAGE_EN', 'A new version of Chuo Credit is available with improvements and fixes.'),
            'sw' => env('MOBILE_SOFT_UPDATE_MESSAGE_SW', 'Toleo jipya la Chuo Credit linapatikana likiwa na maboresho.'),
        ],
    ],

];
