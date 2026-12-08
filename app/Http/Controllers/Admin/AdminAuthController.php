<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AdminAuthController extends Controller
{
    public function login()
    {
        // Already signed in: no reason to show the login form again, go to the quotation form.
        if (Auth::check()) {
            return redirect()->route('admin.quotations.create');
        }

        return view('admin/auth/login');
    }

    public function submitLogin(Request $request)
    {
        // Validation
        $credentials = $request->validate([
            'email' => [
                'required',
                'email'
            ],
            'password' => [
                'required'
            ],
        ]);

        if (Auth::attempt($credentials, $request->boolean('remember'))) {

            $request->session()->regenerate();

            return redirect()->route('admin.quotations.create')
                ->with('success', 'Login Successfully');
        }

        // Failed Login
        return back()
            ->withErrors([
                'email' => 'Invalid email or password.',
            ])
            ->withInput($request->only('email'));
    }

    public function logout(Request $request)
    {
        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}
