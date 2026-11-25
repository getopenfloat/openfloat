<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\InviteUser;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Validator;
use Illuminate\View\View;

class CreateUserController extends Controller
{
    public function create(): View
    {
        return view('admin.create-user');
    }

    public function store(Request $request, InviteUser $invite): Response|RedirectResponse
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
            return response(view('admin.create-user', compact('input'))->withErrors($validator), 422);
        }

        try {
            ['userId' => $userId, 'setupUrl' => $setupUrl] = $invite->create(
                $request->user('admin'), $input['email'], $input['display_name'],
            );
        } catch (UniqueConstraintViolationException $exception) {
            if (! str_contains($exception->getPrevious()->getMessage(), 'user_account_email_key')) {
                throw $exception;
            }

            return response(view('admin.create-user', compact('input'))->withErrors([
                'email' => 'The email has already been taken.',
            ]), 422);
        }

        return to_route('admin.users.setup-link', $userId)
            ->with("password_setup_url.$userId", $setupUrl);
    }

    public function showSetupLink(Request $request, User $user): Response|RedirectResponse
    {
        $setupUrl = $request->session()->pull("password_setup_url.{$user->id}");

        return $setupUrl === null
            ? to_route('admin.users.show', $user)
            : response()->view('admin.user-setup-link', compact('user', 'setupUrl'), 200, ['Cache-Control' => 'no-store']);
    }
}
