@extends('layouts.app')
@section('title', 'Borrowers')
@section('content')
<div class="page-head">
  <div><h1>Borrowers</h1><div class="sub">Borrower accounts and their loan history</div></div>
  @can('admin')<a class="btn btn-primary" href="{{ route('borrowers.create') }}">+ New borrower</a>@endcan
</div>
<div class="card flush" data-dt data-dt-empty="No borrowers match these filters.">
  <div class="filters">
    <div class="field dt-search-field"><label for="q">Search</label><input type="search" id="q" name="q" data-dt-search placeholder="Name, phone, email, address…"></div>
    <div class="field"><label for="status">Status</label>
      <select id="status" name="status" data-dt-filter="status"><option value="">All</option>
        @foreach(['active' => 'Active', 'inactive' => 'Inactive'] as $k => $v)<option value="{{ $k }}">{{ $v }}</option>@endforeach
      </select></div>
    <button type="button" class="btn btn-link" data-dt-reset>Clear</button>
  </div>
  <div class="table-wrap"><table>
    <thead><tr><th data-sort="text">Name</th><th data-sort="text">Contact</th><th data-sort="date">Registered</th><th class="num" data-sort="num">Loans</th><th class="num" data-sort="num">Total paid</th><th class="num" data-sort="num">Outstanding</th><th data-sort="text">Status</th></tr></thead>
    <tbody>
    @forelse($borrowers as $b)
      @php($out = ($b->payable_sum ?? 0) - ($b->paid_sum ?? 0))
      <tr data-status="{{ $b->status }}">
        <td><a href="{{ route('borrowers.show', $b) }}"><strong>{{ $b->full_name }}</strong></a><div class="small muted">{{ $b->address }}</div></td>
        <td>{{ $b->contact_number }}<div class="small muted">{{ $b->email }}</div></td>
        <td data-v="{{ $b->registered_at->toDateString() }}">{{ $b->registered_at->format('M j, Y') }}</td>
        <td class="num" data-v="{{ $b->loans_count }}">{{ $b->loans_count }} <span class="small muted">({{ $b->active_loans_count }} active)</span></td>
        <td class="num" data-v="{{ $b->paid_sum ?? 0 }}">{{ money($b->paid_sum ?? 0) }}</td>
        <td class="num" data-v="{{ $out }}">{{ money($out) }}</td>
        <td><x-status :s="$b->status"/></td>
      </tr>
    @empty <tr><td colspan="7" class="empty">No borrowers yet.</td></tr>
    @endforelse
    </tbody>
  </table></div>
</div>
@endsection
