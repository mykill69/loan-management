@extends('layouts.app')
@section('title', 'Accounts & Activity')
@section('content')
<div class="page-head"><div><h1>Accounts &amp; Activity</h1><div class="sub">Admin: full access. Staff: view borrowers and loans, record payments.</div></div></div>
<div class="grid g-2">
  <div class="card flush">
    <div class="card-head"><h2>User accounts</h2></div>
    <div class="table-wrap"><table>
      <thead><tr><th>Name</th><th>Role</th><th>Status</th><th></th></tr></thead>
      <tbody>@foreach($users as $u)
        <tr><td>{{ $u->name }}<div class="small muted">{{ $u->email }}</div></td><td><x-status :s="$u->role"/></td><td><x-status :s="$u->is_active ? 'active' : 'inactive'"/></td>
          <td>@unless($u->is(auth()->user()))
            <form method="POST" action="{{ route('users.update', $u) }}" data-confirm="{{ $u->is_active ? 'Deactivate' : 'Activate' }} {{ $u->name }}?" @if($u->is_active) data-confirm-danger @endif>@csrf @method('PUT')
              <input type="hidden" name="role" value="{{ $u->role }}"><input type="hidden" name="is_active" value="{{ $u->is_active ? 0 : 1 }}">
              <button class="btn btn-outline btn-sm" type="submit">{{ $u->is_active ? 'Deactivate' : 'Activate' }}</button></form>
          @endunless</td></tr>
      @endforeach</tbody>
    </table></div>
  </div>
  <form method="POST" action="{{ route('users.store') }}" class="card">
    @csrf
    <h2>Add account</h2>
    <div class="form-grid">
      <x-field name="name" label="Name *" class="full"><input type="text" id="name" name="name" value="{{ old('name') }}" required></x-field>
      <x-field name="email" label="Email *"><input type="email" id="email" name="email" value="{{ old('email') }}" required></x-field>
      <x-field name="role" label="Role *"><select id="role" name="role"><option value="staff">Staff</option><option value="admin" @selected(old('role') === 'admin')>Admin</option></select></x-field>
      <x-field name="password" label="Password *" hint="At least 8 characters."><input type="password" id="password" name="password" required autocomplete="new-password"></x-field>
      <x-field name="password_confirmation" label="Confirm password *"><input type="password" id="password_confirmation" name="password_confirmation" required autocomplete="new-password"></x-field>
    </div>
    <button class="btn btn-primary" type="submit" style="margin-top:1rem">Create account</button>
  </form>
</div>
<div class="card flush">
  <div class="card-head"><h2>Recent activity</h2><span class="small muted">Last 50 actions</span></div>
  <div class="table-wrap"><table>
    <thead><tr><th>When</th><th>User</th><th>Action</th><th>Description</th></tr></thead>
    <tbody>@forelse($logs as $log)
      <tr><td class="small" style="white-space:nowrap">{{ $log->created_at->format('M j, Y g:i A') }}</td><td>{{ $log->user->name ?? 'System' }}</td><td><code class="small">{{ $log->action }}</code></td>
        <td>@if($log->subject_type === 'loan')<a href="{{ route('loans.show', $log->subject_id) }}">{{ $log->description }}</a>@else{{ $log->description }}@endif</td></tr>
    @empty <tr><td colspan="4" class="empty">No activity yet.</td></tr>@endforelse</tbody>
  </table></div>
</div>
@endsection
