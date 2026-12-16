<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * Logout used by the ADMIN panel (normal form post).
 * Customer sign in / sign up / logout now live in Api\Store\AuthController (React storefront).
 */
class AuthController extends Controller
{
    public function logout(Request $request)
    {
        $wasAdmin = Auth::user()?->isAdmin();

        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return $wasAdmin
            ? redirect()->route('admin.login')
            : redirect()->route('store.home');
    }
}
