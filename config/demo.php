<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Demo Mode
    |--------------------------------------------------------------------------
    |
    | A public demo is usually a copy of a real deployment's .env, so the
    | safety of the demo cannot depend on MAIL_MAILER or QUEUE_CONNECTION
    | being set correctly by hand. When this is enabled every mailer is
    | replaced with the log transport and the queue is forced to sync, so a
    | visitor action can never deliver real email. See docs/demo-mode.md.
    |
    */

    'enabled' => (bool) env('DEMO_MODE', false),

    /*
    |--------------------------------------------------------------------------
    | Demo Notice
    |--------------------------------------------------------------------------
    |
    | Shown as a bar above every storefront and admin page. A visitor who
    | edits an order should be told the data is a demo, not a real shop. Set
    | DEMO_NOTICE to an empty string to hide the bar; the write guards below
    | stay active either way.
    |
    */

    'notice' => env('DEMO_NOTICE', 'Demo data — reset regularly.'),

    /*
    |--------------------------------------------------------------------------
    | Demo Credentials
    |--------------------------------------------------------------------------
    |
    | Printed next to the notice so visitors can sign in without reading the
    | README. The password is only shown when DEMO_CREDENTIALS_PASSWORD is
    | set, so a demo that has not published a shared password does not leak
    | one by accident.
    |
    */

    'credentials' => [
        'admin_email' => env('DEMO_ADMIN_EMAIL', 'demo-admin@example.com'),
        'customer_email' => env('DEMO_CUSTOMER_EMAIL', 'demo-customer@example.com'),
        'password' => env('DEMO_CREDENTIALS_PASSWORD'),
    ],

    /*
    |--------------------------------------------------------------------------
    | Admin Writes Per Minute
    |--------------------------------------------------------------------------
    |
    | Per IP, for signed-in admin requests that change something. The demo
    | password is public, so without a ceiling one script can rewrite every
    | order in the catalog. Demo mode only.
    |
    */

    'write_limit' => (int) env('DEMO_WRITE_LIMIT', 30),

];
