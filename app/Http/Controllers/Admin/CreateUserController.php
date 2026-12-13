<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\SendInviteUser;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\View\View;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;

class CreateUserController extends Controller
{
    public function create(): View
    {
        return view('admin.create-user');
    }

    public function store(Request $request, SendInviteUser $invite): RedirectResponse
    {
        $input = $request->only('email', 'display_name');
        if (is_string($input['email'] ?? null)) {
            $input['email'] = strtolower(trim($input['email']));
        }

        $validator = Validator::make($input, [
            'display_name' => ['required', 'string', 'max:250'],
            'email' => ['required', 'email', 'max:250', 'unique:user_account,email'],
        ]);

        if ($validator->fails()) {
            return to_route('admin.users.create')->withErrors($validator)->withInput($input);
        }

        try {
            $userId = $invite->invite($request->user('admin'), new User($validator->validated()));
        } catch (UniqueConstraintViolationException $exception) {
            if (! str_contains($exception->getPrevious()?->getMessage() ?? '', 'user_account_email_key')) {
                throw $exception;
            }

            return to_route('admin.users.create')->withErrors([
                'email' => 'The email has already been taken.',
            ])->withInput($input);
        } catch (TransportExceptionInterface $exception) {
            report($exception);

            return to_route('admin.users.create')->withErrors([
                'email' => 'The password setup email could not be sent. Please try again.',
            ])->withInput($input);
        }

        return to_route('admin.users.show', $userId)
            ->withSuccess('User created. Password setup email sent.');
    }

    public function reinvite(Request $request, User $user, SendInviteUser $invite): RedirectResponse
    {
        $response = to_route('admin.users.show', $user);

        try {
            $userId = $invite->invite($request->user('admin'), $user);
        } catch (TransportExceptionInterface $exception) {
            report($exception);

            return $response->withErrors(['account' => 'The password setup email could not be sent. Please try again.']);
        }

        return $userId !== null
            ? $response->withSuccess('New password setup email sent.')
            : $response->withErrors(['account' => 'Only expired invitations can be sent again.']);
    }
}
