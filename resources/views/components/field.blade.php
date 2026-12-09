@props(['name', 'label', 'hint' => null, 'class' => ''])
<div class="field {{ $class }} {{ $errors->has($name) ? 'has-error' : '' }}">
  <label for="{{ $name }}">{{ $label }}</label>
  {{ $slot }}
  @if($hint)<div class="hint">{{ $hint }}</div>@endif
  @error($name)<div class="error" role="alert">{{ $message }}</div>@enderror
</div>
