@extends('layouts.app')
@section('title', $loan->exists ? 'Edit '.$loan->reference : 'New loan')
@section('content')
<div class="page-head"><div><h1>{{ $loan->exists ? 'Edit loan '.$loan->reference : 'New loan' }}</h1>
  <div class="sub">Reducing-balance amortization, computed from principal, rate and term.</div></div></div>

@if($loan->exists && ($hasPayments ?? false))
  <div class="alert alert-warn">This loan has recorded payments. If you change the principal, rate, rate period, term or first due date, the repayment schedule will be regenerated and existing payments re-applied to it (oldest installment first). Payment records are not changed, and the change is recorded in the loan history.</div>
@endif

<form method="POST" action="{{ $loan->exists ? route('loans.update', $loan) : route('loans.store') }}" id="loan-form">
  @csrf @if($loan->exists) @method('PUT') @endif
  <div class="grid g-2">
    <div class="card">
      <div class="form-grid">
        <x-field name="borrower_id" label="Borrower *" class="full"><select id="borrower_id" name="borrower_id" required>
          <option value="">Select a borrower…</option>
          @foreach($borrowers as $b)<option value="{{ $b->id }}" @selected(old('borrower_id', $loan->borrower_id) == $b->id)>{{ $b->full_name }}</option>@endforeach
        </select></x-field>
        <x-field name="principal" label="Principal / loan amount *" class="full"><input type="number" id="principal" name="principal" step="0.01" min="1" value="{{ old('principal', $loan->principal) }}" required inputmode="decimal"></x-field>
        <x-field name="interest_rate" label="Interest rate (%) *"><input type="number" id="interest_rate" name="interest_rate" step="0.0001" min="0" value="{{ old('interest_rate', $loan->exists ? (float) $loan->interest_rate : '') }}" required inputmode="decimal"></x-field>
        <x-field name="rate_period" label="Rate period *"><select id="rate_period" name="rate_period">
          <option value="monthly" @selected(old('rate_period', $loan->rate_period) === 'monthly')>Monthly</option>
          <option value="annual" @selected(old('rate_period', $loan->rate_period) === 'annual')>Annual</option>
        </select></x-field>
        <x-field name="term_months" label="Loan term (months) *"><input type="number" id="term_months" name="term_months" min="1" max="600" step="1" value="{{ old('term_months', $loan->term_months) }}" required></x-field>
        <x-field name="status" label="Loan status">
          @if($loan->exists)
            <select id="status" name="status">
              @foreach(['active' => 'Active', 'cancelled' => 'Cancelled'] as $k => $v)<option value="{{ $k }}" @selected(old('status', $loan->status === 'fully_paid' ? 'active' : $loan->status) === $k)>{{ $v }}</option>@endforeach
            </select>
            <div class="hint">Fully Paid and Overdue are set automatically from payments.</div>
          @else
            <input type="text" value="Active" disabled><input type="hidden" name="status" value="active">
          @endif
        </x-field>
        <x-field name="start_date" label="Release / start date *"><input type="date" id="start_date" name="start_date" value="{{ old('start_date', $loan->start_date?->toDateString()) }}" required></x-field>
        <x-field name="first_due_date" label="First payment due date *"><input type="date" id="first_due_date" name="first_due_date" value="{{ old('first_due_date', $loan->first_due_date?->toDateString()) }}" required></x-field>
        <x-field name="notes" label="Notes (optional)" class="full"><textarea id="notes" name="notes" maxlength="2000">{{ old('notes', $loan->notes) }}</textarea></x-field>
        @if($loan->exists && ($hasPayments ?? false))
          <div class="full {{ $errors->has('confirm_terms_change') ? 'has-error' : '' }}">
            <label class="check"><input type="checkbox" name="confirm_terms_change" value="1"> I confirm changing the terms of a loan that already has payments.</label>
          </div>
        @endif
      </div>
      <div class="actions" style="margin-top:1.25rem">
        <button class="btn btn-primary" type="submit">{{ $loan->exists ? 'Save changes' : 'Create loan & generate schedule' }}</button>
        <a class="btn btn-outline" href="{{ $loan->exists ? route('loans.show', $loan) : route('loans.index') }}">Cancel</a>
      </div>
    </div>

    <div class="preview" aria-live="polite">
      <h2 style="margin-bottom:0">Calculation preview</h2>
      <div class="small muted">Estimate only — figures become final when the loan is saved and the schedule is generated.</div>
      <div id="calc-empty" class="muted" style="margin-top:1rem">Enter principal, interest rate and term to see the amortization.</div>
      <div id="calc-out" hidden>
        <div class="figures">
          <div><span>Monthly amortization</span><strong id="c-amort"></strong></div>
          <div><span>Interest amount</span><strong id="c-int"></strong></div>
          <div><span>Total payable</span><strong id="c-total"></strong></div>
          <div><span>No. of payments</span><strong id="c-n"></strong></div>
          <div><span>First due</span><strong id="c-first"></strong></div>
          <div><span>Last due</span><strong id="c-last"></strong></div>
        </div>
        <div class="small muted" id="c-rate"></div>
        <div class="table-wrap" style="max-height:360px;overflow:auto;margin-top:.75rem;background:#fff;border:1px solid var(--border);border-radius:6px">
          <table><thead><tr><th>#</th><th>Due</th><th class="num">Beginning</th><th class="num">Principal</th><th class="num">Interest</th><th class="num">Payment</th><th class="num">Remaining</th></tr></thead><tbody id="c-rows"></tbody></table>
        </div>
      </div>
    </div>
  </div>
</form>
@endsection

@push('scripts')
<script>
// Mirrors App\Services\LoanCalculator::schedule — integer cents, final installment absorbs rounding.
(function () {
  var $ = function (id) { return document.getElementById(id); };
  var cur = @json(config('app.currency'));
  var fmt = function (c) { return cur + (c / 100).toLocaleString(undefined, {minimumFractionDigits: 2, maximumFractionDigits: 2}); };
  var pad = function (n) { return String(n).padStart(2, '0'); };
  function addMonths(iso, k) { // like Carbon::addMonthsNoOverflow
    var p = iso.split('-').map(Number), y = p[0], m = p[1] - 1 + k, d = p[2];
    y += Math.floor(m / 12); m = ((m % 12) + 12) % 12;
    var last = new Date(Date.UTC(y, m + 1, 0)).getUTCDate();
    return y + '-' + pad(m + 1) + '-' + pad(Math.min(d, last));
  }
  function nice(iso) { return new Date(iso + 'T00:00:00').toLocaleDateString(undefined, {year: 'numeric', month: 'short', day: 'numeric'}); }
  function calc() {
    var P = Math.round(parseFloat($('principal').value) * 100), rate = parseFloat($('interest_rate').value),
        n = parseInt($('term_months').value, 10), period = $('rate_period').value, first = $('first_due_date').value;
    if (!(P > 0) || !(rate >= 0) || !(n >= 1) || n > 600) { $('calc-out').hidden = true; $('calc-empty').hidden = false; return; }
    var r = period === 'annual' ? rate / 12 / 100 : rate / 100;
    var A = r > 0 ? Math.round(P * r * Math.pow(1 + r, n) / (Math.pow(1 + r, n) - 1)) : Math.round(P / n);
    var bal = P, totalInt = 0, html = '', firstDue = first || null, lastDue = null;
    for (var i = 1; i <= n; i++) {
      var interest = Math.round(bal * r), prin = A - interest;
      if (i === n || prin > bal) prin = bal;
      var due = first ? addMonths(first, i - 1) : null; lastDue = due;
      html += '<tr><td>' + i + '</td><td>' + (due ? nice(due) : '—') + '</td><td class="num">' + fmt(bal) + '</td><td class="num">' + fmt(prin) +
              '</td><td class="num">' + fmt(interest) + '</td><td class="num">' + fmt(prin + interest) + '</td><td class="num">' + fmt(bal - prin) + '</td></tr>';
      totalInt += interest; bal -= prin;
    }
    $('c-amort').textContent = fmt(A); $('c-int').textContent = fmt(totalInt); $('c-total').textContent = fmt(P + totalInt);
    $('c-n').textContent = n; $('c-first').textContent = firstDue ? nice(firstDue) : '—'; $('c-last').textContent = lastDue ? nice(lastDue) : '—';
    $('c-rate').textContent = 'Monthly rate used: ' + (r * 100).toFixed(4) + '%' + (period === 'annual' ? ' (annual ÷ 12)' : '');
    $('c-rows').innerHTML = html; $('calc-out').hidden = false; $('calc-empty').hidden = true;
  }
  ['principal', 'interest_rate', 'term_months', 'rate_period', 'first_due_date'].forEach(function (id) {
    $(id).addEventListener('input', calc); $(id).addEventListener('change', calc);
  });
  // Default first due date to one month after the start date when not set by the user.
  $('start_date').addEventListener('change', function () {
    if (!$('first_due_date').dataset.touched && this.value) { $('first_due_date').value = addMonths(this.value, 1); calc(); }
  });
  $('first_due_date').addEventListener('input', function () { this.dataset.touched = 1; });
  calc();
})();
</script>
@endpush
