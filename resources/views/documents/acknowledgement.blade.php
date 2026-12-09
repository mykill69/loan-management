@extends('documents.layout')
@section('title', 'Loan Acknowledgement')
@section('body')
<p>
  This acknowledges that <strong>{{ $loan->borrower->full_name }}</strong>@if($loan->borrower->address), of {{ $loan->borrower->address }},@endif
  (the “Borrower”) has obtained a loan from <strong>{{ $lender['name'] }}</strong> (the “Lender”) under the terms disclosed below.
</p>

<h2>Disclosure statement</h2>
<table class="cols"><tr>
  <td>
    <table class="kv">
      <tr><td class="k">Loan reference</td><td class="v mono">{{ $loan->reference }}</td></tr>
      <tr><td class="k">Release date</td><td class="v">{{ $loan->start_date->format('F j, Y') }}</td></tr>
      <tr><td class="k">Principal (amount financed)</td><td class="v mono">{{ money($loan->principal) }}</td></tr>
      <tr><td class="k">Finance charge (interest)</td><td class="v mono">{{ money($original['interest']) }}</td></tr>
      <tr><td class="k">Total amount payable</td><td class="v mono">{{ money($original['payable']) }}</td></tr>
    </table>
  </td>
  <td>
    <table class="kv">
      <tr><td class="k">Nominal interest rate</td><td class="v">{{ $loan->rate_label }}@if($loan->rate_period === 'annual') ({{ number_format($monthlyRate, 4) }}% / mo)@endif</td></tr>
      <tr><td class="k">Effective annual rate</td><td class="v">{{ number_format($effectiveAnnual, 2) }}%</td></tr>
      <tr><td class="k">Number of installments</td><td class="v">{{ $loan->term_months }} monthly</td></tr>
      <tr><td class="k">Monthly amortization</td><td class="v mono">{{ money($loan->monthly_amortization) }}</td></tr>
      <tr><td class="k">First / last due date</td><td class="v">{{ $loan->first_due_date->format('M j, Y') }} – {{ $original['last_due']->format('M j, Y') }}</td></tr>
    </table>
  </td>
</tr></table>

<h2>Terms and conditions</h2>
<ol class="terms">
  @foreach($terms as $t)<li>{{ $t }}</li>@endforeach
</ol>

<div class="box" style="margin-top:10pt">
  I have read and understood the terms and conditions above, which were explained to me in a language I understand.
  I agree to be bound by them, and I acknowledge receipt of a copy of this document and its Annex A (Amortization Schedule).
</div>

<table class="sig" style="page-break-inside:avoid"><tr>
  <td><div class="line">{{ $loan->borrower->full_name }}</div><div class="role">Borrower — signature over printed name</div><div class="role" style="margin-top:12pt">Date: ______________________</div></td>
  <td><div class="line">&nbsp;</div><div class="role">For the Lender — authorized representative</div><div class="role" style="margin-top:12pt">Date: ______________________</div></td>
</tr><tr>
  <td><div class="line">&nbsp;</div><div class="role">Witness — signature over printed name</div></td>
  <td><div class="line">&nbsp;</div><div class="role">Witness — signature over printed name</div></td>
</tr></table>

<div class="page-break"></div>
<h2 style="margin-top:0">Annex A — Amortization schedule</h2>
<p class="small muted">Loan {{ $loan->reference }} · {{ $loan->borrower->full_name }} · {{ money($loan->principal) }} at {{ $loan->rate_label }} for {{ $loan->term_months }} months</p>
@include('documents._schedule-table', ['withPayments' => false, 'compact' => true, 'rows' => $original['rows'], 'totals' => $original])
<table class="sig" style="page-break-inside:avoid;margin-top:-6pt"><tr>
  <td><div class="line">{{ $loan->borrower->full_name }}</div><div class="role">Borrower — conforme</div></td><td></td>
</tr></table>
@endsection
