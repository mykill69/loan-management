<a href="{{ auth()->check() ? route('dashboard') : url('/') }}" class="brand" aria-label="{{ config('app.name') }} home">
  <span class="brand-mark"><x-icon name="mark"/></span>
  <span class="brand-name">Loan<em>Desk</em></span>
</a>
