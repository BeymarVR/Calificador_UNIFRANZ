<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Laravel\Socialite\Facades\Socialite;

class GoogleAuthController extends Controller
{
    public function redirectToGoogle()
    {
        return Socialite::driver('google')->redirect();
    }

    public function handleGoogleCallback(Request $request)
    {
        try {
            $googleUser = Socialite::driver('google')->user();
            
            // Verificar que el correo sea institucional
            $email = $googleUser->getEmail();
            if (!str_ends_with($email, '@unifranz.edu.bo')) {
                return redirect('/login')->with('error', 'Solo se permiten correos institucionales @unifranz.edu.bo');
            }

            // Buscar o crear usuario
            $user = User::where('email', $email)->first();

            if (!$user) {
                // Determinar si es admin basado en el correo (puedes ajustar esta lógica)
                $isAdmin = $this->isAdminEmail($email);
                
                $user = User::create([
                    'google_id' => $googleUser->getId(),
                    'name' => $googleUser->getName(),
                    'email' => $email,
                    'avatar' => $googleUser->getAvatar(),
                    'email_verified_at' => now(),
                    'role' => $isAdmin ? 'admin' : 'user'
                ]);
            } else {
                // Actualizar datos de Google
                $user->google_id = $googleUser->getId();
                $user->avatar = $googleUser->getAvatar();
                $user->save();
            }

            // Iniciar sesión
            Auth::login($user);

            // Redirigir según el rol - IMPORTANTE: Redirigir a la ruta de Vue
            if ($user->role === 'admin') {
                return redirect('/admin/dashboard');
            }

            // Para usuarios normales, verificar si tienen sede
            if (!$user->sede_id) {
                return redirect('/ubicacion');
            }

            return redirect('/areas');

        } catch (\Exception $e) {
            Log::error('Error en login Google: ' . $e->getMessage());
            return redirect('/login')->with('error', 'Error al iniciar sesión con Google');
        }
    }

    /**
     * Determinar si el correo es de administrador
     * Puedes ajustar esta lógica según tus necesidades
     */
    private function isAdminEmail($email)
    {
        // Ejemplo: si el correo contiene "admin" o está en una lista de admins
        $adminEmails = [
            'admin@unifranz.edu.bo',
            'sistemas@unifranz.edu.bo',
            'ti@unifranz.edu.bo',
            'lpze.beymarjesus.villca.rh@unifranz.edu.bo'
        ];
        
        return in_array($email, $adminEmails) || str_contains($email, 'admin');
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        
        return redirect('/');
    }
}