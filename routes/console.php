<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Used by deploy/vercel/start.sh. Vercel can start several containers at once, so only
// one of them may create the tables and seed the demo data; the others wait for it.
Artisan::command('offcut:deploy-setup', function () {
    $postgres = DB::connection()->getDriverName() === 'pgsql';

    if ($postgres) {
        DB::select('select pg_advisory_lock(42)');
    }

    try {
        $this->call('migrate', ['--force' => true]);
        $this->call('db:seed', ['--force' => true]);
    } finally {
        if ($postgres) {
            DB::select('select pg_advisory_unlock(42)');
        }
    }
})->purpose('Create the tables and seed the demo data once, safely from many containers');
