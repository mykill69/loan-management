<?php

namespace App\Http\Controllers;

use App\Models\Loan;
use App\Services\LoanCalculator;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;

/** Printable PDF documents for a loan: amortization schedule and the borrower acknowledgement form. */
class LoanDocumentController extends Controller
{
    public function schedule(Loan $loan)
    {
        return $this->pdf('documents.schedule', $loan, "{$loan->reference}-amortization-schedule.pdf");
    }

    public function acknowledgement(Loan $loan)
    {
        return $this->pdf('documents.acknowledgement', $loan, "{$loan->reference}-acknowledgement.pdf");
    }

    private function pdf(string $view, Loan $loan, string $filename)
    {
        $loan->load(['borrower', 'installments']);
        $monthly = $loan->rate_period === 'annual' ? $loan->interest_rate / 12 : (float) $loan->interest_rate;

        // The original agreed schedule (before any prepayment), for the acknowledgement / disclosure.
        $orig = LoanCalculator::schedule($loan->principal, (float) $loan->interest_rate, $loan->rate_period, (int) $loan->term_months, $loan->first_due_date->toDateString());
        $original = [
            'rows' => collect($orig['rows'])->map(fn ($r) => (object) (['due_date' => Carbon::parse($r['due_date']), 'extra_principal' => 0] + $r)),
            'interest' => $orig['total_interest'], 'payable' => $orig['total_payable'],
            'last_due' => Carbon::parse($orig['last_due']),
        ];

        $terms = collect(config('loan.terms'))->map(fn ($t) => strtr($t, [
            ':principal' => money($loan->principal),
            ':release_date' => $loan->start_date->format('F j, Y'),
            ':term' => $loan->term_months,
            ':amortization' => money($loan->monthly_amortization),
            ':first_due' => $loan->first_due_date->format('F j, Y'),
            ':last_due' => $original['last_due']->format('F j, Y'),
            ':rate' => $loan->rate_label.($loan->rate_period === 'annual' ? ' ('.number_format($monthly, 4).'% per month)' : ''),
            ':interest' => money($original['interest']),
            ':total' => money($original['payable']),
        ]));

        $pdf = Pdf::loadView($view, [
            'loan' => $loan,
            'lender' => config('loan.lender'),
            'monthlyRate' => $monthly,
            'effectiveAnnual' => (pow(1 + $monthly / 100, 12) - 1) * 100,
            'terms' => $terms,
            'original' => $original,
        ])->setPaper('a4')->setOption(['isFontSubsettingEnabled' => true]);

        // Page numbers need the final page count, so they are drawn after layout.
        $pdf->render();
        $dompdf = $pdf->getDomPDF();
        $font = $dompdf->getFontMetrics()->getFont('DejaVu Sans');
        $dompdf->getCanvas()->page_text(497, 806, 'Page {PAGE_NUM} of {PAGE_COUNT}', $font, 7, [0.4, 0.45, 0.43]);

        return request()->boolean('download') ? $pdf->download($filename) : $pdf->stream($filename);
    }
}
