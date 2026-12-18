@props(['value'])

@php
    [$whole, $fraction] = array_pad(explode('.', (string) $value, 2), 2, '');
    $whole = ltrim($whole, '0') ?: '0';
    $whole = strrev(implode('.', str_split(strrev($whole), 3)));
    $fraction = rtrim($fraction, '0');
@endphp

Rp {{ $whole }}@if ($fraction !== '')<span>,{{ $fraction }}</span>@endif
