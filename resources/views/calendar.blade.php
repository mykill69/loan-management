@extends('layouts.app')
@section('title', 'Due Date Calendar')
@section('content')
<div class="page-head">
  <div><h1>Due Date Calendar</h1><div class="sub">Installments from the generated repayment schedules</div></div>
  <div class="actions" style="align-items:center" id="cal-nav" data-live-region>
    <a class="btn btn-outline" href="{{ route('calendar', ['month' => $month->copy()->subMonth()->format('Y-m')]) }}" aria-label="Previous month" data-live-link>‹ Prev</a>
    <form method="GET" action="{{ route('calendar') }}" data-live><input type="month" name="month" value="{{ $month->format('Y-m') }}" aria-label="Choose month" style="width:auto"></form>
    <a class="btn btn-outline" href="{{ route('calendar', ['month' => $month->copy()->addMonth()->format('Y-m')]) }}" aria-label="Next month" data-live-link>Next ›</a>
    <a class="btn btn-link" href="{{ route('calendar') }}" data-live-link>Today</a>
  </div>
</div>

<div class="card flush" id="cal-grid" data-live-region>
  <div class="card-head"><h2>{{ $month->format('F Y') }}</h2>
    <div class="legend"><x-status s="unpaid"/> <x-status s="partial"/> <x-status s="paid"/> <x-status s="overdue"/></div></div>
  <div class="cal">
    @foreach(['Sun','Mon','Tue','Wed','Thu','Fri','Sat'] as $d)<div class="dow">{{ $d }}</div>@endforeach
    @for($day = $gridStart->copy(); $day <= $gridEnd; $day->addDay())
      <div class="day {{ $day->month !== $month->month ? 'out' : '' }} {{ $day->isToday() ? 'today' : '' }}">
        <span class="d">{{ $day->day }}</span>
        @foreach($byDay[$day->toDateString()] ?? [] as $i)
          <a class="cal-item s-{{ $i->status }}" href="{{ route('loans.show', $i->loan_id) }}" title="{{ $i->loan->borrower->full_name }} · {{ $i->loan->reference }} #{{ $i->number }} · {{ \App\Models\Installment::STATUSES[$i->status] }}">
            <strong>{{ money($i->amount_due) }}</strong>
            <span class="who"><br>{{ \Illuminate\Support\Str::limit($i->loan->borrower->full_name, 18) }}<br>{{ $i->loan->reference }}</span>
          </a>
        @endforeach
      </div>
    @endfor
  </div>
</div>

<div>
  <div class="card flush">
    <div class="card-head"><h2>Overdue payments</h2><span class="badge b-overdue">{{ $overdue->count() }}</span></div>
    @include('partials.installment-list', ['items' => $overdue, 'empty' => 'No overdue installments.'])
  </div>
  <div class="card flush">
    <div class="card-head"><h2>Upcoming (next 30 days)</h2><span class="badge b-unpaid">{{ $upcoming->count() }}</span></div>
    @include('partials.installment-list', ['items' => $upcoming, 'empty' => 'Nothing due in the next 30 days.'])
  </div>
</div>
@endsection
