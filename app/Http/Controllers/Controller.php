<?php

namespace App\Http\Controllers;

use App\Models\User;

abstract class Controller
{
    protected function authorizeAdmin(): void
    {
        $user = request()->user();

        abort_unless($user && $user->role === User::ROLE_ADMIN, 403, 'Administrator access required.');
    }
}
