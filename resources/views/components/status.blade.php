@props(['s'])
@php($labels = \App\Models\Loan::STATUSES + \App\Models\Installment::STATUSES + ['inactive' => 'Inactive', 'voided' => 'Voided', 'admin' => 'Admin', 'staff' => 'Staff'])
<span class="badge b-{{ $s }}">{{ $labels[$s] ?? ucfirst($s) }}</span>
