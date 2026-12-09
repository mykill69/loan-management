<?php

namespace App\Http\Controllers;

use App\Models\Borrower;
use App\Models\Loan;
use App\Services\LoanService;
use Illuminate\Http\Request;

class LoanController extends Controller
{
    public function __construct(private LoanService $service)
    {
    }

    public function index(Request $request)
    {
        // Search, filters, sorting and paging happen in the browser (public/js/app.js).
        $loans = Loan::with(['borrower', 'installments'])->latest('start_date')->latest('id')->get();

        return view('loans.index', ['loans' => $loans, 'borrowers' => Borrower::orderBy('full_name')->get(['id', 'full_name'])]);
    }

    public function create(Request $request)
    {
        return view('loans.form', [
            'loan' => new Loan([
                'borrower_id' => $request->borrower_id,
                'rate_period' => 'monthly',
                'start_date' => today(),
                'first_due_date' => today()->addMonthNoOverflow(),
                'status' => 'active',
            ]),
            'borrowers' => Borrower::where('status', 'active')->orderBy('full_name')->get(['id', 'full_name']),
        ]);
    }

    public function store(Request $request)
    {
        $loan = $this->service->create($this->validated($request, true));

        return redirect()->route('loans.show', $loan)->with('success', "Loan {$loan->reference} created and schedule generated.")
            ->with('new_loan', true);
    }

    public function show(Loan $loan)
    {
        $loan->load(['borrower', 'installments', 'payments.allocations.installment', 'payments.recorder', 'logs.user']);

        return view('loans.show', compact('loan'));
    }

    public function edit(Loan $loan)
    {
        return view('loans.form', [
            'loan' => $loan,
            'borrowers' => Borrower::where('status', 'active')->orWhere('id', $loan->borrower_id)->orderBy('full_name')->get(['id', 'full_name']),
            'hasPayments' => $loan->hasActivePayments(),
        ]);
    }

    public function update(Request $request, Loan $loan)
    {
        $data = $this->validated($request, false);
        $hasPayments = $loan->hasActivePayments();

        $termsChanged = $this->service->termsChanged($loan, $data);
        if ($hasPayments && $termsChanged && ! $request->boolean('confirm_terms_change')) {
            return back()->withInput()->withErrors(['confirm_terms_change' => 'This loan has recorded payments. Tick the confirmation box to change its terms.']);
        }
        if ($hasPayments && (int) $data['borrower_id'] !== $loan->borrower_id) {
            return back()->withInput()->withErrors(['borrower_id' => 'The borrower cannot be changed after payments are recorded.']);
        }
        if ($data['status'] === 'cancelled' && $hasPayments) {
            return back()->withInput()->withErrors(['status' => 'A loan with recorded payments cannot be cancelled. Void the payments first.']);
        }

        $this->service->update($loan, $data);

        return redirect()->route('loans.show', $loan)->with('success', 'Loan updated.');
    }

    private function validated(Request $request, bool $creating): array
    {
        $data = $request->validate([
            'borrower_id' => 'required|exists:borrowers,id',
            'principal' => 'required|numeric|min:1|max:9999999999',
            'interest_rate' => 'required|numeric|min:0|max:1000',
            'rate_period' => 'required|in:monthly,annual',
            'term_months' => 'required|integer|min:1|max:600',
            'start_date' => 'required|date',
            'first_due_date' => 'required|date|after_or_equal:start_date',
            'notes' => 'nullable|string|max:2000',
            'status' => $creating ? 'nullable|in:active' : 'required|in:active,cancelled',
        ]);
        $data['status'] = $creating ? 'active' : $data['status'];

        return $data;
    }
}
