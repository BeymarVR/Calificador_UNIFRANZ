<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;


class UserController extends Controller
{
    public function assignSede(Request $request)
    {
        $request->validate([
            'sede_id' => 'required|exists:sedes,id'
        ]);

        $user = Auth::user();
        if (!$user) {
            return response()->json(['error' => 'Usuario no autenticado'], 401);
        }
        $user->sede_id = $request->sede_id;
        $user->save();
        return response()->json(['message' => 'Sede asignada correctamente']);
    }
}