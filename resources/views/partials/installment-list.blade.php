<div class="table-wrap"><table>
  <thead><tr><th>Due</th><th>Borrower / Loan</th><th class="num">Due amount</th><th class="num">Unpaid</th><th>Status</th></tr></thead>
  <tbody>
  @forelse($items as $i)
    <tr>
      <td style="white-space:nowrap">{{ $i->due_date->format('M j, Y') }}@if($i->status === 'overdue')<div class="small" style="color:var(--bad)">{{ $i->due_date->diffInDays(today()) }} days late</div>@endif</td>
      <td><a href="{{ route('loans.show', $i->loan_id) }}">{{ $i->loan->borrower->full_name }}</a><div class="small muted">{{ $i->loan->reference }} · #{{ $i->number }}</div></td>
      <td class="num">{{ money($i->amount_due) }}</td>
      <td class="num">{{ money($i->balance) }}</td>
      <td><x-status :s="$i->status"/></td>
    </tr>
  @empty <tr><td colspan="5" class="empty">{{ $empty }}</td></tr>
  @endforelse
  </tbody>
  @if($items->count())<tfoot><tr><td colspan="3">Total unpaid</td><td class="num">{{ money($items->sum(fn ($i) => (float) $i->balance)) }}</td><td></td></tr></tfoot>@endif
</table></div>
