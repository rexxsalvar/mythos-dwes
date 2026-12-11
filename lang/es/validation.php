<?php

return [
    'required' => 'El campo :attribute es obligatorio.',
    'string' => 'El campo :attribute debe ser un texto.',
    'email' => 'Introduce un correo electrónico válido.',
    'unique' => 'Ese :attribute ya está registrado.',
    'confirmed' => 'La confirmación de :attribute no coincide.',
    'boolean' => 'El campo :attribute debe ser una opción válida.',
    'integer' => 'El campo :attribute debe ser un número entero.',
    'in' => 'Selecciona una opción válida para :attribute.',
    'exists' => 'La opción seleccionada para :attribute no existe.',
    'date_format' => 'El campo :attribute debe contener una fecha válida.',
    'after_or_equal' => 'La fecha hasta no puede ser anterior a la fecha desde.',
    'alpha_dash' => 'El campo :attribute solo puede contener letras, números, guiones y guiones bajos.',
    'gte' => ['numeric' => 'El campo :attribute debe ser mayor o igual que :value.'],
    'regex' => 'El formato de :attribute no es válido.',
    'max' => ['string' => 'El campo :attribute no puede superar :max caracteres.'],
    'min' => ['string' => 'El campo :attribute debe tener al menos :min caracteres.', 'numeric' => 'El campo :attribute debe ser como mínimo :min.'],
    'password' => [
        'letters' => 'La contraseña debe contener al menos una letra.',
        'numbers' => 'La contraseña debe contener al menos un número.',
    ],
    'attributes' => [
        'name' => 'nombre', 'email' => 'correo electrónico', 'password' => 'contraseña',
        'phone' => 'teléfono', 'preferred_locale' => 'idioma preferido', 'remember' => 'recordarme',
        'from' => 'desde', 'until' => 'hasta', 'room_id' => 'sala',
        'slug' => 'identificador público', 'description' => 'descripción', 'duration_minutes' => 'duración',
        'min_players' => 'mínimo de personas', 'max_players' => 'máximo de personas', 'experience_id' => 'experiencia',
        'capacity' => 'aforo', 'location' => 'ubicación', 'status' => 'estado', 'locale' => 'idioma',
        'month' => 'mes', 'location_id' => 'local', 'reservation_status' => 'estado de la reserva',
    ],
];
