<?php

namespace App\Http\Controllers\Admin;

use App\Enums\AccountState;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Support\Format;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

class UsersController extends Controller
{
    public function __invoke(Request $request): Response|RedirectResponse
    {
        $input = $request->only(['query', 'state', 'created_from', 'created_to', 'created_timezone']);

        $validator = Validator::make($input, [
            'query' => ['nullable', 'string', 'max:250'],
            'state' => ['nullable', Rule::enum(AccountState::class)],
            'created_from' => ['nullable', 'date_format:Y-m-d'],
            'created_to' => [
                'nullable',
                'date_format:Y-m-d',
                Rule::when($request->filled('created_from'), 'after_or_equal:created_from'),
            ],
            'created_timezone' => ['nullable', 'timezone'],
        ], [], ['created_from' => 'start date', 'created_to' => 'end date']);

        if ($validator->fails()) {
            if ($request->ajax()) {
                return response(implode("\n", $validator->errors()->all()), 422, [
                    'Content-Type' => 'text/plain; charset=UTF-8',
                ]);
            }

            return to_route('admin.users')
                ->withErrors($validator)
                ->withInput(array_filter($input, 'is_string'));
        }

        $filters = $validator->validated();
        $search = $filters['query'] ?? null;
        $state = $filters['state'] ?? null;
        $createdFrom = $filters['created_from'] ?? null;
        $createdTo = $filters['created_to'] ?? null;
        $timezone = $filters['created_timezone'] ?? config('app.timezone');

        $query = User::query();

        if ($search !== null) {
            $pattern = Format::likePattern($search);

            $query->where(function (Builder $matches) use ($search, $pattern) {
                $matches->whereLike('display_name', $pattern)
                    ->orWhereLike('email', $pattern);

                if (ctype_digit($search)) {
                    $matches->orWhereRaw('id::text = ?', [$search]);
                }
            });
        }

        if ($state !== null) {
            $query->where('state', $state);
        }

        if ($createdFrom !== null) {
            $start = CarbonImmutable::parse($createdFrom, $timezone);
            $query->where('created_at', '>=', $start->toIso8601String());
        }

        if ($createdTo !== null) {
            // Include the entire end date by stopping at the start of the following day.
            $end = CarbonImmutable::parse($createdTo, $timezone)->addDay();
            $query->where('created_at', '<', $end->toIso8601String());
        }

        $users = $query->latest('created_at')
            ->orderByDesc('id')
            ->paginate(8)
            ->appends($filters);

        abort_if($users->currentPage() > $users->lastPage(), 404);

        $view = $request->ajax() ? 'admin.partials.users-table' : 'admin.users';

        return response()->view($view, compact('users', 'filters'))
            ->header('Cache-Control', 'no-cache, no-store');
    }
}
