<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Routing\Controller;

class BroadcastController extends Controller
{
    public function authenticate(Request $request)
    {
        // Verificar si el usuario está autenticado
        if (!$request->user()) {
            return response('Unauthorized.', 401);
        }

        $channels = (array) $request->channels;

        $data = [];

        foreach ($channels as $channel) {
            // Permitir a admins unirse al canal de seguridad
            if ($channel === 'private-seguridad' && $request->user()->rol === 'admin') {
                $data['channels'][$channel] = ['subscription_allowed' => true];
            } elseif (str_starts_with($channel, 'private-App.Models.User.') && 
                      str_ends_with($channel, '.' . $request->user()->id)) {
                $data['channels'][$channel] = ['subscription_allowed' => true];
            } else {
                $data['channels'][$channel] = ['subscription_allowed' => false];
            }
        }

        return response()->json($data);
    }
}