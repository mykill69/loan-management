@extends('layouts.app')
@section('title', $borrower->full_name)
@section('content')
<div class="page-head">
  <div><h1>{{ $borrower->full_name }} <x-status :s="$borrower->status"/></h1><div class="sub">Borrower since {{ $borrower->registered_at->format('F j, Y') }}</div></div>
  <div class="actions">
    @can('admin')
      <a class="btn btn-outline" href="{{ route('borrowers.edit', $borrower) }}">Edit</a>
      @if($borrower->status === 'active')<a class="btn btn-primary" href="{{ route('loans.create', ['borrower_id' => $borrower->id]) }}">+ New loan</a>@endif
    @endcan
    <button class="btn btn-outline" onclick="window.print()">Print</button>
  </div>
</div>

<div class="grid g-3">
  <div class="card" style="grid-column: span 2">
    <h2>Personal information</h2>
    <dl class="info">
      <dt>Contact number</dt><dd>{{ $borrower->contact_number }}</dd>
      <dt>Email</dt><dd>{{ $borrower->email ?: '—' }}</dd>
      <dt>Address</dt><dd>{{ $borrower->address }}</dd>
      <dt>Notes</dt><dd style="white-space:pre-line">{{ $borrower->notes ?: '—' }}</dd>
    </dl>
  </div>
  <div class="stats" style="grid-template-columns:1fr;margin:0">
    <div class="stat ok"><div class="label">Total amount paid</div><div class="value">{{ money($totals['paid']) }}</div></div>
    <div class="stat"><div class="label">Outstanding balance</div><div class="value">{{ money($totals['outstanding']) }}</div></div>
  </div>
</div>

<div class="card flush">
  <div class="card-head"><h2>Loans (current and previous)</h2><span class="small muted">{{ $borrower->loans->count() }} total</span></div>
  <div class="table-wrap"><table>
    <thead><tr><th>Reference</th><th class="num">Principal</th><th>Rate</th><th class="num">Monthly</th><th>Term</th><th>Start – End</th><th class="num">Paid</th><th class="num">Outstanding</th><th>Status</th></tr></thead>
    <tbody>
    @forelse($borrower->loans as $l)
      <tr>
        <td><a href="{{ route('loans.show', $l) }}"><strong>{{ $l->reference }}</strong></a></td>
        <td class="num">{{ money($l->principal) }}</td>
        <td>{{ $l->rate_label }}</td>
        <td class="num">{{ money($l->monthly_amortization) }}</td>
        <td>{{ $l->term_months }} mo</td>
        <td class="small">{{ $l->start_date->format('M j, Y') }} – {{ $l->last_due_date->format('M j, Y') }}</td>
        <td class="num">{{ money($l->total_paid) }}</td>
        <td class="num">{{ money($l->outstanding) }}</td>
        <td><x-status :s="$l->display_status"/></td>
      </tr>
    @empty <tr><td colspan="9" class="empty">No loans yet.</td></tr>
    @endforelse
    </tbody>
  </table></div>
</div>

<div class="card flush">
  <div class="card-head"><h2>Payment history</h2></div>
  <div class="table-wrap"><table>
    <thead><tr><th>Date</th><th>Receipt</th><th>Loan</th><th>Method</th><th class="num">Amount</th><th>Note</th></tr></thead>
    <tbody>
    @forelse($borrower->payments as $p)
      <tr class="{{ $p->voided_at ? 'voided' : '' }}">
        <td>{{ $p->payment_date->format('M j, Y') }}</td>
        <td class="keep"><a href="{{ route('payments.show', $p) }}">{{ $p->receipt_no }}</a></td>
        <td>{{ $p->loan->reference }}</td>
        <td>{{ $p->method_label }}</td>
        <td class="num">{{ money($p->amount) }}</td>
        <td class="keep small">@if($p->voided_at)<x-status s="voided"/> {{ $p->void_reason }}@else{{ $p->remarks }}@endif</td>
      </tr>
    @empty <tr><td colspan="6" class="empty">No payments recorded.</td></tr>
    @endforelse
    </tbody>
  </table></div>
</div>
@endsection
