<?php

namespace App\Services;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

class AuthService
{
    /**
     * Register a new customer account and authenticate the session.
     *
     * @param  array{name: string, email: string, phone: string, address?: ?string, password: string}  $data
     */
    public function registerCustomer(array $data): User
    {
        $user = User::query()->create([
            'name' => $data['name'],
            'email' => strtolower(trim($data['email'])),
            'phone' => trim($data['phone']),
            'address' => $data['address'] ?? null,
            'password' => $data['password'],
            'role' => UserRole::Customer,
            'is_active' => true,
        ]);

        Auth::login($user);

        return $user;
    }

    /**
     * Authenticate an active user by email and password.
     *
     * @throws ValidationException
     */
    public function login(string $email, string $password, bool $remember = false): User
    {
        $credentials = [
            'email' => strtolower(trim($email)),
            'password' => $password,
        ];

        if (! Auth::attempt($credentials, $remember)) {
            throw ValidationException::withMessages([
                'email' => 'Email atau kata sandi tidak sesuai.',
            ]);
        }

        /** @var User $user */
        $user = Auth::user();

        if (! $user->is_active) {
            Auth::logout();

            throw ValidationException::withMessages([
                'email' => 'Akun Anda sedang dinonaktifkan. Silakan hubungi admin.',
            ]);
        }

        return $user;
    }

    /**
     * Log out the current user and invalidate the session.
     */
    public function logout(Request $request): void
    {
        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();
    }
}
