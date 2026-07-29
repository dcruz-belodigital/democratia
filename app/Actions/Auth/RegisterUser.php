<?php

declare(strict_types=1);

namespace App\Actions\Auth;

use App\Models\User;
use Illuminate\Auth\Events\Registered;
use Illuminate\Support\Facades\DB;

class RegisterUser
{
    /**
     * @param  array{name: string, email: string, password: string}  $attributes
     */
    public function handle(array $attributes, ?string $locale = null): User
    {
        $user = DB::transaction(fn (): User => User::create([
            'name' => $attributes['name'],
            'email' => $attributes['email'],
            'password' => $attributes['password'],
            'locale' => $locale,
        ]));

        // Triggers Laravel's listener that emails the verification link.
        event(new Registered($user));

        return $user;
    }
}
