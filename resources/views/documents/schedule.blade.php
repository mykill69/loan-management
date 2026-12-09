@extends('documents.layout')
@section('title', 'Amortization Schedule')
@section('body')
<table class="cols"><tr>
  <td>
    <h2 style="margin-top:0">Borrower</h2>
    <table class="kv">
      <tr><td class="k">Name</td><td class="v">{{ $loan->borrower->full_name }}</td></tr>
      @if($loan->borrower->address)<tr><td class="k">Address</td><td class="v">{{ $loan->borrower->address }}</td></tr>@endif
      @if($loan->borrower->contact_number)<tr><td class="k">Contact no.</td><td class="v">{{ $loan->borrower->contact_number }}</td></tr>@endif
    </table>
  </td>
  <td>
    <h2 style="margin-top:0">Loan terms</h2>
    <table class="kv">
      <tr><td class="k">Release date</td><td class="v">{{ $loan->start_date->format('F j, Y') }}</td></tr>
      <tr><td class="k">Interest rate</td><td class="v">{{ $loan->rate_label }}@if($loan->rate_period === 'annual') ({{ number_format($monthlyRate, 4) }}% / mo)@endif</td></tr>
      <tr><td class="k">Term</td><td class="v">{{ $loan->term_months }} monthly payments @if($loan->installments->count() < $loan->term_months)<br><span style="font-weight:normal;color:#0E8158">now {{ $loan->installments->count() }} after prepayment</span>@endif</td></tr>
      <tr><td class="k">Payment period</td><td class="v">{{ $loan->first_due_date->format('M j, Y') }} – {{ $loan->last_due_date->format('M j, Y') }}</td></tr>
      <tr><td class="k">Method</td><td class="v">Diminishing balance</td></tr>
    </table>
  </td>
</tr></table>

<div style="margin-top:14pt">@include('documents._terms-figures')</div>

<h2>Repayment schedule</h2>
@include('documents._schedule-table', ['withPayments' => true])

<table style="margin-top:10pt"><tr>
  <td class="box" style="width:62%">
    <span class="muted">As of {{ now()->format('F j, Y') }}:</span>
    paid <strong class="mono">{{ money($loan->total_paid) }}</strong> ·
    remaining balance <strong class="mono">{{ money($loan->outstanding) }}</strong>
    @if($loan->status === 'active')<br><span class="muted">Amount to pay off the loan today:</span> <strong class="mono">{{ money($loan->paymentFigures()['payoff']) }}</strong>@endif
  </td><td></td>
</tr></table>
<p class="small muted" style="margin-top:10pt">Interest is computed each month on the outstanding principal balance. Payments are applied first to interest, then to principal, of the oldest unpaid installment. Please keep your official receipts.</p>
@endsection
