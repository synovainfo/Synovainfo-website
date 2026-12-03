<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Support\AuditLogger;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;

class LoginController extends Controller
{
    /** Same message for every failure so attackers can't enumerate emails. */
    private const FAILED = 'The provided credentials do not match our records.';

    public function showLoginForm()
    {
        return view('auth.login');
    }

    /**
     * Handle an authentication attempt.
     * Brute force is limited by the 'throttle:login' route middleware
     * (5 tries / minute per email+IP, 20 / minute per IP).
     */
    public function login(Request $request)
    {
        $credentials = $request->validate([
            'email' => ['required', 'string', 'email', 'max:255'],
            'password' => ['required', 'string', 'max:255'],
        ]);

        $remember = $request->boolean('remember');

        if (Auth::attempt($credentials, $remember)) {
            $user = Auth::user();

            // Only active accounts may sign in. (Checked after the password so
            // it works whatever the column is called; NULL = default active.)
            if ($user->getAttribute('is_active') !== null && ! $user->is_active) {
                Auth::logout();
                $request->session()->invalidate();
                $request->session()->regenerateToken();

                Log::channel(config('logging.default'))->warning('admin.login.inactive', [
                    'user_id' => $user->getAuthIdentifier(),
                    'ip' => $request->ip(),
                ]);

                return back()->withErrors(['email' => self::FAILED])->onlyInput('email');
            }

            $request->session()->regenerate();
            try {
                $user->forceFill(['last_login_at' => now()])->saveQuietly();
            } catch (\Throwable $e) {
                // Column may not exist on older schemas; never block login on it.
            }

            // Upgrade the hash cost transparently if BCRYPT_ROUNDS was raised.
            if (Hash::needsRehash($user->getAuthPassword())) {
                $user->forceFill(['password' => Hash::make($credentials['password'])])->saveQuietly();
            }

            Log::channel(config('logging.default'))->info('admin.login.success', [
                'user_id' => $user->getAuthIdentifier(),
                'ip' => $request->ip(),
            ]);
            AuditLogger::record('LOGIN', 'User', (string) $user->getAuthIdentifier(), [], (string) $user->getAuthIdentifier(), $request);

            return redirect()->intended('/admin');
        }

        Log::channel(config('logging.default'))->warning('admin.login.failed', [
            'email_hash' => hash('sha256', strtolower($credentials['email'])),
            'ip' => $request->ip(),
            'ua' => substr((string) $request->userAgent(), 0, 200),
        ]);

        return back()->withErrors(['email' => self::FAILED])->onlyInput('email');
    }

    public function logout(Request $request)
    {
        $userId = Auth::id();
        AuditLogger::record('LOGOUT', 'User', $userId ? (string) $userId : null, [], $userId ? (string) $userId : null, $request);

        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/login');
    }
}
