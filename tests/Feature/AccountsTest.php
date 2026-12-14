<?php

use App\Models\Faculty;
use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;

it('lets guests choose their faculty and enter their major on registration', function () {
    Faculty::factory()->create(['name' => 'School of Design']);

    $this->get('/register')->assertOk()
        ->assertSee('School of Design')
        ->assertSee('name="major"', false);
});
