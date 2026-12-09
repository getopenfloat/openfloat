<?php

namespace App\Http\Controllers\Admin;

use App\Enums\AccountState;
use App\Enums\ActionKind;
use App\Http\Controllers\Controller;
use App\Models\ModerationAction;
use App\Models\SellerRating;
use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class InspectUserController extends Controller
{
    private const LIST_PARAMS = ['query', 'state', 'created_from', 'created_to', 'page'];

    public function show(Request $request, User $user): View
    {
        return $this->render($request, $user, editing: false);
    }

    public function edit(Request $request, User $user): View|RedirectResponse
    {
        if ($user->state === AccountState::Closed) {
            return to_route('admin.users.show', $this->inspectParams($request, $user));
        }

        if ($request->ajax() && $request->query('fragment') !== 'inventory') {
            return view('admin.partials.user-edit-form', [
                'user' => $user,
                'params' => $this->inspectParams($request, $user),
            ]);
        }

        return $this->render($request, $user, editing: true);
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        $params = $this->inspectParams($request, $user);
        $adminId = $request->user('admin')->id;

        $input = $request->isJson() ? $request->json()->all() : $request->request->all();
        if (is_string($input['email'] ?? null)) {
            $input['email'] = strtolower(trim($input['email']));
        }

        try {
            $data = Validator::make($input, [
                'display_name' => ['required_without:email', 'filled', 'string', 'max:250'],
                'email' => ['required_without:display_name', 'filled', 'email', 'max:250', Rule::unique('user_account')->ignore($user)],
                'reason' => ['required', 'string'],
            ])->validate();

            DB::transaction(function () use ($user, $data, $adminId) {
                $account = User::query()->lockForUpdate()->findOrFail($user->id);

                if ($account->state === AccountState::Closed) {
                    throw ValidationException::withMessages(['account' => 'Closed accounts cannot be edited.']);
                }

                $account->fill(Arr::only($data, ['display_name', 'email']));
                if ($account->state === AccountState::Invited && $account->isDirty('email')) {
                    throw ValidationException::withMessages(['email' => 'Cancel this invitation and send a new one to change the email address.']);
                }

                if ($account->isDirty()) {
                    $account->save();
                    $this->recordAction($account, $adminId, ActionKind::EditUser, $data['reason']);
                }
            });
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages(['email' => 'The email has already been taken.'])
                ->redirectTo(route('admin.users.edit', $params));
        } catch (ValidationException $exception) {
            $route = isset($exception->errors()['account']) ? 'admin.users.show' : 'admin.users.edit';

            throw $exception->redirectTo(route($route, $params));
        }

        return to_route('admin.users.show', $params)->withSuccess('Account updated.');
    }

    public function block(Request $request, User $user): RedirectResponse
    {
        return $this->transition($request, $user, AccountState::Blocked);
    }

    public function unblock(Request $request, User $user): RedirectResponse
    {
        return $this->transition($request, $user, AccountState::Active);
    }

    public function close(Request $request, User $user): RedirectResponse
    {
        return $this->transition($request, $user, AccountState::Closed);
    }

    public function cancelInvitation(Request $request, User $user): RedirectResponse
    {
        return $this->transition($request, $user, AccountState::Closed, cancellingInvite: true);
    }

    private function transition(Request $request, User $user, AccountState $target, bool $cancellingInvite = false): RedirectResponse
    {
        $params = $this->inspectParams($request, $user);
        $adminId = $request->user('admin')->id;
        $input = $request->isJson() ? $request->json()->all() : $request->request->all();

        try {
            $data = Validator::make($input, ['reason' => ['required', 'string']])->validate();

            DB::transaction(function () use ($user, $target, $adminId, $data, $cancellingInvite) {
                $account = User::query()->lockForUpdate()->findOrFail($user->id);
                $invited = $account->state === AccountState::Invited;

                if ($account->state === AccountState::Closed || $account->state === $target
                    || $invited !== $cancellingInvite) {
                    throw ValidationException::withMessages(['account' => 'This state change is unavailable for the current account state.']);
                }

                if ($target === AccountState::Closed) {
                    DB::select('select close_account(?)', [$account->id]);
                    $this->recordAction($account, $adminId, ActionKind::CloseUser, $data['reason']);

                    return;
                }

                DB::select('select set_account_blocked(?, ?, ?, ?)', [
                    $adminId,
                    $account->id,
                    $target === AccountState::Blocked,
                    $data['reason'],
                ]);
            });
        } catch (ValidationException $exception) {
            $route = $user->fresh()?->state === AccountState::Closed ? 'admin.users.show' : 'admin.users.edit';

            throw $exception->redirectTo(route($route, $params));
        }

        return $target === AccountState::Closed
            ? to_route('admin.users')->withSuccess($cancellingInvite ? 'Invitation cancelled.' : 'Account closed.')
            : to_route('admin.users.show', $params)->withSuccess('Account state updated.');
    }

    private function recordAction(User $user, int $adminId, ActionKind $kind, string $reason): void
    {
        $user->moderationActions()->save((new ModerationAction)->forceFill([
            'administrator_id' => $adminId,
            'kind' => $kind,
            'reason' => $reason,
        ]));
    }

    private function render(Request $request, User $user, bool $editing): View
    {
        $params = $this->inspectParams($request, $user);
        $listParams = Arr::only($params, self::LIST_PARAMS);
        $instances = $user->inventory()
            ->with(['currentSnapshot', 'variant.item'])
            ->paginate(12, ['*'], 'inventory_page')
            ->appends($listParams);

        abort_if($instances->currentPage() > $instances->lastPage(), 404);

        if ($request->ajax()) {
            return view('admin.partials.user-inventory', compact('instances'));
        }

        $averageRating = SellerRating::query()
            ->whereRelation('purchase.listing.seller', 'user_account.id', $user->id)
            ->avg('score');

        return view('admin.inspect-user', compact('user', 'instances', 'listParams', 'params', 'editing', 'averageRating'));
    }

    private function inspectParams(Request $request, User $user): array
    {
        return [
            'user' => $user,
            ...array_filter(Arr::only($request->query(), [...self::LIST_PARAMS, 'inventory_page']), 'is_string'),
        ];
    }
}
