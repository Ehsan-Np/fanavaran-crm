<?php

return [

    /*
    |--------------------------------------------------------------------------
    | View Storage Paths
    |--------------------------------------------------------------------------
    |
    | Most templating systems load templates from disk. Here you may specify
    | an array of paths that should be checked for your views. Of course
    | the usual Laravel view path has already been registered for you.
    |
    */

    'paths' => [
        resource_path('views'),
    ],

    /*
    |--------------------------------------------------------------------------
    | Compiled View Path
    |--------------------------------------------------------------------------
    |
    | This option determines where all the compiled Blade templates will be
    | stored for your application. Typically, this is within the storage
    | directory. However, as usual, you are free to change this value.
    |
    */

    /* (v5.48) رفع ریشه‌ای «صفحه سفید بعد از نصب روی هاست»:
     * پیش‌فرض لاراول realpath() است که اگر پوشه هنگام config:cache نصب وجود نداشته باشد
     * (پوشه‌های خالی در آپلود ZIP/FTP جا می‌مانند) مقدار false «برای همیشه» کش می‌شد
     * و همه صفحات 500 می‌گرفتند. مسیر مستقیم هرگز false نمی‌شود؛
     * ساخت خودکار پوشه هم در public/index.php انجام می‌گیرد. */
    'compiled' => env(
        'VIEW_COMPILED_PATH',
        storage_path('framework/views')
    ),

];
