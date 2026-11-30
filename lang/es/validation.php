<?php

declare(strict_types=1);

// The rules the developer portal uses, in Spanish; any other rule falls back to English.
return [
    'accepted' => 'Acepta :attribute para continuar.',
    'array' => ':Attribute debe ser una lista.',
    'boolean' => ':Attribute debe ser sí o no.',
    'date_format' => ':Attribute debe tener el formato :format.',
    'email' => ':Attribute debe ser un correo válido.',
    'in' => 'El valor de :attribute no es válido.',
    'integer' => ':Attribute debe ser un número entero.',
    'ip' => ':Attribute debe ser una dirección IP.',
    'max' => [
        'array' => ':Attribute admite :max elementos como máximo.',
        'numeric' => ':Attribute no puede ser mayor que :max.',
        'string' => ':Attribute admite :max caracteres como máximo.',
    ],
    'min' => [
        'array' => ':Attribute necesita al menos :min elementos.',
        'numeric' => ':Attribute debe ser al menos :min.',
        'string' => ':Attribute necesita al menos :min caracteres.',
    ],
    'numeric' => ':Attribute debe ser un número.',
    'regex' => 'El formato de :attribute no es válido.',
    'required' => 'Falta :attribute.',
    'required_with' => 'Falta :attribute cuando hay :values.',
    'size' => [
        'string' => ':Attribute debe tener :size caracteres.',
    ],
    'string' => ':Attribute debe ser texto.',
    'url' => ':Attribute debe ser una URL válida.',

    'attributes' => [
        'name' => 'el nombre',
        'from' => 'la fecha de inicio',
        'to' => 'la fecha final',
        'region' => 'la región',
        'locale' => 'el idioma',
        'billing_email' => 'el correo de facturación',
        'legal_name' => 'la razón social',
        'tax_id' => 'la identificación fiscal',
        'line1' => 'la dirección',
        'line2' => 'la segunda línea de la dirección',
        'city' => 'la ciudad',
        'postal_code' => 'el código postal',
        'country' => 'el país',
        'monthly_cap' => 'el tope mensual',
        'auto_topup_threshold' => 'el umbral de recarga',
        'auto_topup_pack' => 'el paquete de recarga',
        'pack' => 'el paquete',
        'retention_days' => 'los días',
        'hourly_rate' => 'la tarifa por hora',
        'url' => 'la URL',
        'description' => 'la descripción',
        'events' => 'los eventos',
        'environment' => 'el entorno',
        'cidrs' => 'las direcciones',
        'key' => 'la llave',
        'accept' => 'los términos',
        'accept_terms' => 'los términos',
    ],
];
