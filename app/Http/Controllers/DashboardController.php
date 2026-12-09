<?php

namespace App\Http\Controllers;

use App\Models\Borrower;
use App\Models\Installment;
use App\Models\Loan;
use App\Models\Payment;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    public function __invoke(Request $request)
    {
        $request->validate(['from' => 'nullable|date', 'to' => 'nullable|date|after_or_equal:from']);
        $from = $request->from ? Carbon::parse($request->from) : null;
        $to = $request->to ? Carbon::parse($request->to) : null;

        $range = fn ($q, $col) => $q->when($from, fn ($q) => $q->whereDate($col, '>=', $from))
            ->when($to, fn ($q) => $q->whereDate($col, '<=', $to));

        $loans = Loan::where('status', '!=', 'cancelled');
        $stats = [
            'released' => $range((clone $loans), 'start_date')->sum('principal'),
            'collected' => $range(Payment::valid(), 'payment_date')->sum('amount'),
            'outstanding' => (clone $loans)->where('status', 'active')->sum(DB::raw('total_payable - total_paid')),
            'active' => Loan::where('status', 'active')->count(),
            'borrowers' => Borrower::count(),
            'due_soon' => Installment::onActiveLoans()->unpaid()->whereBetween('due_date', [today(), today()->addDays(7)])->count(),
            'overdue' => Installment::onActiveLoans()->pastDueUnpaid()->count(),
            'overdue_amount' => Installment::onActiveLoans()->pastDueUnpaid()->sum(DB::raw('amount_due - amount_paid')),
        ];

        // Monthly charts: selected range, or the last 12 months.
        $chartTo = ($to ?? today())->copy()->endOfMonth();
        $chartFrom = ($from ?? $chartTo->copy()->subMonths(11))->copy()->startOfMonth();
        $months = [];
        for ($m = $chartFrom->copy(); $m <= $chartTo && count($months) < 36; $m->addMonth()) {
            $months[$m->format('Y-m')] = ['label' => $m->format('M Y'), 'collected' => 0, 'released' => 0];
        }
        Payment::valid()->whereBetween('payment_date', [$chartFrom, $chartTo])
            ->selectRaw("DATE_FORMAT(payment_date, '%Y-%m') ym, SUM(amount) total")->groupBy('ym')->get()
            ->each(function ($r) use (&$months) { if (isset($months[$r->ym])) $months[$r->ym]['collected'] = (float) $r->total; });
        Loan::where('status', '!=', 'cancelled')->whereBetween('start_date', [$chartFrom, $chartTo])
            ->selectRaw("DATE_FORMAT(start_date, '%Y-%m') ym, SUM(principal) total")->groupBy('ym')->get()
            ->each(function ($r) use (&$months) { if (isset($months[$r->ym])) $months[$r->ym]['released'] = (float) $r->total; });

        $statusCounts = [
            'Active' => Loan::filterStatus('active')->count(),
            'Overdue' => Loan::overdue()->count(),
            'Fully Paid' => Loan::where('status', 'fully_paid')->count(),
        ];

        $dueSoon = Installment::with('loan.borrower')->onActiveLoans()->unpaid()
            ->where('due_date', '<=', today()->addDays(7))->orderBy('due_date')->limit(10)->get();
        $recent = Payment::valid()->with(['borrower', 'loan'])->latest('payment_date')->latest('id')->limit(8)->get();

        // Borrowers for the admin-only quick loan form.
        $borrowers = $request->user()->can('admin')
            ? Borrower::where('status', 'active')->orderBy('full_name')->get(['id', 'full_name'])
            : collect();

        return view('dashboard', compact('stats', 'months', 'statusCounts', 'dueSoon', 'recent', 'from', 'to', 'borrowers'));
    }
}
