<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class AuthController extends Controller
{
    public function showLogin(): View|RedirectResponse
    {
        if (Auth::check()) {
            return $this->redirectByRole(Auth::user());
        }

        return view('auth.login');
    }

    public function login(LoginRequest $request): RedirectResponse
    {
        $credentials = [
            'identity_number' => trim($request->validated('identity_number')),
            'password' => $request->validated('password'),
        ];

        $user = User::query()
            ->where('identity_number', $credentials['identity_number'])
            ->first();

        if ($user && (! $user->is_active || $user->archived_at !== null)) {
            return back()
                ->withInput($request->only('identity_number'))
                ->withErrors([
                    'identity_number' => 'Akun Anda tidak aktif. Silakan konfirmasi kepada Admin toko.',
                ]);
        }

        if (! Auth::attempt($credentials, $request->boolean('remember'))) {
            return back()
                ->withInput($request->only('identity_number'))
                ->withErrors([
                    'identity_number' => 'Nomor identitas atau password tidak sesuai.',
                ]);
        }

        $request->session()->regenerate();

        return $this->redirectByRole(Auth::user())
            ->with('success', 'Berhasil masuk ke Absensi Mini.');
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()
            ->route('login')
            ->with('success', 'Anda telah keluar dari sistem.');
    }

    private function redirectByRole(User $user): RedirectResponse
    {
        return $user->isAdmin()
            ? redirect()->intended(route('admin.dashboard'))
            : redirect()->intended(route('member.beranda'));
    }
}
