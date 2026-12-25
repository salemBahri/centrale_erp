<?php

return [

    /*
    | Dates are stored in UTC (config('app.timezone')) and shown in this
    | timezone. The conversion happens at display time.
    */
    'display_timezone' => env('RABT_DISPLAY_TIMEZONE', 'Africa/Tunis'),

    /*
    | Interface languages. The first key that matches the user's choice wins;
    | direction drives RTL/LTR in the layout.
    */
    'locales' => [
        'ar' => ['name' => 'العربية', 'dir' => 'rtl'],
        'fr' => ['name' => 'Français', 'dir' => 'ltr'],
        'en' => ['name' => 'English', 'dir' => 'ltr'],
    ],

];