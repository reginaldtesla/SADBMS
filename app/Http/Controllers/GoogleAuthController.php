<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Laravel\Socialite\Facades\Socialite;
use Throwable;

class GoogleAuthController extends Controller
{
    public function redirect(): RedirectResponse
    {
        if (! config('services.google.client_id') || ! config('services.google.client_secret')) {
            return redirect('/login')->withErrors([
                'loginname' => 'Google sign-in is not configured. Add GOOGLE_CLIENT_ID and GOOGLE_CLIENT_SECRET to .env.',
            ]);
        }

        return Socialite::driver('google')->redirect();
    }

    public function callback(): RedirectResponse
    {
        try {
            $googleUser = Socialite::driver('google')->user();
        } catch (Throwable) {
            return redirect('/login')->withErrors([
                'loginname' => 'Google sign-in was cancelled or failed. Try again.',
            ]);
        }

        $email = $googleUser->getEmail();

        if (! $email) {
            return redirect('/login')->withErrors([
                'loginname' => 'Google did not provide an email address.',
            ]);
        }

        $user = User::query()
            ->where('google_id', $googleUser->getId())
            ->orWhere('email', $email)
            ->first();

        if ($user) {
            if ($user->role !== 'personnel') {
                return redirect('/login')->withErrors([
                    'loginname' => 'Google sign-in is only for personnel. Admins must use username and password.',
                ]);
            }

            if (! $user->google_id) {
                $user->update(['google_id' => $googleUser->getId()]);
            }

            return $this->loginPersonnel($user);
        }

        $user = User::create([
            'name' => $this->uniqueUsername($googleUser->getName(), $email),
            'email' => $email,
            'password' => Str::password(32),
            'role' => 'personnel',
            'google_id' => $googleUser->getId(),
            'email_verified_at' => now(),
        ]);

        return $this->loginPersonnel($user, true);
    }

    private function loginPersonnel(User $user, bool $isNew = false): RedirectResponse
    {
        Auth::login($user);
        request()->session()->regenerate();

        $redirect = redirect('/personnelsdashboard');

        if ($isNew) {
            return $redirect->with('status', 'Your personnel account was created with Google.');
        }

        return $redirect;
    }

    private function uniqueUsername(?string $name, string $email): string
    {
        $base = Str::slug($name ?: Str::before($email, '@'), '_');
        $base = $base !== '' ? $base : 'user';
        $base = Str::limit($base, 16, '');

        $candidate = $base;
        $i = 1;

        while (User::where('name', $candidate)->exists()) {
            $suffix = (string) $i++;
            $candidate = Str::limit($base, 20 - strlen($suffix), '').$suffix;
        }

        return $candidate;
    }
}
