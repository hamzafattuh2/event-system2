<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\Hash;

class AuthService {
    public function registerUser(array $data) {
        $user = User::create([
            'name' => $data['name'],
            'email' => $data['email'],
            'password' => Hash::make($data['password']),
        ]);
        return ['user' => $user->refresh(), 'token' => $user->createToken('auth_token')->plainTextToken];
    }

    public function loginUser(array $data) {
        $user = User::where('email', $data['email'])->first();
        if (!$user || !Hash::check($data['password'], $user->password)) {
            return null;
        }
        return ['user' => $user, 'token' => $user->createToken('auth_token')->plainTextToken];
    }


     /**
     *
     *
     * @param User
     * @return void
     */
    public function logoutUser(User $user): void
    {
        $user->tokens()->delete();
    }
}