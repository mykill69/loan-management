@extends('layouts.app')
@section('title', $loan->reference)
@section('content')
<div class="page-head">
  <div><h1>{{ $loan->reference }} <x-status :s="$loan->display_status"/></h1>
    <div class="sub"><a href="{{ route('borrowers.show', $loan->borrower) }}">{{ $loan->borrower->full_name }}</a> · released {{ $loan->start_date->format('F j, Y') }}</div></div>
  <div class="actions">
    @if($loan->status === 'active')<a class="btn btn-primary" href="{{ route('payments.create', ['loan_id' => $loan->id]) }}">Record payment</a>@endif
    @can('admin')<a class="btn btn-outline" href="{{ route('loans.edit', $loan) }}">Edit loan</a>@endcan
    <a class="btn btn-outline" href="{{ route('loans.schedule', $loan) }}" data-pdf="Amortization schedule · {{ $loan->reference }}"><x-icon name="reports"/>Schedule</a>
    <a class="btn btn-outline" href="{{ route('loans.acknowledgement', $loan) }}" data-pdf="Loan acknowledgement · {{ $loan->reference }}"><x-icon name="sign"/>Acknowledgement</a>
  </div>
</div>

@if(session('new_loan'))
<div class="ack-banner" role="status">
  <span class="ack-icon"><x-icon name="sign"/></span>
  <div class="ack-text"><strong>Next step: get the borrower's signature.</strong>
    Print the Loan Acknowledgement form (terms, disclosure and Annex A schedule) and have the borrower sign it before releasing the funds.</div>
  <a class="btn btn-primary" href="{{ route('loans.acknowledgement', $loan) }}" data-pdf="Loan acknowledgement · {{ $loan->reference }}" id="ack-open">Print acknowledgement form</a>
</div>
@push('scripts')<script>window.addEventListener('load', function () { var a = document.getElementById('ack-open'); if (a) window.openPdf(a.href, a.dataset.pdf); });</script>@endpush
@endif

@php($next = $loan->next_due)
<div class="stats">
  <div class="stat"><div class="label">Principal</div><div class="value">{{ money($loan->principal) }}</div></div>
  <div class="stat"><div class="label">Monthly amortization</div><div class="value">{{ money($loan->monthly_amortization) }}</div></div>
  <div class="stat"><div class="label">Total payable</div><div class="value">{{ money($loan->total_payable) }}</div><div class="small muted">incl. {{ money($loan->total_interest) }} interest</div></div>
  <div class="stat ok"><div class="label">Amount paid</div><div class="value">{{ money($loan->total_paid) }}</div></div>
  <div class="stat {{ $loan->display_status === 'overdue' ? 'bad' : '' }}"><div class="label">Remaining balance</div><div class="value">{{ money($loan->outstanding) }}</div>
    @if($loan->status === 'active' && $next)<div class="small muted">Next due {{ $next->due_date->format('M j, Y') }} · {{ money($next->balance) }}</div>
    <div class="small muted">Payoff today {{ money($loan->paymentFigures()['payoff']) }}</div>@endif</div>
</div>

<div class="card">
  <dl class="info">
    <dt>Interest rate</dt><dd>{{ $loan->rate_label }} @if($loan->rate_period === 'annual')<span class="muted small">({{ number_format($loan->interest_rate / 12, 4) }}% per month)</span>@endif</dd>
    <dt>Term</dt><dd>{{ $loan->term_months }} monthly payments, {{ $loan->first_due_date->format('M j, Y') }} – {{ $loan->first_due_date->copy()->addMonthsNoOverflow($loan->term_months - 1)->format('M j, Y') }}
      @if($loan->installments->count() < $loan->term_months)<div class="small" style="color:var(--ok)">Principal prepaid: now {{ $loan->installments->count() }} payments, ending {{ $loan->last_due_date->format('M j, Y') }}</div>@endif</dd>
    <dt>Method</dt><dd>Reducing-balance amortization</dd>
    @if($loan->notes)<dt>Notes</dt><dd style="white-space:pre-line">{{ $loan->notes }}</dd>@endif
  </dl>
</div>

<div class="card flush">
  <div class="card-head"><h2>Repayment schedule</h2></div>
  <div class="table-wrap"><table>
    <thead><tr><th>#</th><th>Due date</th><th class="num">Beginning</th><th class="num">Principal</th><th class="num">Interest</th><th class="num">Scheduled</th><th class="num">Remaining</th><th class="num">Paid</th><th>Status</th></tr></thead>
    <tbody>
    @foreach($loan->installments as $i)
      <tr>
        <td>{{ $i->number }}</td><td>{{ $i->due_date->format('M j, Y') }}</td>
        <td class="num">{{ money($i->beginning_balance, false) }}</td><td class="num">{{ money($i->principal_due, false) }}@if((float) $i->extra_principal > 0)<span class="extra-note">incl. {{ money($i->extra_principal, false) }} extra</span>@endif</td>
        <td class="num">{{ money($i->interest_due, false) }}</td><td class="num"><strong>{{ money($i->amount_due, false) }}</strong></td>
        <td class="num">{{ money($i->ending_balance, false) }}</td>
        <td class="num">{{ money($i->amount_paid, false) }}@if($i->paid_at)<div class="small muted">{{ $i->paid_at->format('M j, Y') }}</div>@endif</td>
        <td>@if($loan->status === 'cancelled')<x-status s="cancelled"/>@else<x-status :s="$i->status"/>@endif</td>
      </tr>
    @endforeach
    </tbody>
    <tfoot><tr><td colspan="3">Totals</td>
      <td class="num">{{ money($loan->principal, false) }}</td><td class="num">{{ money($loan->total_interest, false) }}</td>
      <td class="num">{{ money($loan->total_payable, false) }}</td><td></td><td class="num">{{ money($loan->total_paid, false) }}</td><td></td></tr></tfoot>
  </table></div>
</div>

<div class="card flush">
  <div class="card-head"><h2>Payments made</h2><span class="small muted">Applied to the oldest unpaid installment first; interest before principal</span></div>
  <div class="table-wrap"><table>
    <thead><tr><th>Date</th><th>Receipt</th><th>Method</th><th class="num">Amount</th><th class="num">To interest</th><th class="num">To principal</th><th>Installments</th><th></th></tr></thead>
    <tbody>
    @forelse($loan->payments->sortByDesc('payment_date') as $p)
      <tr class="{{ $p->voided_at ? 'voided' : '' }}">
        <td>{{ $p->payment_date->format('M j, Y') }}</td>
        <td class="keep"><a href="{{ route('payments.show', $p) }}">{{ $p->receipt_no }}</a></td>
        <td>{{ $p->method_label }}</td>
        <td class="num">{{ money($p->amount) }}</td>
        <td class="num">{{ $p->voided_at ? '—' : money($p->allocations->sum('interest')) }}</td>
        <td class="num">{{ $p->voided_at ? '—' : money($p->allocations->sum('principal')) }}</td>
        <td class="small">{{ $p->voided_at ? '' : $p->allocations->map(fn ($a) => '#'.$a->installment->number)->join(', ') }}</td>
        <td class="keep">@if($p->voided_at)<x-status s="voided"/>@endif</td>
      </tr>
    @empty <tr><td colspan="8" class="empty">No payments recorded yet.</td></tr>
    @endforelse
    </tbody>
  </table></div>
</div>

<div class="card flush">
  <div class="card-head"><h2>Loan history</h2></div>
  <div class="table-wrap"><table>
    <thead><tr><th>When</th><th>By</th><th>Event</th><th>Details</th></tr></thead>
    <tbody>
    @foreach($loan->logs as $log)
      <tr>
        <td class="small" style="white-space:nowrap">{{ $log->created_at->format('M j, Y g:i A') }}</td>
        <td>{{ $log->user->name ?? 'System' }}</td>
        <td>{{ $log->description }}</td>
        <td class="small">
          @if($log->action === 'loan.terms_changed' || $log->action === 'loan.updated')
            @foreach($log->changes ?? [] as $field => $c)<div><strong>{{ str_replace('_', ' ', $field) }}</strong>: {{ $c['from'] }} → {{ $c['to'] }}</div>@endforeach
          @endif
        </td>
      </tr>
    @endforeach
    </tbody>
  </table></div>
</div>
@endsection
