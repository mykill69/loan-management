@extends('layouts.app')
@section('title', 'Receipt '.$payment->receipt_no)
@section('content')
<div class="page-head no-print">
  <div><h1>Payment {{ $payment->receipt_no }} @if($payment->voided_at)<x-status s="voided"/>@endif</h1></div>
  <div class="actions">
    <a class="btn btn-outline" href="{{ route('loans.show', $payment->loan) }}">View loan</a>
    @if(!$payment->voided_at)<button class="btn btn-primary" onclick="window.print()">Print receipt</button>@endif
    @can('admin')@if(!$payment->voided_at)<button class="btn btn-danger" onclick="document.getElementById('void-dlg').showModal()">Void payment</button>@endif @endcan
  </div>
</div>

@if($payment->voided_at)
  <div class="alert alert-error">Voided on {{ $payment->voided_at->format('M j, Y g:i A') }} by {{ $payment->voider->name ?? '—' }}. Reason: {{ $payment->void_reason }}. This payment no longer counts toward the loan balance; the original record is kept.</div>
@endif

<div class="card" style="max-width:720px">
  <div style="display:flex;justify-content:space-between;gap:1rem;flex-wrap:wrap;border-bottom:2px solid var(--primary);padding-bottom:.75rem;margin-bottom:1rem">
    <div><div style="font-size:1.25rem;font-weight:700">{{ config('app.name') }}</div><div class="muted small">Official payment receipt</div></div>
    <div style="text-align:right"><div class="muted small">Receipt no.</div><div class="mono" style="font-weight:500;font-size:1.125rem">{{ $payment->receipt_no }}</div></div>
  </div>
  <dl class="info">
    <dt>Received from</dt><dd>{{ $payment->borrower->full_name }}</dd>
    <dt>Loan reference</dt><dd>{{ $payment->loan->reference }}</dd>
    <dt>Payment date</dt><dd>{{ $payment->payment_date->format('F j, Y') }}</dd>
    <dt>Payment method</dt><dd>{{ $payment->method_label }}</dd>
    @if($payment->reference_no)<dt>Reference no.</dt><dd>{{ $payment->reference_no }}</dd>@endif
    @if($payment->remarks)<dt>Remarks</dt><dd>{{ $payment->remarks }}</dd>@endif
    <dt>Amount paid</dt><dd class="mono" style="font-size:1.375rem;font-weight:500">{{ money($payment->amount) }}</dd>
  </dl>
  @if(!$payment->voided_at)
  <h3 style="margin-top:1.25rem">Allocation</h3>
  <table>
    <thead><tr><th>Installment</th><th>Due date</th><th class="num">Interest</th><th class="num">Principal</th><th class="num">Total</th></tr></thead>
    <tbody>@foreach($payment->allocations as $a)
      <tr><td>#{{ $a->installment->number }}</td><td>{{ $a->installment->due_date->format('M j, Y') }}</td><td class="num">{{ money($a->interest, false) }}</td><td class="num">{{ money($a->principal, false) }}</td><td class="num">{{ money($a->interest + $a->principal, false) }}</td></tr>
    @endforeach</tbody>
    <tfoot><tr><td colspan="2">Total</td><td class="num">{{ money($payment->allocations->sum('interest'), false) }}</td><td class="num">{{ money($payment->allocations->sum('principal'), false) }}</td><td class="num">{{ money($payment->amount, false) }}</td></tr></tfoot>
  </table>
  <p class="small">Remaining loan balance (as of now): <strong>{{ money($payment->loan->outstanding) }}</strong></p>
  @endif
  <div style="display:flex;justify-content:space-between;margin-top:2.5rem;gap:2rem" class="small">
    <div>Recorded by: {{ $payment->recorder->name ?? '—' }}<br>{{ $payment->created_at->format('M j, Y g:i A') }}</div>
    <div style="border-top:1px solid var(--fg);min-width:200px;text-align:center;padding-top:.25rem">Received by (signature)</div>
  </div>
</div>

@can('admin')
<dialog id="void-dlg">
  <form method="POST" action="{{ route('payments.void', $payment) }}">
    @csrf
    <div class="dlg-body">
      <h2>Void payment {{ $payment->receipt_no }}?</h2>
      <p class="small muted">The original record is kept and marked voided. The loan balance and installment statuses will be recalculated. This cannot be undone.</p>
      <x-field name="reason" label="Reason for voiding *"><textarea id="reason" name="reason" required minlength="5" maxlength="255"></textarea></x-field>
    </div>
    <div class="dlg-foot">
      <button type="button" class="btn btn-outline" onclick="this.closest('dialog').close()">Cancel</button>
      <button type="submit" class="btn btn-danger">Void payment</button>
    </div>
  </form>
</dialog>
@if($errors->has('reason'))<script>document.getElementById('void-dlg').showModal()</script>@endif
@endcan
@endsection
