<?php

return [

    /*
     * Email a heads up whenever someone signs in to the portal.
     *
     * Set LOGIN_ALERT_IGNORE to your own address so you are not emailed about
     * your own logins. Several addresses can be listed, separated by commas.
     */
    'login_alerts' => [
        'enabled' => env('LOGIN_ALERT_ENABLED', false),
        'to' => env('LOGIN_ALERT_TO'),
        'ignore' => env('LOGIN_ALERT_IGNORE', ''),
        'timezone' => env('LOGIN_ALERT_TIMEZONE', 'Asia/Karachi'),
    ],

];
