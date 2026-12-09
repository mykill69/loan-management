@extends('layouts.app')
@section('title', 'Reports')
@section('content')
<div class="page-head">
  <div><h1>Reports</h1><div class="sub"><span id="report-name">{{ $titles[$type] }}</span> · generated {{ now()->format('M j, Y g:i A') }}</div></div>
  <div class="actions"><button class="btn btn-primary" onclick="window.print()"><x-icon name="print"/>Print report</button></div>
</div>

<div class="tabs no-print" role="tablist" aria-label="Report type">
  @foreach($titles as $k => $t)
    <button type="button" role="tab" class="tab" id="tab-{{ $k }}" aria-controls="panel-{{ $k }}" aria-selected="{{ $type === $k ? 'true' : 'false' }}" tabindex="{{ $type === $k ? 0 : -1 }}" data-tab="{{ $k }}">
      {{ $t }} <span class="tab-count">{{ $$k->count() }}</span>
    </button>
  @endforeach
</div>

{{-- Loan summary & outstanding balances share one table layout --}}
@foreach(['loans', 'outstanding'] as $k)
<section class="card flush" role="tabpanel" id="panel-{{ $k }}" aria-labelledby="tab-{{ $k }}" @if($type !== $k) hidden @endif data-dt data-dt-size="25" data-dt-empty="No loans match.">
  <div class="filters">
    <div class="field dt-search-field"><label for="{{ $k }}-q">Search</label><input type="search" id="{{ $k }}-q" data-dt-search placeholder="Reference or borrower…"></div>
    @if($k === 'loans')
      <div class="field"><label for="loans-from">Start date from</label><input type="date" id="loans-from" data-dt-filter="date" data-dt-op="gte"></div>
      <div class="field"><label for="loans-to">to</label><input type="date" id="loans-to" data-dt-filter="date" data-dt-op="lte"></div>
      <div class="field"><label for="loans-status">Status</label><select id="loans-status" data-dt-filter="status"><option value="">All</option>
        @foreach(\App\Models\Loan::STATUSES as $s => $v)<option value="{{ $s }}">{{ $v }}</option>@endforeach</select></div>
    @else
      <div class="field"><label for="outstanding-status">Status</label><select id="outstanding-status" data-dt-filter="status"><option value="">All</option>
        <option value="active">Active (current)</option><option value="overdue">Overdue</option></select></div>
    @endif
    <button type="button" class="btn btn-link" data-dt-reset>Clear</button>
  </div>
  <div class="table-wrap"><table>
    <thead><tr><th data-sort="text">Reference</th><th data-sort="text">Borrower</th><th data-sort="date">Start</th><th data-sort="num">Rate</th><th data-sort="num">Term</th><th class="num" data-sort="num">Principal</th><th class="num" data-sort="num">Total payable</th><th class="num" data-sort="num">Paid</th><th class="num" data-sort="num">Outstanding</th>@if($k === 'outstanding')<th data-sort="date">Next due</th>@endif<th data-sort="text">Status</th></tr></thead>
    <tbody>@foreach($$k as $l)
      <tr data-status="{{ $l->display_status }}" data-date="{{ $l->start_date->toDateString() }}" data-principal="{{ $l->principal }}" data-payable="{{ $l->total_payable }}" data-paid="{{ $l->total_paid }}" data-outstanding="{{ $l->outstanding }}" @if($l->status === 'cancelled') data-dt-nosum @endif>
        <td><a href="{{ route('loans.show', $l) }}">{{ $l->reference }}</a></td><td>{{ $l->borrower->full_name }}</td><td data-v="{{ $l->start_date->toDateString() }}">{{ $l->start_date->format('M j, Y') }}</td>
        <td data-v="{{ $l->rate_period === 'annual' ? $l->interest_rate / 12 : $l->interest_rate }}">{{ $l->rate_label }}</td><td data-v="{{ $l->term_months }}">{{ $l->term_months }} mo</td>
        <td class="num">{{ money($l->principal, false) }}</td><td class="num">{{ money($l->total_payable, false) }}</td>
        <td class="num">{{ money($l->total_paid, false) }}</td><td class="num">{{ money($l->outstanding, false) }}</td>
        @if($k === 'outstanding')@php($nd = $l->next_due)<td data-v="{{ $nd?->due_date->toDateString() ?? '9999' }}">{{ $nd?->due_date->format('M j, Y') ?? '—' }}</td>@endif
        <td><x-status :s="$l->display_status"/></td></tr>
    @endforeach</tbody>
    <tfoot><tr><td colspan="5"><span data-dt-count="all"></span> loans{{ $k === 'loans' ? ' (cancelled excluded from totals)' : '' }}</td>
      <td class="num" data-dt-sum="principal" data-dt-money></td><td class="num" data-dt-sum="payable" data-dt-money></td>
      <td class="num" data-dt-sum="paid" data-dt-money></td><td class="num" data-dt-sum="outstanding" data-dt-money></td><td colspan="{{ $k === 'outstanding' ? 2 : 1 }}"></td></tr></tfoot>
  </table></div>
</section>
@endforeach

<section class="card flush" role="tabpanel" id="panel-collections" aria-labelledby="tab-collections" @if($type !== 'collections') hidden @endif data-dt data-dt-size="25" data-dt-empty="No payments match.">
  <div class="filters">
    <div class="field dt-search-field"><label for="col-q">Search</label><input type="search" id="col-q" data-dt-search placeholder="Receipt, borrower, loan…"></div>
    <div class="field"><label for="col-from">Payment date from</label><input type="date" id="col-from" data-dt-filter="date" data-dt-op="gte"></div>
    <div class="field"><label for="col-to">to</label><input type="date" id="col-to" data-dt-filter="date" data-dt-op="lte"></div>
    <div class="field"><label for="col-method">Method</label><select id="col-method" data-dt-filter="method"><option value="">All</option>
      @foreach(\App\Models\Payment::METHODS as $m => $v)<option value="{{ $m }}">{{ $v }}</option>@endforeach</select></div>
    <button type="button" class="btn btn-link" data-dt-reset>Clear</button>
  </div>
  <div class="table-wrap"><table>
    <thead><tr><th data-sort="date">Date</th><th data-sort="text">Receipt</th><th data-sort="text">Borrower</th><th data-sort="text">Loan</th><th data-sort="text">Method</th><th class="num" data-sort="num">Interest</th><th class="num" data-sort="num">Principal</th><th class="num" data-sort="num">Amount</th></tr></thead>
    <tbody>@foreach($collections as $p)
      @php($pi = $p->allocations->sum('interest'))@php($pp = $p->allocations->sum('principal'))
      <tr data-date="{{ $p->payment_date->toDateString() }}" data-method="{{ $p->method }}" data-interest="{{ $pi }}" data-principal="{{ $pp }}" data-amount="{{ $p->amount }}">
        <td data-v="{{ $p->payment_date->toDateString() }}">{{ $p->payment_date->format('M j, Y') }}</td><td><a href="{{ route('payments.show', $p) }}">{{ $p->receipt_no }}</a></td><td>{{ $p->borrower->full_name }}</td><td>{{ $p->loan->reference }}</td>
        <td>{{ $p->method_label }}</td><td class="num">{{ money($pi, false) }}</td><td class="num">{{ money($pp, false) }}</td><td class="num">{{ money($p->amount, false) }}</td></tr>
    @endforeach</tbody>
    <tfoot><tr><td colspan="5"><span data-dt-count></span> payments</td><td class="num" data-dt-sum="interest" data-dt-money></td>
      <td class="num" data-dt-sum="principal" data-dt-money></td><td class="num" data-dt-sum="amount" data-dt-money></td></tr></tfoot>
  </table></div>
</section>

<section class="card flush" role="tabpanel" id="panel-overdue" aria-labelledby="tab-overdue" @if($type !== 'overdue') hidden @endif data-dt data-dt-size="25" data-dt-empty="No overdue installments.">
  <div class="filters">
    <div class="field dt-search-field"><label for="od-q">Search</label><input type="search" id="od-q" data-dt-search placeholder="Borrower, contact, loan…"></div>
    <div class="field"><label for="od-from">Due date from</label><input type="date" id="od-from" data-dt-filter="date" data-dt-op="gte"></div>
    <div class="field"><label for="od-to">to</label><input type="date" id="od-to" data-dt-filter="date" data-dt-op="lte"></div>
    <button type="button" class="btn btn-link" data-dt-reset>Clear</button>
  </div>
  <div class="table-wrap"><table>
    <thead><tr><th data-sort="date">Due date</th><th class="num" data-sort="num">Days late</th><th data-sort="text">Borrower</th><th data-sort="text">Contact</th><th data-sort="text">Loan / #</th><th class="num" data-sort="num">Scheduled</th><th class="num" data-sort="num">Paid</th><th class="num" data-sort="num">Unpaid</th></tr></thead>
    <tbody>@foreach($overdue as $i)
      <tr data-date="{{ $i->due_date->toDateString() }}" data-unpaid="{{ $i->balance }}">
        <td data-v="{{ $i->due_date->toDateString() }}">{{ $i->due_date->format('M j, Y') }}</td><td class="num">{{ $i->due_date->diffInDays(today()) }}</td><td>{{ $i->loan->borrower->full_name }}</td><td>{{ $i->loan->borrower->contact_number }}</td>
        <td><a href="{{ route('loans.show', $i->loan_id) }}">{{ $i->loan->reference }}</a> #{{ $i->number }}</td><td class="num">{{ money($i->amount_due, false) }}</td><td class="num">{{ money($i->amount_paid, false) }}</td><td class="num">{{ money($i->balance, false) }}</td></tr>
    @endforeach</tbody>
    <tfoot><tr><td colspan="7"><span data-dt-count></span> overdue installments</td><td class="num" data-dt-sum="unpaid" data-dt-money></td></tr></tfoot>
  </table></div>
</section>
@endsection

@push('scripts')
<script>
// Report tabs: switch panels in place (no navigation, URL unchanged). Arrow keys move between tabs.
(function () {
  var tabs = Array.prototype.slice.call(document.querySelectorAll('[data-tab]')), name = document.getElementById('report-name');
  var crumb = document.querySelector('.crumb b');
  function select(tab) {
    tabs.forEach(function (t) {
      var on = t === tab;
      t.setAttribute('aria-selected', on); t.tabIndex = on ? 0 : -1;
      document.getElementById('panel-' + t.dataset.tab).hidden = !on;
    });
    var title = tab.childNodes[0].textContent.trim();
    name.textContent = title; if (crumb) crumb.textContent = 'Reports · ' + title;
  }
  tabs.forEach(function (t, i) {
    t.addEventListener('click', function () { select(t); });
    t.addEventListener('keydown', function (e) {
      var d = e.key === 'ArrowRight' ? 1 : e.key === 'ArrowLeft' ? -1 : 0; if (!d) return;
      var n = tabs[(i + d + tabs.length) % tabs.length]; n.focus(); select(n);
    });
  });
  select(tabs.find(function (t) { return t.getAttribute('aria-selected') === 'true'; }) || tabs[0]);
})();
</script>
@endpush
