<?php

namespace Database\Seeders;

use App\Models\Borrower;
use App\Models\User;
use App\Services\LoanService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(LoanService $service)
    {
        $admin = User::create(['name' => 'Administrator', 'email' => 'admin@example.com', 'password' => Hash::make('password'), 'role' => 'admin']);
        User::create(['name' => 'Staff User', 'email' => 'staff@example.com', 'password' => Hash::make('password'), 'role' => 'staff']);

        if (! $this->command->confirm('Add demo borrowers, loans and payments?', true)) {
            return;
        }
        Auth::login($admin);

        $people = [
            ['Maria Santos', '0917 123 4567', 'Brgy. Poblacion, Kabankalan City'],
            ['Jose Dela Cruz', '0918 222 3344', 'Purok 3, Ilog, Negros Occidental'],
            ['Ana Reyes', '0927 555 1212', 'Hinoba-an, Negros Occidental'],
            ['Pedro Gonzales', '0939 876 5432', 'Brgy. Tagukon, Kabankalan City'],
            ['Liza Villanueva', '0905 111 2233', 'Sipalay City, Negros Occidental'],
        ];
        $borrowers = collect($people)->map(fn ($p, $i) => Borrower::create([
            'full_name' => $p[0], 'contact_number' => $p[1], 'address' => $p[2],
            'registered_at' => now()->subMonths(10 - $i), 'status' => 'active',
        ]));

        // [borrower, principal, rate, period, months, started months ago, installments paid in full, extra partial]
        $plans = [
            [0, 50000, 2, 'monthly', 12, 8, 8, 0],
            [1, 20000, 24, 'annual', 6, 7, 6, 0],      // fully paid
            [2, 30000, 1.5, 'monthly', 12, 5, 3, 500], // overdue with partial
            [3, 15000, 3, 'monthly', 6, 2, 1, 0],      // overdue
            [4, 100000, 18, 'annual', 24, 1, 0, 0],    // due soon
            [0, 10000, 0, 'monthly', 5, 11, 5, 0],     // previous loan, fully paid, zero interest
        ];
        foreach ($plans as [$b, $principal, $rate, $period, $months, $ago, $paidCount, $partial]) {
            $start = now()->subMonths($ago)->startOfDay();
            $loan = $service->create([
                'borrower_id' => $borrowers[$b]->id, 'principal' => $principal, 'interest_rate' => $rate, 'rate_period' => $period,
                'term_months' => $months, 'start_date' => $start->toDateString(),
                'first_due_date' => $start->copy()->addMonthNoOverflow()->toDateString(), 'status' => 'active', 'notes' => null,
            ]);
            foreach ($loan->installments()->limit($paidCount)->get() as $k => $inst) {
                $service->recordPayment($loan, [
                    'payment_date' => $inst->due_date->copy()->subDays($k % 3)->toDateString(), 'amount' => $inst->amount_due,
                    'method' => ['cash', 'bank_transfer', 'cash', 'other'][$k % 4], 'reference_no' => null, 'remarks' => null,
                ]);
            }
            if ($partial) {
                $service->recordPayment($loan, ['payment_date' => now()->subDays(20)->toDateString(), 'amount' => $partial,
                    'method' => 'cash', 'reference_no' => null, 'remarks' => 'Partial payment']);
            }
        }
        Auth::logout();
    }
}
