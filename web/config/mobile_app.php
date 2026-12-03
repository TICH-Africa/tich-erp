<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Enforce minimum mobile build on API (X-TICH-Client: mobile)
    |--------------------------------------------------------------------------
    |
    | When true, requests from the official mobile app must send X-TICH-App-Build
    | at or above the ICT-published build (or they are rejected with HTTP 426).
    | Missing build header is treated as build 0, so legacy installs are blocked.
    |
    */
    'enforce_minimum_build' => filter_var(
        env('MOBILE_APP_ENFORCE_MIN_BUILD', env('APP_ENV') === 'production'),
        FILTER_VALIDATE_BOOL
    ),

    /*
    |--------------------------------------------------------------------------
    | Email all active users when ICT publishes a mobile release
    |--------------------------------------------------------------------------
    */
    'announce_release_by_email' => filter_var(
        env('MOBILE_APP_ANNOUNCE_RELEASE_EMAIL', true),
        FILTER_VALIDATE_BOOL
    ),

];