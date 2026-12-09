<?php

namespace Tests\Feature;

use App\Models\Borrower;
use App\Models\Loan;
use App\Models\Payment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LoanFlowTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private Borrower $borrower;

    protected function setUp(): void
    {
        parent::setUp();
        $this->admin = User::create(['name' => 'Admin', 'email' => 'a@x.test', 'password' => bcrypt('password'), 'role' => 'admin']);
        $this->borrower = Borrower::create(['full_name' => 'Juan Test', 'contact_number' => '1', 'address' => 'X', 'registered_at' => '2025-01-01', 'status' => 'active']);
    }

    private function makeLoan(array $over = []): Loan
    {
        $this->actingAs($this->admin)->post('/loans', $over + [
            'borrower_id' => $this->borrower->id, 'principal' => 10000, 'interest_rate' => 1, 'rate_period' => 'monthly',
            'term_months' => 12, 'start_date' => now()->subMonths(3)->toDateString(), 'first_due_date' => now()->subMonths(2)->toDateString(),
        ])->assertSessionHasNoErrors();

        return Loan::latest('id')->first();
    }

    private function pay(Loan $loan, $amount, array $over = [])
    {
        return $this->actingAs($this->admin)->post('/payments', $over + [
            'loan_id' => $loan->id, 'payment_date' => now()->toDateString(), 'amount' => $amount, 'method' => 'cash',
        ]);
    }

    public function test_creating_loan_generates_schedule_and_history()
    {
        $loan = $this->makeLoan();
        $this->assertSame('888.49', $loan->monthly_amortization);
        $this->assertCount(12, $loan->installments);
        $this->assertSame('overdue', $loan->display_status); // two past-due unpaid installments
        $this->assertDatabaseHas('activity_logs', ['action' => 'loan.created', 'subject_id' => $loan->id]);
    }

    public function test_partial_payment_goes_to_interest_first_then_principal_oldest_first()
    {
        $loan = $this->makeLoan();
        $this->pay($loan, 1000)->assertSessionHasNoErrors();

        $i = $loan->installments()->get();
        $this->assertSame('888.49', $i[0]->amount_paid);
        $this->assertSame('paid', $i[0]->status);
        $this->assertSame('111.51', $i[1]->amount_paid);
        $this->assertSame($i[1]->interest_due, $i[1]->interest_paid); // interest covered first
        $this->assertSame('overdue', $i[1]->status); // partially paid but past due
        $this->assertSame('1000.00', $loan->fresh()->total_paid);
    }

    public function test_overpayment_is_rejected_with_message()
    {
        $loan = $this->makeLoan();
        $this->pay($loan, 999999)->assertSessionHasErrors('amount');
        $this->assertSame(0, Payment::count());
    }

    public function test_paying_everything_marks_loan_fully_paid()
    {
        $loan = $this->makeLoan();
        $this->pay($loan, $loan->total_payable)->assertSessionHasNoErrors();
        $this->assertSame('fully_paid', $loan->fresh()->status);
        $this->assertSame('0.00', $loan->fresh()->outstanding);
        $this->pay($loan, 1)->assertSessionHasErrors('loan_id');
    }

    public function test_void_keeps_record_and_reverses_balances()
    {
        $loan = $this->makeLoan();
        $this->pay($loan, 500);
        $this->pay($loan, 700);
        $first = Payment::orderBy('id')->first();

        $this->actingAs($this->admin)->post("/payments/{$first->id}/void", ['reason' => 'Wrong amount entered'])->assertSessionHasNoErrors();

        $this->assertNotNull($first->fresh()->voided_at);
        $this->assertSame('700.00', $loan->fresh()->total_paid);
        $this->assertSame('700.00', $loan->installments()->first()->amount_paid); // re-applied oldest-first
        $this->assertSame(2, Payment::count());
        $this->assertDatabaseHas('activity_logs', ['action' => 'payment.voided']);
    }

    public function test_changing_terms_with_payments_requires_confirmation_and_is_audited()
    {
        $loan = $this->makeLoan();
        $this->pay($loan, 1000);
        $data = ['borrower_id' => $this->borrower->id, 'principal' => 12000, 'interest_rate' => 1, 'rate_period' => 'monthly', 'term_months' => 12,
            'start_date' => $loan->start_date->toDateString(), 'first_due_date' => $loan->first_due_date->toDateString(), 'status' => 'active'];

        $this->actingAs($this->admin)->put("/loans/{$loan->id}", $data)->assertSessionHasErrors('confirm_terms_change');
        $this->assertSame('10000.00', $loan->fresh()->principal);

        $this->actingAs($this->admin)->put("/loans/{$loan->id}", $data + ['confirm_terms_change' => 1])->assertSessionHasNoErrors();
        $loan->refresh();
        $this->assertSame('12000.00', $loan->principal);
        $this->assertSame('1000.00', $loan->total_paid); // payments preserved and re-applied
        $this->assertSame('1000.00', Payment::first()->amount);
        $log = $loan->logs()->where('action', 'loan.terms_changed')->first();
        $this->assertSame(['from' => '10000.00', 'to' => '12000.00'], $log->changes['principal']);
    }

    public function test_staff_can_record_payments_but_not_manage_loans()
    {
        $loan = $this->makeLoan();
        $staff = User::create(['name' => 'S', 'email' => 's@x.test', 'password' => bcrypt('password'), 'role' => 'staff']);
        $this->actingAs($staff)->get('/loans/create')->assertForbidden();
        $this->actingAs($staff)->get("/loans/{$loan->id}/edit")->assertForbidden();
        $this->actingAs($staff)->get('/users')->assertForbidden();
        $this->actingAs($staff)->post('/payments', ['loan_id' => $loan->id, 'payment_date' => now()->toDateString(), 'amount' => 100, 'method' => 'cash'])
            ->assertSessionHasNoErrors();
        $p = Payment::first();
        $this->actingAs($staff)->post("/payments/{$p->id}/void", ['reason' => 'nope nope'])->assertForbidden();
    }

    public function test_guests_are_redirected_and_inactive_users_cannot_log_in()
    {
        $this->get('/')->assertRedirect('/login');
        User::create(['name' => 'I', 'email' => 'i@x.test', 'password' => bcrypt('password'), 'role' => 'admin', 'is_active' => false]);
        $this->post('/login', ['email' => 'i@x.test', 'password' => 'password'])->assertSessionHasErrors('email');
        $this->post('/login', ['email' => 'a@x.test', 'password' => 'password'])->assertRedirect('/');
    }

    public function test_every_page_renders()
    {
        $loan = $this->makeLoan();
        $this->pay($loan, 1000);
        $p = Payment::first();
        $this->actingAs($this->admin);
        foreach (['/', '/?from=2025-01-01&to=2030-01-01', '/loans', '/loans?status=overdue', '/loans/create', "/loans/{$loan->id}", "/loans/{$loan->id}/edit",
            '/borrowers', '/borrowers/create', "/borrowers/{$this->borrower->id}", "/borrowers/{$this->borrower->id}/edit",
            '/payments', '/payments?show=all&method=cash', '/payments/create', "/payments/{$p->id}", '/calendar', '/calendar?month=2025-02',
            '/reports', '/reports/outstanding', '/reports/collections', '/reports/overdue', '/users'] as $url) {
            $this->get($url)->assertOk();
        }
    }
}
