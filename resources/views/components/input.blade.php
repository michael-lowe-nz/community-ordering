@props(['disabled' => false])

<input {{ $disabled ? 'disabled' : '' }} {!! $attributes->merge(['class' => 'border-slate-300 focus:border-ink-500 focus:ring-ink-500 rounded-md shadow-sm']) !!}>
