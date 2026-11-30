<?php

declare(strict_types=1);

// Lo que el servidor del panel de desarrolladores le contesta al dueño; las páginas traen sus propias palabras.
return [
    'usage_from' => 'Usa fechas como 2026-10-01.',
    'usage_range' => 'Elige un periodo de :days días o menos.',
    'rate_task_unknown' => 'Hometown no cotiza este trabajo. Una tarifa cambia un trabajo que Hometown cotiza, no agrega uno nuevo.',
    'rate_empty' => 'Indica la tarifa por hora, las horas o ambas.',
    'rate_cap' => 'Este entorno ya tiene :cap tarifas. Quita una primero.',
    'stripe_down' => 'Stripe no respondió. Inténtalo de nuevo en un minuto.',
    'terms_tick' => 'Marca la casilla para aceptar los Términos de la API y el Acuerdo de Tratamiento de Datos.',
    'retention_confirm_zero' => 'Con 0 días se borran ahora todos los cuerpos guardados. Confirma para seguir.',
    'estimate_not_found' => 'Ninguna estimación de esta cuenta tiene ese id o request_id.',
    'signup_exists' => 'Ya tienes una cuenta de la API.',
    'signup_terms' => 'Acepta los Términos de la API y el Acuerdo de Tratamiento de Datos para abrir la cuenta.',
    'signup_region' => 'Hometown todavía no cotiza trabajos en esta región. Elige una de las regiones de la lista.',
    'cidr_invalid' => 'Cada dirección es una IP o un rango como 203.0.113.0/24.',
    'cidr_needed' => 'Durante la beta, una llave live necesita las direcciones desde las que llaman tus servidores.',
    'playground_key' => 'El playground usa una llave de prueba, de las que empiezan con hw_test_.',
    'playground_path' => 'El playground solo llama rutas bajo /v1.',
    'api_down' => 'La API no respondió. Inténtalo de nuevo en un momento.',
    'live_terms' => 'Acepta los Términos de la API y el Acuerdo de Tratamiento de Datos vigentes antes de crear una llave live.',
    'live_email' => 'Verifica tu correo antes de crear una llave live.',
    'live_phone' => 'Agrega un teléfono a tu cuenta antes de crear una llave live.',
    'live_card' => 'Una llave live necesita una tarjeta guardada. Agrégala en Facturación.',
];
