@extends('layouts.app')
@section('title', 'Dashboard')
@section('content')
<div class="page-head">
  <div><h1>Dashboard</h1><div class="sub" id="dash-sub" data-live-region>{{ $from || $to ? 'Released and collected figures for '.($from?->format('M j, Y') ?? 'start').' – '.($to?->format('M j, Y') ?? 'today') : 'All-time overview' }}</div></div>
  <form method="GET" action="{{ route('dashboard') }}" class="actions" style="align-items:flex-end" data-live>
    <div class="field"><label class="small" for="from">From</label><input type="date" id="from" name="from" value="{{ $from?->toDateString() }}"></div>
    <div class="field"><label class="small" for="to">To</label><input type="date" id="to" name="to" value="{{ $to?->toDateString() }}"></div>
    <a class="btn btn-link" href="{{ route('dashboard') }}" data-live-link data-live-reset>Clear</a>
  </form>
</div>

<div class="stats" id="dash-stats" data-live-region>
  <div class="stat"><div class="label">Loans released</div><div class="value">{{ money($stats['released']) }}</div></div>
  <div class="stat ok"><div class="label">Total collected</div><div class="value">{{ money($stats['collected']) }}</div></div>
  <div class="stat"><div class="label">Outstanding balance</div><div class="value">{{ money($stats['outstanding']) }}</div></div>
  <a class="stat" href="{{ route('loans.index', ['status' => 'active']) }}"><div class="label">Active loans</div><div class="value">{{ $stats['active'] }}</div></a>
  <a class="stat" href="{{ route('borrowers.index') }}"><div class="label">Borrowers</div><div class="value">{{ $stats['borrowers'] }}</div></a>
  <a class="stat warn" href="{{ route('calendar') }}"><div class="label">Due in 7 days</div><div class="value">{{ $stats['due_soon'] }}</div></a>
  <a class="stat bad" href="{{ route('reports', 'overdue') }}"><div class="label">Overdue installments</div><div class="value">{{ $stats['overdue'] }}</div><div class="small muted">{{ money($stats['overdue_amount']) }} unpaid</div></a>
</div>

@can('admin')
<section class="card quick-loan" aria-labelledby="ql-title">
  <div class="ql-head">
    <div><h2 id="ql-title">Quick loan</h2><div class="small muted">Release a loan in one step. The first payment is due one month after the start date.</div></div>
    <a class="small" href="{{ route('loans.create') }}">More options</a>
  </div>
  @if($borrowers->isEmpty())
    <div class="ql-empty">No active borrowers yet. <a href="{{ route('borrowers.create') }}">Add a borrower</a> to start releasing loans.</div>
  @else
  <form method="POST" action="{{ route('loans.store') }}" class="ql-form" id="quick-loan">
    @csrf
    <input type="hidden" name="status" value="active">
    <input type="hidden" name="first_due_date" id="first_due_date" value="{{ old('first_due_date', today()->addMonthNoOverflow()->toDateString()) }}">
    <x-field name="borrower_id" label="Borrower" class="ql-borrower"><select id="borrower_id" name="borrower_id" required>
      <option value="">Select…</option>
      @foreach($borrowers as $b)<option value="{{ $b->id }}" @selected(old('borrower_id') == $b->id)>{{ $b->full_name }}</option>@endforeach
    </select></x-field>
    <x-field name="principal" label="Amount ({{ config('app.currency') }})"><input type="number" id="principal" name="principal" step="0.01" min="1" value="{{ old('principal') }}" required inputmode="decimal" placeholder="10000"></x-field>
    <x-field name="interest_rate" label="Rate (%)"><input type="number" id="interest_rate" name="interest_rate" step="0.0001" min="0" value="{{ old('interest_rate') }}" required inputmode="decimal" placeholder="2"></x-field>
    <x-field name="rate_period" label="Per"><select id="rate_period" name="rate_period">
      <option value="monthly" @selected(old('rate_period', 'monthly') === 'monthly')>Month</option>
      <option value="annual" @selected(old('rate_period') === 'annual')>Year</option>
    </select></x-field>
    <x-field name="term_months" label="Term (mo)"><input type="number" id="term_months" name="term_months" min="1" max="600" step="1" value="{{ old('term_months') }}" required placeholder="12"></x-field>
    <x-field name="start_date" label="Start date"><input type="date" id="start_date" name="start_date" value="{{ old('start_date', today()->toDateString()) }}" required></x-field>
    <button class="btn btn-primary ql-submit" type="submit">Create loan</button>
    <div class="ql-summary" aria-live="polite" id="ql-summary">Enter amount, rate and term to see the monthly payment.</div>
  </form>
  @endif
</section>
@endcan

<script type="application/json" id="dash-data" data-live-region>@json(['months' => array_values($months), 'status' => $statusCounts])</script>
<div class="grid g-3">
  <div class="card" style="grid-column: span 2"><h2>Monthly collections vs. loans released</h2><div style="height:280px"><canvas id="monthly" aria-label="Bar chart of monthly collections and loans released" role="img"></canvas></div></div>
  <div class="card"><h2>Loan status</h2><div style="height:280px"><canvas id="status" aria-label="Doughnut chart of loan status breakdown" role="img"></canvas></div></div>
</div>

<div class="grid g-2">
  <div class="card flush">
    <div class="card-head"><h2>Due soon &amp; overdue</h2><a href="{{ route('calendar') }}" class="small">Open calendar</a></div>
    <div class="table-wrap"><table>
      <thead><tr><th>Due</th><th>Borrower / Loan</th><th class="num">Balance</th><th>Status</th></tr></thead>
      <tbody>
      @forelse($dueSoon as $i)
        <tr><td>{{ $i->due_date->format('M j') }}</td>
          <td><a href="{{ route('loans.show', $i->loan_id) }}">{{ $i->loan->borrower->full_name }}</a><div class="small muted">{{ $i->loan->reference }} · #{{ $i->number }}</div></td>
          <td class="num">{{ money($i->balance) }}</td><td><x-status :s="$i->status"/></td></tr>
      @empty <tr><td colspan="4" class="empty">Nothing due in the next 7 days.</td></tr>
      @endforelse
      </tbody>
    </table></div>
  </div>
  <div class="card flush">
    <div class="card-head"><h2>Recent payments</h2><a href="{{ route('payments.index') }}" class="small">Open ledger</a></div>
    <div class="table-wrap"><table>
      <thead><tr><th>Date</th><th>Borrower / Loan</th><th class="num">Amount</th></tr></thead>
      <tbody>
      @forelse($recent as $p)
        <tr><td>{{ $p->payment_date->format('M j') }}</td>
          <td><a href="{{ route('payments.show', $p) }}">{{ $p->borrower->full_name }}</a><div class="small muted">{{ $p->loan->reference }} · {{ $p->receipt_no }}</div></td>
          <td class="num">{{ money($p->amount) }}</td></tr>
      @empty <tr><td colspan="3" class="empty">No payments recorded yet.</td></tr>
      @endforelse
      </tbody>
    </table></div>
  </div>
</div>
@endsection

@push('scripts')
<script>
// Quick loan estimate — same formula as App\Services\LoanCalculator (integer cents).
(function () {
  var f = document.getElementById('quick-loan'); if (!f) return;
  var $ = function (id) { return document.getElementById(id); };
  var cur = @json(config('app.currency'));
  var fmt = function (c) { return cur + (c / 100).toLocaleString(undefined, {minimumFractionDigits: 2, maximumFractionDigits: 2}); };
  var pad = function (n) { return String(n).padStart(2, '0'); };
  function addMonth(iso) { var p = iso.split('-').map(Number), y = p[0], m = p[1]; if (m === 12) { y++; m = 0; }
    var last = new Date(Date.UTC(y, m + 1, 0)).getUTCDate(); return y + '-' + pad(m + 1) + '-' + pad(Math.min(p[2], last)); }
  function calc() {
    var P = Math.round(parseFloat($('principal').value) * 100), rate = parseFloat($('interest_rate').value), n = parseInt($('term_months').value, 10);
    var out = $('ql-summary');
    if (!(P > 0) || !(rate >= 0) || !(n >= 1) || n > 600) { out.textContent = 'Enter amount, rate and term to see the monthly payment.'; out.classList.remove('on'); return; }
    var r = $('rate_period').value === 'annual' ? rate / 12 / 100 : rate / 100;
    var A = r > 0 ? Math.round(P * r * Math.pow(1 + r, n) / (Math.pow(1 + r, n) - 1)) : Math.round(P / n);
    var bal = P, interest = 0;
    for (var i = 1; i <= n; i++) { var it = Math.round(bal * r), pr = A - it; if (i === n || pr > bal) pr = bal; interest += it; bal -= pr; }
    out.innerHTML = '<span><em>Monthly</em><b>' + fmt(A) + '</b></span><span><em>Interest</em><b>' + fmt(interest) + '</b></span><span><em>Total payable</em><b>' + fmt(P + interest) + '</b></span>';
    out.classList.add('on');
  }
  ['principal', 'interest_rate', 'term_months', 'rate_period'].forEach(function (id) { $(id).addEventListener('input', calc); $(id).addEventListener('change', calc); });
  $('start_date').addEventListener('change', function () { if (this.value) $('first_due_date').value = addMonth(this.value); });
  calc();
})();
</script>
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
<script>
(function () {
  if (!window.Chart) return;
  Chart.defaults.font.family = '"IBM Plex Sans", system-ui, sans-serif'; Chart.defaults.font.size = 12; Chart.defaults.plugins.legend.labels.boxWidth = 10; Chart.defaults.plugins.legend.labels.boxHeight = 10; Chart.defaults.plugins.tooltip.backgroundColor = '#0D2620'; Chart.defaults.plugins.tooltip.padding = 10; Chart.defaults.plugins.tooltip.cornerRadius = 6;
  Chart.defaults.color = '#44514B'; Chart.defaults.borderColor = '#E9EEEC';
  var charts = [];
  function render() {
  charts.forEach(function (c) { c.destroy(); }); charts = [];
  var data = JSON.parse(document.getElementById('dash-data').textContent);
  var months = data.months;
  var cur = @json(config('app.currency'));
  var fmt = function (v) { return cur + Number(v).toLocaleString(undefined, {minimumFractionDigits: 2, maximumFractionDigits: 2}); };
  charts.push(new Chart(document.getElementById('monthly'), {
    type: 'bar',
    data: { labels: months.map(m => m.label), datasets: [
      { label: 'Collected', data: months.map(m => m.collected), backgroundColor: '#0A7B5C', borderRadius: 4, maxBarThickness: 22 },
      { label: 'Released', data: months.map(m => m.released), backgroundColor: '#F2643A', borderRadius: 4, maxBarThickness: 22 }
    ]},
    options: { maintainAspectRatio: false, plugins: { tooltip: { callbacks: { label: c => c.dataset.label + ': ' + fmt(c.raw) } } },
      scales: { y: { beginAtZero: true, border: { display: false }, ticks: { font: { family: '"IBM Plex Mono", monospace', size: 11 }, callback: v => cur + Number(v).toLocaleString() } }, x: { grid: { display: false }, border: { display: false } } } }
  }));
  var s = data.status;
  charts.push(new Chart(document.getElementById('status'), {
    type: 'doughnut',
    data: { labels: Object.keys(s), datasets: [{ data: Object.values(s), backgroundColor: ['#1E5CC4', '#F2643A', '#0A7B5C'], borderWidth: 3, borderColor: '#fff' }] },
    options: { maintainAspectRatio: false, cutout: '68%', plugins: { legend: { position: 'bottom' } } }
  }));
  }
  render();
  document.addEventListener('live:update', render); // date range changed: figures swapped in place
})();
</script>
@endpush
