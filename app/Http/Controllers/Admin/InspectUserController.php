<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\View\View;

class InspectUserController extends Controller
{
    public function __invoke(Request $request, User $user): View
    {
        $listParams = array_filter($request->only(['query', 'state', 'created_from', 'created_to', 'page']), 'is_string');
        $instances = $user->inventory()
            ->with(['currentSnapshot', 'variant.item'])
            ->paginate(12, ['*'], 'inventory_page')
            ->appends($listParams);

        abort_if($instances->currentPage() > $instances->lastPage(), 404);

        return view('admin.inspect-user', compact('user', 'instances', 'listParams'));
    }
}
