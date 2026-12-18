{{-- Crédito del proveedor de la plataforma (Intermovil Tec). --}}
@php($vlogo = config($light ?? false ? 'branding.vendor_logo_light' : 'branding.vendor_logo'))
<a href="{{ config('branding.vendor_url') }}" target="_blank" rel="noopener" class="vendor-credit {{ $class ?? '' }}">
  <span>Una solución de</span>
  @if($vlogo && is_file(public_path($vlogo)))<img src="{{ asset($vlogo) }}" alt="{{ config('branding.vendor_name') }}" height="22">@else<strong>{{ config('branding.vendor_name') }}</strong>@endif
</a>
