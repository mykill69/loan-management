@extends('layouts.app')
@section('title', 'Ledger / Payments')
@section('content')
<div class="page-head">
  <div><h1>Ledger / Payments</h1><div class="sub">Every payment recorded, with its allocation to interest and principal</div></div>
  <div class="actions"><button class="btn btn-outline" onclick="window.print()"><x-icon name="print"/>Print</button><a class="btn btn-primary" href="{{ route('payments.create') }}">+ Record payment</a></div>
</div>
<div class="card flush" data-dt data-dt-size="25" data-dt-empty="No payments match these filters.">
  <div class="filters">
    <div class="field dt-search-field"><label for="q">Search</label><input type="search" id="q" name="q" data-dt-search placeholder="Receipt, loan, borrower, ref no.…"></div>
    <div class="field"><label for="borrower_id">Borrower</label><select id="borrower_id" name="borrower_id" data-dt-filter="borrower"><option value="">All</option>
      @foreach($borrowers as $b)<option value="{{ $b->id }}">{{ $b->full_name }}</option>@endforeach</select></div>
    <div class="field"><label for="from">Date from</label><input type="date" id="from" name="from" data-dt-filter="date" data-dt-op="gte"></div>
    <div class="field"><label for="to">to</label><input type="date" id="to" name="to" data-dt-filter="date" data-dt-op="lte"></div>
    <div class="field"><label for="method">Method</label><select id="method" name="method" data-dt-filter="method"><option value="">All</option>
      @foreach(\App\Models\Payment::METHODS as $k => $v)<option value="{{ $k }}">{{ $v }}</option>@endforeach</select></div>
    <div class="field"><label for="show">Records</label><select id="show" name="show" data-dt-filter="records" data-dt-default="valid">
      @foreach(['valid' => 'Valid only', 'voided' => 'Voided only', '' => 'All'] as $k => $v)<option value="{{ $k }}" @selected($k === 'valid')>{{ $v }}</option>@endforeach</select></div>
    <button type="button" class="btn btn-link" data-dt-reset>Clear</button>
  </div>
  <div class="table-wrap"><table>
    <thead><tr><th data-sort="date">Date</th><th data-sort="text">Receipt</th><th data-sort="text">Borrower</th><th data-sort="text">Loan</th><th data-sort="text">Method</th><th data-sort="text">Ref no.</th><th class="num" data-sort="num">Interest</th><th class="num" data-sort="num">Principal</th><th class="num" data-sort="num">Amount</th></tr></thead>
    <tbody>
    @forelse($payments as $p)
      <tr class="{{ $p->voided_at ? 'voided' : '' }}" data-date="{{ $p->payment_date->toDateString() }}" data-borrower="{{ $p->borrower_id }}" data-method="{{ $p->method }}"
          data-records="{{ $p->voided_at ? 'voided' : 'valid' }}" data-amount="{{ $p->amount }}" @if($p->voided_at) data-dt-nosum @endif>
        <td data-v="{{ $p->payment_date->toDateString() }}">{{ $p->payment_date->format('M j, Y') }}</td>
        <td class="keep"><a href="{{ route('payments.show', $p) }}">{{ $p->receipt_no }}</a> @if($p->voided_at)<x-status s="voided"/>@endif</td>
        <td>{{ $p->borrower->full_name }}</td>
        <td><a href="{{ route('loans.show', $p->loan_id) }}">{{ $p->loan->reference }}</a></td>
        <td>{{ $p->method_label }}</td>
        <td>{{ $p->reference_no ?: '—' }}</td>
        <td class="num">{{ $p->voided_at ? '—' : money($p->allocations->sum('interest'), false) }}</td>
        <td class="num">{{ $p->voided_at ? '—' : money($p->allocations->sum('principal'), false) }}</td>
        <td class="num" data-v="{{ $p->amount }}"><strong>{{ money($p->amount) }}</strong></td>
      </tr>
    @empty <tr><td colspan="9" class="empty">No payments recorded yet.</td></tr>
    @endforelse
    </tbody>
    <tfoot><tr><td colspan="8">Total of filtered valid payments (<span data-dt-count></span>)</td><td class="num" data-dt-sum="amount" data-dt-money></td></tr></tfoot>
  </table></div>
</div>
@endsection
