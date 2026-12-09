@extends('layouts.app')
@section('title', 'Manage Loans')
@section('content')
<div class="page-head">
  <div><h1>Manage Loans</h1><div class="sub">All loans with balances and next due dates</div></div>
  @can('admin')<a class="btn btn-primary" href="{{ route('loans.create') }}">+ New loan</a>@endcan
</div>
<div class="card flush" data-dt data-dt-empty="No loans match these filters.">
  <div class="filters">
    <div class="field dt-search-field"><label for="q">Search</label><input type="search" id="q" name="q" data-dt-search placeholder="Reference, borrower…"></div>
    <div class="field"><label for="status">Status</label><select id="status" name="status" data-dt-filter="status"><option value="">All</option>
      @foreach(\App\Models\Loan::STATUSES as $k => $v)<option value="{{ $k }}">{{ $v }}</option>@endforeach</select></div>
    <div class="field"><label for="borrower_id">Borrower</label><select id="borrower_id" name="borrower_id" data-dt-filter="borrower"><option value="">All</option>
      @foreach($borrowers as $b)<option value="{{ $b->id }}">{{ $b->full_name }}</option>@endforeach</select></div>
    <div class="field"><label for="from">Start date from</label><input type="date" id="from" name="from" data-dt-filter="date" data-dt-op="gte"></div>
    <div class="field"><label for="to">to</label><input type="date" id="to" name="to" data-dt-filter="date" data-dt-op="lte"></div>
    <button type="button" class="btn btn-link" data-dt-reset>Clear</button>
  </div>
  <div class="table-wrap"><table>
    <thead><tr><th data-sort="text">Reference</th><th data-sort="text">Borrower</th><th class="num" data-sort="num">Principal</th><th data-sort="num">Rate</th><th class="num" data-sort="num">Monthly</th><th class="num" data-sort="num">Outstanding</th><th data-sort="date">Start</th><th data-sort="date">Next due</th><th data-sort="text">Status</th></tr></thead>
    <tbody>
    @forelse($loans as $l)
      @php($next = $l->status === 'active' ? $l->next_due : null)
      <tr data-status="{{ $l->display_status }}" data-borrower="{{ $l->borrower_id }}" data-date="{{ $l->start_date->toDateString() }}">
        <td><a href="{{ route('loans.show', $l) }}"><strong>{{ $l->reference }}</strong></a></td>
        <td><a href="{{ route('borrowers.show', $l->borrower_id) }}">{{ $l->borrower->full_name }}</a></td>
        <td class="num" data-v="{{ $l->principal }}">{{ money($l->principal) }}</td>
        <td data-v="{{ $l->rate_period === 'annual' ? $l->interest_rate / 12 : $l->interest_rate }}">{{ $l->rate_label }}</td>
        <td class="num" data-v="{{ $l->monthly_amortization }}">{{ money($l->monthly_amortization) }}</td>
        <td class="num" data-v="{{ $l->outstanding }}">{{ money($l->outstanding) }}</td>
        <td data-v="{{ $l->start_date->toDateString() }}">{{ $l->start_date->format('M j, Y') }}</td>
        <td data-v="{{ $next?->due_date->toDateString() ?? '9999' }}">{{ $next ? $next->due_date->format('M j, Y') : '—' }}</td>
        <td><x-status :s="$l->display_status"/></td>
      </tr>
    @empty <tr><td colspan="9" class="empty">No loans yet.</td></tr>
    @endforelse
    </tbody>
  </table></div>
</div>
@endsection
