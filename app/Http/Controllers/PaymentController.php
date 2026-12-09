<?php

namespace App\Http\Controllers;

use App\Models\Borrower;
use App\Models\Loan;
use App\Models\Payment;
use App\Services\LoanService;
use Illuminate\Http\Request;

class PaymentController extends Controller
{
    public function __construct(private LoanService $service)
    {
    }

    public function index(Request $request)
    {
        // Search, filters, sorting, paging and totals happen in the browser (public/js/app.js).
        $payments = Payment::with(['borrower', 'loan', 'allocations'])->latest('payment_date')->latest('id')->get();

        return view('payments.index', [
            'payments' => $payments,
            'borrowers' => Borrower::orderBy('full_name')->get(['id', 'full_name']),
        ]);
    }

    public function create(Request $request)
    {
        // Opened from a loan page: lock the form to that loan.
        if ($request->filled('loan_id')) {
            $loan = Loan::with(['borrower:id,full_name', 'installments'])->findOrFail($request->loan_id);
            if ($loan->status !== 'active') {
                return redirect()->route('loans.show', $loan)->withErrors(['loan_id' => 'Payments can only be recorded on active loans.']);
            }

            return view('payments.create', ['loan' => $loan, 'loans' => collect(), 'selected' => $loan->id]);
        }

        $loans = Loan::with('borrower:id,full_name')->where('status', 'active')->orderBy('reference')->get();

        return view('payments.create', ['loan' => null, 'loans' => $loans, 'selected' => null]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'loan_id' => 'required|exists:loans,id',
            'payment_date' => 'required|date|before_or_equal:today',
            'amount' => 'required|numeric|min:0.01|max:9999999999',
            'method' => 'required|in:' . implode(',', array_keys(Payment::METHODS)),
            'reference_no' => 'nullable|string|max:100',
            'remarks' => 'nullable|string|max:255',
        ]);
        $loan = Loan::findOrFail($data['loan_id']);
        unset($data['loan_id']);
        $payment = $this->service->recordPayment($loan, $data);

        return redirect()->route('payments.show', $payment)->with('success', "Payment {$payment->receipt_no} recorded.");
    }

    public function show(Payment $payment)
    {
        $payment->load(['borrower', 'loan', 'allocations.installment', 'recorder', 'voider']);

        return view('payments.receipt', compact('payment'));
    }

    public function void(Request $request, Payment $payment)
    {
        $data = $request->validate(['reason' => 'required|string|min:5|max:255']);
        $this->service->voidPayment($payment, $data['reason']);

        return redirect()->route('payments.show', $payment)->with('success', "Payment {$payment->receipt_no} voided. Balances recalculated.");
    }
}
