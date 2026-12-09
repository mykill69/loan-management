{{-- $withPayments: include paid amount & status columns (statement) or not (Annex A at signing) --}}
<table class="sched {{ $compact ?? false ? 'compact' : '' }}">
  <thead><tr>
    <th>#</th><th>Due date</th><th class="num">Beginning</th><th class="num">Principal</th><th class="num">Interest</th><th class="num">Amortization</th><th class="num">Ending balance</th>
    @if($withPayments)<th class="num">Paid</th><th>Status</th>@endif
  </tr></thead>
  <tbody>
  @foreach($rows ?? $loan->installments as $i)
    <tr class="{{ $withPayments && $i->status === 'paid' ? 'paid' : '' }}">
      <td>{{ $i->number }}</td><td>{{ $i->due_date->format('M j, Y') }}</td>
      <td class="num">{{ money($i->beginning_balance, false) }}</td><td class="num">{{ money($i->principal_due, false) }}@if((float) ($i->extra_principal ?? 0) > 0)<br><span style="font-size:6.5pt;color:#0E8158">+{{ money($i->extra_principal, false) }} extra</span>@endif</td>
      <td class="num">{{ money($i->interest_due, false) }}</td><td class="num"><strong>{{ money($i->amount_due, false) }}</strong></td>
      <td class="num">{{ money($i->ending_balance, false) }}</td>
      @if($withPayments)<td class="num">{{ money($i->amount_paid, false) }}</td><td>{{ \App\Models\Installment::STATUSES[$i->status] ?? ucfirst($i->status) }}</td>@endif
    </tr>
  @endforeach
  </tbody>
  <tfoot><tr>
    <td colspan="3">Totals</td><td class="num">{{ money($loan->principal, false) }}</td><td class="num">{{ money($totals['interest'] ?? $loan->total_interest, false) }}</td>
    <td class="num">{{ money($totals['payable'] ?? $loan->total_payable, false) }}</td><td></td>
    @if($withPayments)<td class="num">{{ money($loan->total_paid, false) }}</td><td></td>@endif
  </tr></tfoot>
</table>
