<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Borrower;
use App\Support\Money;
use Illuminate\Http\Request;

class BorrowerController extends Controller
{
    public function index(Request $request)
    {
        // Search, filters, sorting and paging happen in the browser (public/js/app.js).
        $borrowers = Borrower::query()
            ->withCount('loans')
            ->withCount(['loans as active_loans_count' => fn ($q) => $q->where('status', 'active')])
            ->withSum(['loans as payable_sum' => fn ($q) => $q->where('status', '!=', 'cancelled')], 'total_payable')
            ->withSum(['loans as paid_sum' => fn ($q) => $q->where('status', '!=', 'cancelled')], 'total_paid')
            ->orderBy('full_name')
            ->get();

        return view('borrowers.index', compact('borrowers'));
    }

    public function create()
    {
        return view('borrowers.form', ['borrower' => new Borrower(['registered_at' => today(), 'status' => 'active'])]);
    }

    public function store(Request $request)
    {
        $borrower = Borrower::create($this->validated($request));
        ActivityLog::record('borrower.created', $borrower, "Borrower {$borrower->full_name} registered");

        return redirect()->route('borrowers.show', $borrower)->with('success', 'Borrower saved.');
    }

    public function show(Borrower $borrower)
    {
        $borrower->load(['loans.installments', 'payments.loan']);
        $loans = $borrower->loans->where('status', '!=', 'cancelled');
        $totals = [
            'paid' => Money::dec($loans->sum(fn ($l) => Money::cents($l->total_paid))),
            'outstanding' => Money::dec($loans->sum(fn ($l) => Money::cents($l->outstanding))),
        ];

        return view('borrowers.show', compact('borrower', 'totals'));
    }

    public function edit(Borrower $borrower)
    {
        return view('borrowers.form', compact('borrower'));
    }

    public function update(Request $request, Borrower $borrower)
    {
        $borrower->update($this->validated($request));
        ActivityLog::record('borrower.updated', $borrower, "Borrower {$borrower->full_name} updated", $borrower->getChanges());

        return redirect()->route('borrowers.show', $borrower)->with('success', 'Borrower updated.');
    }

    private function validated(Request $request): array
    {
        return $request->validate([
            'full_name' => 'required|string|max:255',
            'contact_number' => 'required|string|max:50',
            'address' => 'required|string|max:255',
            'email' => 'nullable|email|max:255',
            'registered_at' => 'required|date',
            'status' => 'required|in:active,inactive',
            'notes' => 'nullable|string|max:2000',
        ]);
    }
}
