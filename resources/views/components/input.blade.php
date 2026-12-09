@props(['disabled' => false])

<input {{ $disabled ? 'disabled' : '' }} {!! $attributes->merge(['class' => 'border-slate-300 focus:border-harbour-500 focus:ring-harbour-500 rounded-md shadow-sm']) !!}>
