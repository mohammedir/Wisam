@php
    $kind = $kind ?? 'text';
    $current = old($field, $value ?? '');
    $needed = str_contains($attrs ?? '', 'required');
    $options = $kind === 'clock' ? time_options((string) $current) : ($options ?? []);
@endphp
@if ($kind === 'choice')
<fieldset class="choice {{ $css ?? '' }}"><legend>{{ $label }}</legend>
    @foreach ($options as $key => $text)
        <label><input type="radio" name="{{ $field }}" value="{{ $key }}" @checked((string) $key === (string) ($current ?: array_key_first($options)))><span>{{ $text }}</span></label>
    @endforeach
</fieldset>
@else
<label class="{{ $css ?? '' }}"><span>{{ $label }}@if ($needed) <i class="need">مطلوب</i>@endif</span>
@if ($kind === 'select' || $kind === 'clock')
    <select name="{{ $field }}" id="{{ $field }}" {!! $attrs ?? '' !!}>
        @foreach ($options as $key => $text)
            <option value="{{ $key }}" @selected((string) $key === (string) $current)>{{ $text }}</option>
        @endforeach
    </select>
@elseif ($kind === 'textarea')
    <textarea name="{{ $field }}" id="{{ $field }}" rows="2">{{ $current }}</textarea>
@else
    <input type="{{ $kind }}" name="{{ $field }}" id="{{ $field }}" value="{{ $kind === 'password' ? '' : $current }}" {!! $kind === 'number' ? 'step="any" inputmode="decimal"' : '' !!} {!! $attrs ?? '' !!}>
@endif
@if (! empty($hint))<small class="mut">{{ $hint }}</small>@endif
@if ($errors->has($field))<small class="bad">{{ $errors->first($field) }}</small>@endif
</label>
@endif
