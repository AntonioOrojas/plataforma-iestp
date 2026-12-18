{{-- Variables CSS de marca: institución activa o, en su defecto, la de la plataforma. Valores validados #rrggbb. --}}
@php($b = $brandInstitute ?? null)
<style>:root{--brand:{{ $b ? $b->brandPrimary() : config('branding.primary') }};--brand-2:{{ $b ? $b->brandSecondary() : config('branding.secondary') }}}</style>
