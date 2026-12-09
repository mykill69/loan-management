@extends('layouts.app')
@section('title', $borrower->exists ? 'Edit borrower' : 'New borrower')
@section('content')
<div class="page-head"><h1>{{ $borrower->exists ? 'Edit borrower' : 'New borrower' }}</h1></div>
<form method="POST" action="{{ $borrower->exists ? route('borrowers.update', $borrower) : route('borrowers.store') }}" class="card" style="max-width:860px">
  @csrf @if($borrower->exists) @method('PUT') @endif
  <div class="form-grid">
    <x-field name="full_name" label="Full name *" class="full"><input type="text" id="full_name" name="full_name" value="{{ old('full_name', $borrower->full_name) }}" required maxlength="255"></x-field>
    <x-field name="contact_number" label="Contact number *"><input type="text" id="contact_number" name="contact_number" value="{{ old('contact_number', $borrower->contact_number) }}" required maxlength="50" inputmode="tel"></x-field>
    <x-field name="email" label="Email (optional)"><input type="email" id="email" name="email" value="{{ old('email', $borrower->email) }}" maxlength="255"></x-field>
    <x-field name="address" label="Address *" class="full"><input type="text" id="address" name="address" value="{{ old('address', $borrower->address) }}" required maxlength="255"></x-field>
    <x-field name="registered_at" label="Date registered *"><input type="date" id="registered_at" name="registered_at" value="{{ old('registered_at', $borrower->registered_at?->toDateString()) }}" required></x-field>
    <x-field name="status" label="Status *"><select id="status" name="status">
      @foreach(['active' => 'Active', 'inactive' => 'Inactive'] as $k => $v)<option value="{{ $k }}" @selected(old('status', $borrower->status) === $k)>{{ $v }}</option>@endforeach
    </select></x-field>
    <x-field name="notes" label="Notes (optional)" class="full"><textarea id="notes" name="notes" maxlength="2000">{{ old('notes', $borrower->notes) }}</textarea></x-field>
  </div>
  <div class="actions" style="margin-top:1.25rem">
    <button class="btn btn-primary" type="submit">Save borrower</button>
    <a class="btn btn-outline" href="{{ $borrower->exists ? route('borrowers.show', $borrower) : route('borrowers.index') }}">Cancel</a>
  </div>
</form>
@endsection
