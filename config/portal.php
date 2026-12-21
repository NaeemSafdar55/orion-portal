<?php

return [

    /*
     * Document expiry alerts, Milestone 3.
     *
     * run_at   when the daily sweep fires, in the app timezone
     * roles    who gets the digest. Supervisors and Clients read the
     *          portal but do not chase renewals, so they are left out
     */
    'alerts' => [
        'enabled' => env('DOCUMENT_ALERTS_ENABLED', true),
        'run_at' => env('DOCUMENT_ALERTS_RUN_AT', '06:40'),
        'roles' => ['Administrator', 'Manager'],
    ],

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
