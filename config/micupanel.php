<?php

return [

    /*
    | Directory scanned by `php artisan micupanel:discover`.
    */
    'discover_dir' => env('MICUPANEL_DISCOVER_DIR', dirname(base_path())),

    /*
    | Source code link shown on the public pages.
    */
    'repository_url' => env('MICUPANEL_REPOSITORY_URL', 'https://github.com/Alexandru2984/micuPanel'),

    'monitor' => [
        /*
        | Allow monitoring URLs that resolve to loopback or private addresses.
        | Leave off unless the monitored services are only reachable internally.
        */
        'allow_private' => (bool) env('MICUPANEL_MONITOR_ALLOW_PRIVATE', false),

        /*
        | Optional webhook called when a project goes down or recovers. The JSON
        | body has the message in both "content" and "text".
        */
        'webhook' => env('MICUPANEL_ALERT_WEBHOOK'),
    ],

];
