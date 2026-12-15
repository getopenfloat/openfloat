<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Services\RegistrationLinks;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;

class RegisterController extends Controller
{
    public function showRegistrationForm(Request $request, RegistrationLinks $links): View
    {
        $pending = $links->pending($request->session()->get('registration_token'));

        return view('auth.register', [
            'displayName' => $pending['display_name'] ?? null,
            'email' => $pending['email'] ?? null,
        ]);
    }

    public function register(Request $request, RegistrationLinks $links): RedirectResponse
    {
        if (is_string($request->email)) {
            $request->merge(['email' => strtolower(trim($request->email))]);
        }

        $data = $request->validate([
            'display_name' => 'required|string|max:250',
            'email' => 'required|email|max:250|unique:user_account',
            'password' => 'required|string|min:8|confirmed',
        ]);

        return $this->issueLink($request, $links, [
            'display_name' => $data['display_name'],
            'email' => $data['email'],
            'password_hash' => Hash::make($data['password']),
        ]);
    }

    public function showVerificationForm(Request $request, RegistrationLinks $links): View|RedirectResponse
    {
        $pending = $links->pending($request->session()->get('registration_token'));
        if (! $pending) {
            return to_route('register');
        }

        return view('auth.verify-email', [
            'email' => $pending['email'],
            'resendAfter' => $links->remainingSeconds($pending['email']),
        ]);
    }

    public function resend(Request $request, RegistrationLinks $links): RedirectResponse
    {
        $pending = $links->pending($request->session()->get('registration_token'));
        if (! $pending) {
            return to_route('register');
        }

        return $this->issueLink($request, $links, $pending);
    }

    private function issueLink(Request $request, RegistrationLinks $links, array $registration): RedirectResponse
    {
        $previousToken = $request->session()->get('registration_token');
        try {
            $token = $links->send($registration, $previousToken);
        } catch (TransportExceptionInterface $exception) {
            report($exception);

            return $this->sendError($request, 'We couldn’t send your verification link. Please try again.');
        }

        if ($token === null) {
            $seconds = max(1, $links->remainingSeconds($registration['email']));
            $unit = $seconds === 1 ? 'second' : 'seconds';

            return $this->sendError($request, "Please wait {$seconds} {$unit} before requesting another link.");
        }

        $request->session()->put('registration_token', $token);

        return to_route('verification.notice')->withSuccess('Verification link sent.');
    }

    // This method is used to send an error response based on the request route. If the request is for resending the verification link, it redirects to the verification notice route with an error message. Otherwise, it redirects back to the registration form with input values and an error message.
    private function sendError(Request $request, string $message): RedirectResponse
    {
        if ($request->routeIs('verification.resend')) {
            return to_route('verification.notice')->withErrors(['email' => $message]);
        }

        return back()->withInput($request->only('display_name', 'email'))->withErrors(['email' => $message]);
    }

    public function verify(Request $request, RegistrationLinks $links, string $token): View|Response|RedirectResponse
    {
        $pending = null;
        if ($request->hasValidRelativeSignature()) {
            // Email scanners may open the link. Only a confirmed POST consumes it.
            $pending = $request->isMethod('post') ? $links->consume($token) : $links->pending($token);
        }

        if (! $pending) {
            return response()->view('auth.invalid-registration-link', [
                'canResend' => $links->pending($request->session()->get('registration_token')) !== null,
            ], Response::HTTP_GONE, ['Cache-Control' => 'no-store']);
        }

        if (! $request->isMethod('post')) {
            return view('auth.confirm-registration', [
                'email' => $pending['email'],
                'displayName' => $pending['display_name'],
            ]);
        }

        if ($request->session()->get('registration_token') === $token) {
            $request->session()->forget('registration_token');
        }

        try {
            $created = DB::selectOne('select register_account(?, ?, ?) as id', [
                $pending['email'], $pending['display_name'], $pending['password_hash'],
            ]);
        } catch (UniqueConstraintViolationException $exception) {
            // Another registration or invitation may have claimed this email while we waited.
            if (! str_contains($exception->getPrevious()?->getMessage() ?? '', 'user_account_email_key')) {
                throw $exception;
            }

            return to_route('register')->withErrors(['email' => 'The email has already been taken.']);
        }

        Auth::loginUsingId($created->id);
        $request->session()->regenerate();

        return redirect()
            ->intended(route('market'))
            ->withSuccess('You have successfully registered & logged in!');
    }
}
