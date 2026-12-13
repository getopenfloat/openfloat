<?php

namespace App\Http\Controllers;

use App\Models\User;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

// Credit history (every credit_movement), its PDF statement and test top-ups.
class CreditController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        $credit = $user->credit();
        $movements = $user->creditMovements()
            ->with('purchase.listing.snapshot')
            ->orderByDesc('created_at')->orderByDesc('id')
            ->paginate(20);

        abort_if($movements->currentPage() > $movements->lastPage(), 404);

        return view('pages.account-credit', compact('credit', 'movements'));
    }

    public function store(Request $request): RedirectResponse
    {
        Gate::authorize('activeAccount', User::class);
        $data = $request->validate([
            'amount' => ['required', 'numeric', 'decimal:0,2', 'min:0.01', 'max:10000'],
        ]);

        // The movement_guard trigger checks the account again in the database.
        try {
            DB::transaction(fn () => DB::select('SELECT top_up_credit(?, ?)', [$request->user()->id, $data['amount']]));
        } catch (QueryException $e) {
            return back()->withErrors(['amount' => $this->databaseRule($e)]);
        }

        return redirect()->route('account.credit')->withSuccess("{$data['amount']} credits were added to your balance.");
    }

    // The whole credit history as a PDF, oldest first, so the balance column adds up row by row.
    // "For tax purposes", even though it's all test credit.
    public function statement(Request $request): Response
    {
        $user = $request->user();
        $movements = $user->creditMovements()
            ->with('purchase.listing.snapshot')
            ->orderBy('created_at')
            ->get();

        // dompdf is memory hungry
        ini_set('memory_limit', '256M');

        return Pdf::loadView('pdf.credit-statement', compact('user', 'movements'))
            ->setOption('isFontSubsettingEnabled', true)
            ->stream('openfloat-statement-'.now()->format('Y-m-d').'.pdf');
    }
}
