<?php

namespace App\Http\Controllers;

use App\Models\Installment;
use Carbon\Carbon;
use Illuminate\Http\Request;

class CalendarController extends Controller
{
    public function __invoke(Request $request)
    {
        $month = rescue(fn () => Carbon::createFromFormat('Y-m', $request->input('month', today()->format('Y-m')))->startOfMonth(),
            today()->startOfMonth(), false);
        $gridStart = $month->copy()->startOfWeek(Carbon::SUNDAY);
        $gridEnd = $month->copy()->endOfMonth()->endOfWeek(Carbon::SATURDAY);

        // Straight from the generated schedules; cancelled loans are excluded.
        $byDay = Installment::with('loan.borrower')
            ->whereHas('loan', fn ($q) => $q->where('status', '!=', 'cancelled'))
            ->whereBetween('due_date', [$gridStart->toDateString(), $gridEnd->toDateString()])
            ->orderBy('due_date')->get()
            ->groupBy(fn ($i) => $i->due_date->toDateString());

        $overdue = Installment::with('loan.borrower')->onActiveLoans()->pastDueUnpaid()->orderBy('due_date')->get();
        $upcoming = Installment::with('loan.borrower')->onActiveLoans()->unpaid()
            ->whereBetween('due_date', [today(), today()->addDays(30)])->orderBy('due_date')->get();

        return view('calendar', compact('month', 'gridStart', 'gridEnd', 'byDay', 'overdue', 'upcoming'));
    }
}
