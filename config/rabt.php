<?php

return [

    /*
    | Dates are stored in UTC (config('app.timezone')) and shown in this
    | timezone. The conversion happens at display time.
    */
    'display_timezone' => env('RABT_DISPLAY_TIMEZONE', 'Africa/Tunis'),
    
    /*
    | Friendly error pages (403, 404, 500, 503). Off in local and testing so
    | developers keep the framework's detailed error output.
    */
    'error_pages' => env('RABT_ERROR_PAGES', ! in_array(env('APP_ENV', 'production'), ['local', 'testing'], true)),

    /*
    | First administrator, read by AdminUserSeeder. The password comes from
    | .env only and is never written in code.
    */
    'admin' => [
        'name' => env('ADMIN_NAME', 'Administrator'),
        'email' => env('ADMIN_EMAIL'),
        'password' => env('ADMIN_PASSWORD'),
    ],

    /*
    | Audit trail. "hidden" attributes are recorded as changed but never with
    | their value; "ignored" attributes are never recorded.
    */
    'audit' => [
        'hidden' => ['password'],
        'ignored' => ['created_at', 'updated_at', 'remember_token', 'locale'],
    ],

    /*
    | Interface languages. Direction drives RTL/LTR in the layout.
    */
    'locales' => [
        'ar' => ['name' => 'العربية', 'dir' => 'rtl'],
        'fr' => ['name' => 'Français', 'dir' => 'ltr'],
        'en' => ['name' => 'English', 'dir' => 'ltr'],
    ],

];
