<?php

/*
 * Marca de la plataforma (proveedor). Cada institución tiene además su propia marca
 * (logo, colores y mensaje de bienvenida) en institutes.logo_path / settings.brand.
 */
return [
    'platform_name' => env('BRAND_PLATFORM_NAME', 'Plataforma Educativa'),
    'platform_tagline' => env('BRAND_PLATFORM_TAGLINE', 'Gestión académica para institutos de educación superior'),

    'vendor_name' => env('BRAND_VENDOR_NAME', 'Intermovil Tec'),
    'vendor_url' => env('BRAND_VENDOR_URL', 'https://intermoviltec.com'),
    // Ruta relativa a public/. Si el archivo no existe se muestra solo el nombre.
    'vendor_logo' => env('BRAND_VENDOR_LOGO', 'img/intermoviltec/logo.png'),
    'vendor_logo_light' => env('BRAND_VENDOR_LOGO_LIGHT', 'img/intermoviltec/logo-claro.png'),

    // Datos semilla: false = la plataforma arranca vacía (solo superadmin) y las instituciones
    // se registran desde el módulo Instituciones. true = carga las 8 IESTP del TDR San Martín + demo.
    'seed_demo' => (bool) env('SEED_DEMO', env('APP_ENV') !== 'production'),
    'superadmin_email' => env('PLATFORM_SUPERADMIN_EMAIL', 'superadmin@plataforma-iestp.pe'),

    // Colores por defecto de la plataforma (instituciones sin marca propia).
    'primary' => env('BRAND_PRIMARY', '#0f4c81'),
    'secondary' => env('BRAND_SECONDARY', '#0b1f33'),
];
