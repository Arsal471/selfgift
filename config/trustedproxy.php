<?php

return [

    /*
    | Set this only when a proxy or load balancer handles HTTPS in front of the app.
    | Give its IP addresses, separated by commas, or "*" when only the proxy can
    | reach the app. Without it, links and forms would point to http://.
    */

    'proxies' => env('TRUSTED_PROXIES'),

];
