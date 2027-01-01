<?php

use App\Models\User;
use Illuminate\Support\Facades\Artisan;

Artisan::command('events:admin {email}', function () {
    $user = User::where('email', $this->argument('email'))->firstOrFail();
    $user->is_admin = true;
    $user->save();
    $this->info('Administrator access granted. Refresh the dashboard.');
})->purpose('Promote a registered user to event administrator');