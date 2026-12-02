<?php

namespace App\Http\Controllers\Organizer;

use App\Http\Controllers\Controller;
use App\Models\Organizer;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;

class OrganizerAuthController extends Controller
{
    private function guard()
    {
        return Auth::guard('organizer');
    }

    public function showLogin(): View|RedirectResponse
    {
        if ($this->guard()->check()) {
            return redirect()->route('organizer.events.index');
        }

        return view('organizer.login');
    }

    public function login(Request $request): RedirectResponse
    {
        $request->validate([
            'email' => ['required', 'string'],
            'password' => ['required', 'string'],
        ]);

        $email = trim((string) $request->input('email'));
        $password = (string) $request->input('password');

        $organizer = Organizer::query()
            ->where('email', $email)
            ->first();

        $validPassword = false;

        if ($organizer && $organizer->password_hash) {
            $hash = (string) $organizer->password_hash;

            if (
                str_starts_with($hash, '$2y$') ||
                str_starts_with($hash, '$2a$') ||
                str_starts_with($hash, '$argon2')
            ) {
                $validPassword = Hash::check($password, $hash);
            } else {
                $validPassword =
                    hash_equals($hash, md5($password)) ||
                    hash_equals($hash, $password);
            }
        }

        if (!$organizer || !$validPassword) {
            return back()
                ->withInput($request->only('email'))
                ->with('login_error', 'Email or password not correct');
        }

        $this->guard()->login($organizer);
        $request->session()->regenerate();

        return redirect()->route('organizer.events.index');
    }

    public function logout(Request $request): RedirectResponse
    {
        $this->guard()->logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()
            ->route('organizer.login')
            ->header(
                'Cache-Control',
                'no-store, no-cache, must-revalidate, max-age=0'
            );
    }
}