@extends('layouts.app')
@section('title', 'Record payment')
@section('content')
<div class="page-head"><div><h1>Record payment</h1><div class="sub">Any amount is accepted, up to the payoff amount. Extra goes to principal; a short payment stays as arrears.</div></div></div>
<form method="POST" action="{{ route('payments.store') }}" class="card" style="max-width:860px" data-confirm="Record this payment? It cannot be deleted later, only voided.">
  @csrf
  <div class="form-grid">
    @if($loan)
      @php($f = $loan->paymentFigures())
      <input type="hidden" name="loan_id" id="loan_id" value="{{ $loan->id }}"
        data-due="{{ $f['due'] }}" data-payoff="{{ $f['payoff'] }}" data-current="{{ $f['current']?->number }}" data-monthly="{{ $loan->monthly_amortization }}">
      <div class="full pay-loan">
        <div>
          <div class="pay-loan-label">Paying loan</div>
          <div class="pay-loan-ref">{{ $loan->reference }}</div>
          <div class="muted small">{{ $loan->borrower->full_name }}</div>
        </div>
        <dl>
          <div><dt>Due now</dt><dd>{{ money($f['due']) }}</dd></div>
          <div><dt>Payoff today</dt><dd>{{ money($f['payoff']) }}</dd></div>
          <div><dt>Monthly</dt><dd>{{ money($loan->monthly_amortization) }}</dd></div>
        </dl>
      </div>
      @error('loan_id')<div class="full field has-error"><div class="error" role="alert">{{ $message }}</div></div>@enderror
    @else
      <x-field name="borrower" label="Borrower"><select id="borrower">
        <option value="">All borrowers</option>
        @foreach($loans->pluck('borrower')->unique('id')->sortBy('full_name') as $b)<option value="{{ $b->id }}">{{ $b->full_name }}</option>@endforeach
      </select></x-field>
      <x-field name="loan_id" label="Loan reference *"><select id="loan_id" name="loan_id" required>
        <option value="">Select a loan…</option>
        @foreach($loans as $l)
          @php($f = $l->paymentFigures())
          <option value="{{ $l->id }}" data-borrower="{{ $l->borrower_id }}" data-due="{{ $f['due'] }}" data-payoff="{{ $f['payoff'] }}"
            data-current="{{ $f['current']?->number }}" data-monthly="{{ $l->monthly_amortization }}"
            @selected(old('loan_id') == $l->id)>{{ $l->reference }} — {{ $l->borrower->full_name }}</option>
        @endforeach
      </select></x-field>
    @endif

    <x-field name="payment_date" label="Payment date *"><input type="date" id="payment_date" name="payment_date" value="{{ old('payment_date', today()->toDateString()) }}" max="{{ today()->toDateString() }}" required></x-field>
    <x-field name="amount" label="Amount paid *">
      <input type="number" id="amount" name="amount" step="0.01" min="0.01" value="{{ old('amount') }}" required inputmode="decimal" placeholder="Enter any amount">
      <div class="quick-fill" id="quick-fill" hidden>
        <button type="button" class="chip" data-fill="due">Due now <span></span></button>
        <button type="button" class="chip" data-fill="monthly">Monthly <span></span></button>
        <button type="button" class="chip" data-fill="payoff">Pay off <span></span></button>
      </div>
    </x-field>
    <div class="full pay-effect" id="pay-effect" aria-live="polite" hidden></div>
    <x-field name="method" label="Payment method *"><select id="method" name="method">
      @foreach(\App\Models\Payment::METHODS as $k => $v)<option value="{{ $k }}" @selected(old('method', 'cash') === $k)>{{ $v }}</option>@endforeach
    </select></x-field>
    <x-field name="reference_no" label="Reference number (optional)"><input type="text" id="reference_no" name="reference_no" value="{{ old('reference_no') }}" maxlength="100"></x-field>
    <x-field name="remarks" label="Remarks (optional)" class="full"><input type="text" id="remarks" name="remarks" value="{{ old('remarks') }}" maxlength="255"></x-field>
  </div>
  <div class="actions" style="margin-top:1.25rem">
    <button class="btn btn-primary" type="submit">Save payment</button>
    <a class="btn btn-outline" href="{{ $loan ? route('loans.show', $loan) : url()->previous() }}">Cancel</a>
  </div>
</form>
@endsection
@push('scripts')
<script>
// Explains what the entered amount will do. Mirrors LoanService::rebuild(); figures are as of today.
(function () {
  var loan = document.getElementById('loan_id'), borrower = document.getElementById('borrower'),
      amount = document.getElementById('amount'), effect = document.getElementById('pay-effect'),
      chips = document.getElementById('quick-fill'), date = document.getElementById('payment_date');
  var cur = @json(config('app.currency'));
  var cents = function (v) { return Math.round(parseFloat(v || 0) * 100); };
  var fmt = function (c) { return cur + (c / 100).toLocaleString(undefined, {minimumFractionDigits: 2, maximumFractionDigits: 2}); };
  function src() { return loan.tagName === 'SELECT' ? loan.selectedOptions[0] : loan; }
  function figures() {
    var o = src(); if (!o || !o.value) return null;
    return { due: cents(o.dataset.due), payoff: cents(o.dataset.payoff), monthly: cents(o.dataset.monthly), current: o.dataset.current };
  }
  function update() {
    var f = figures();
    if (!f) { chips.hidden = true; effect.hidden = true; amount.removeAttribute('max'); return; }
    chips.hidden = false;
    chips.querySelector('[data-fill=due] span').textContent = fmt(f.due);
    chips.querySelector('[data-fill=monthly] span').textContent = fmt(f.monthly);
    chips.querySelector('[data-fill=payoff] span').textContent = fmt(f.payoff);
    amount.max = (f.payoff / 100).toFixed(2);
    var a = cents(amount.value), msg = '', kind = '';
    if (a > 0) {
      if (a > f.payoff) { kind = 'bad'; msg = 'This is more than the payoff amount of ' + fmt(f.payoff) + '.'; }
      else if (a === f.payoff) { kind = 'ok'; msg = '<strong>Pays off the loan in full.</strong> Remaining installments are closed.'; }
      else if (a > f.due) { kind = 'ok'; msg = '<strong>' + fmt(a - f.due) + ' extra goes to principal.</strong> Covers everything due' + (f.current ? ' through installment #' + f.current : '') + '; interest is recalculated on the lower balance and the loan finishes earlier.'; }
      else if (a === f.due) { kind = 'ok'; msg = '<strong>Covers everything due' + (f.current ? ' through installment #' + f.current : '') + '.</strong>'; }
      else { kind = 'warn'; msg = '<strong>' + fmt(f.due - a) + ' short of what is due.</strong> The shortfall stays on the installment (partial, then overdue after its due date) and is collected first from the next payment.'; }
      if (date.value && date.value !== date.max) msg += ' <span class="muted">Figures shown are as of today; the backdated payment is applied as of its date.</span>';
    }
    effect.hidden = !msg; effect.className = 'full pay-effect ' + kind; effect.innerHTML = msg;
  }
  chips.addEventListener('click', function (e) {
    var b = e.target.closest('[data-fill]'), f = figures(); if (!b || !f) return;
    amount.value = (f[b.dataset.fill] / 100).toFixed(2); update(); amount.focus();
  });
  if (borrower) borrower.addEventListener('change', function () {
    Array.from(loan.options).forEach(function (o) { if (o.value) o.hidden = borrower.value && o.dataset.borrower !== borrower.value; });
    if (loan.selectedOptions[0] && loan.selectedOptions[0].hidden) loan.value = '';
    update();
  });
  ['input', 'change'].forEach(function (ev) { loan.addEventListener(ev, update); amount.addEventListener(ev, update); date.addEventListener(ev, update); });
  update();
})();
</script>
@endpush
