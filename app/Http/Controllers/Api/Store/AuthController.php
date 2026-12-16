<?php

namespace App\Http\Controllers\Api\Store;

use App\Http\Controllers\Controller;
use App\Mail\PasswordResetMail;
use App\Mail\WelcomeMail;
use App\Models\User;
use App\Support\MailSender;
use App\Support\StorePresenter;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password as PasswordRule;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    private const BAD_LOGIN = 'The provided credentials do not match our records.';

    /** Customer sign up (never creates an admin). */
    public function signup(Request $request)
    {
        $validated = $request->validate([
            'fname' => ['required', 'string', 'max:50'],
            'lname' => ['required', 'string', 'max:50'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'confirmed', PasswordRule::min(8)],
            'terms' => ['accepted'],
        ], [
            'terms.accepted' => 'Please accept the Terms and Conditions.',
        ]);

        $user = User::create([
            'name' => $validated['fname'] . ' ' . $validated['lname'],
            'email' => $validated['email'],
            'password' => $validated['password'], // hashed by the model cast
            'is_admin' => false,
        ]);

        Auth::login($user);
        $request->session()->regenerate();

        MailSender::send($user->email, new WelcomeMail($user));

        return response()->json(StorePresenter::bootstrap($request));
    }

    /** Customer sign in — admin accounts are not allowed here. */
    public function signin(Request $request)
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        $user = User::where('email', $credentials['email'])->first();

        if ($user && $user->isAdmin()) {
            throw ValidationException::withMessages(['email' => self::BAD_LOGIN]);
        }

        if (! Auth::attempt($credentials, $request->boolean('remember'))) {
            throw ValidationException::withMessages(['email' => self::BAD_LOGIN]);
        }

        $request->session()->regenerate();

        // where the customer wanted to go before being asked to sign in (e.g. /account/orders)
        $intended = session()->pull('url.intended');
        $path = $intended ? (parse_url($intended, PHP_URL_PATH) ?: '/') : null;
        if ($path && ($query = parse_url($intended, PHP_URL_QUERY))) {
            $path .= '?' . $query;
        }

        return response()->json(StorePresenter::bootstrap($request) + ['intended' => $path]);
    }

    /** Sends the reset email. Always answers the same, so nobody can test which emails exist. */
    public function forgotPassword(Request $request)
    {
        $data = $request->validate(['email' => ['required', 'email']]);

        Password::sendResetLink(['email' => $data['email']], function ($user, $token) {
            if (! $user->isAdmin()) {
                MailSender::send($user->email, new PasswordResetMail($user, $token));
            }

            return Password::RESET_LINK_SENT;
        });

        return response()->json([
            'message' => 'If that email is registered, we have sent a password reset link to it.',
        ]);
    }

    public function resetPassword(Request $request)
    {
        $data = $request->validate([
            'token' => ['required', 'string'],
            'email' => ['required', 'email'],
            'password' => ['required', 'confirmed', PasswordRule::min(8)],
        ]);

        $status = Password::reset(
            $data,
            function ($user, $password) {
                if ($user->isAdmin()) {
                    throw ValidationException::withMessages(['email' => 'This reset link is invalid or has expired.']);
                }

                $user->forceFill(['password' => $password, 'remember_token' => Str::random(60)])->save();

                event(new PasswordReset($user));
            }
        );

        if ($status !== Password::PASSWORD_RESET) {
            throw ValidationException::withMessages(['email' => 'This reset link is invalid or has expired.']);
        }

        return response()->json(['message' => 'Your password has been changed. You can sign in now.']);
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return response()->json(StorePresenter::bootstrap($request));
    }
}
