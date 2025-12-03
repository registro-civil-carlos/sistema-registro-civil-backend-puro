<?php

use Illuminate\Support\Facades\Broadcast;

// Canal público para notificaciones de seguridad
Broadcast::channel('seguridad', function ($user) {
    // Permitir a administradores ver notificaciones de seguridad
    return $user && $user->rol === 'admin';
});

// Canal para notificaciones específicas del usuario
Broadcast::channel('App.Models.User.{id}', function ($user, $id) {
    return (int) $user->id === (int) $id;
});