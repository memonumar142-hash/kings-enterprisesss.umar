<?php

/*
|--------------------------------------------------------------------------
| Supabase
|--------------------------------------------------------------------------
| The website uses Supabase in three ways:
|   1. Postgres database  -> DB_CONNECTION=pgsql with the Supabase details.
|   2. Storage bucket     -> product photographs (SUPABASE_* values below).
|   3. Auth               -> administrator sign-in check.
|
| The service role key stays on the server. It is never sent to a browser.
| Every value comes from .env. No key is written in the code.
*/

return [

    'url' => env('SUPABASE_URL'),

    // Public key. Safe to use in the browser, but the site does not need it.
    'anon_key' => env('SUPABASE_ANON_KEY'),

    // Secret key. Server only. Used for uploads and deletes.
    'service_key' => env('SUPABASE_SERVICE_ROLE_KEY'),

    // One bucket holds every company folder.
    'bucket' => env('SUPABASE_BUCKET', 'kings-enterprises'),

    // The administrator account that lives in Supabase Auth.
    'admin_email' => env('SUPABASE_ADMIN_EMAIL'),

];
