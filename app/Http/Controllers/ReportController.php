<?php

namespace App\Http\Controllers;

use App\Models\Installment;
use App\Models\Loan;
use App\Models\Payment;

/**
 * All four reports are rendered on one page; tabs, search, filters, sorting and paging run in the
 * browser (public/js/app.js). {type} only chooses the tab that opens first.
 */
class ReportController extends Controller
{
    public const TITLES = [
        'loans' => 'Loan summary',
        'outstanding' => 'Outstanding balances',
        'collections' => 'Collections / payment history',
        'overdue' => 'Overdue installments',
    ];

    public function __invoke(string $type = 'loans')
    {
        $loans = Loan::with(['borrower', 'installments'])->orderBy('start_date')->orderBy('id')->get();

        return view('reports', [
            'type' => $type,
            'titles' => self::TITLES,
            'loans' => $loans,
            'outstanding' => $loans->where('status', 'active')->sortBy('reference')->values(),
            'collections' => Payment::valid()->with(['borrower', 'loan', 'allocations'])->orderBy('payment_date')->orderBy('id')->get(),
            'overdue' => Installment::with('loan.borrower')->onActiveLoans()->pastDueUnpaid()->orderBy('due_date')->get(),
        ]);
    }
}
