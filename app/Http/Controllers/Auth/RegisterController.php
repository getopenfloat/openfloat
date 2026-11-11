<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class RegisterController extends Controller
{
    /**
     * Show the user registration form.
     */
    public function showRegistrationForm(): View
    {
        // Render the registration view.
        return view("auth.register");
    }

    /**
     * Handle a new user registration request.
     *
     * This method:
     * - Validates the registration input data.
     * - Creates a new user with a hashed password.
     * - Logs the user in automatically after registration.
     * - Regenerates the session to prevent fixation attacks.
     * - Redirects the user to the landing page with a success message.
     */
    public function register(Request $request)
    {
        if (is_string($request->email)) {
            $request->merge(["email" => strtolower(trim($request->email))]);
        }

        $request->validate([
            "display_name" => "required|string|max:250",
            "email" => "required|email|max:250|unique:user_account",
            "password" => "required|string|min:8|confirmed",
        ]);

        try {
            DB::select("select register_account(?, ?, ?)", [
                $request->email,
                $request->display_name,
                Hash::make($request->password),
            ]);
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages([
                "email" => "The email has already been taken.",
            ]);
        }

        // Attempt login for the newly registered user.
        Auth::attempt($request->only("email", "password"));

        // Regenerate session for security (protection against session fixation).
        $request->session()->regenerate();

        // Redirect to the landing page with a success message.
        return redirect()
            ->route("landing")
            ->withSuccess("You have successfully registered & logged in!");
    }
}
