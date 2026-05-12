<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class AuthController extends Controller
{
    public function login(Request $request)
    {
        $credentials = $request->validate([
            'email'    => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        $user = User::where('email', $credentials['email'])->first();

        if (!$user || !Hash::check($credentials['password'], $user->password)) {
            return response()->json([
                'message' => 'Credenciales inválidas.'
            ], 401);
        }

        if (!$user->is_active) {
            return response()->json([
                'message' => 'Tu cuenta está desactivada. Contacta al administrador.'
            ], 403);
        }

        $user->tokens()->delete();

        $token = $user->createToken('clinica-spa')->plainTextToken;

        return response()->json([
            'user'  => method_exists($user, 'toAuthArray') ? $user->toAuthArray() : $user,
            'token' => $token,
        ]);
    }

    public function logout(Request $request)
    {
        $request->user()?->currentAccessToken()?->delete();

        return response()->json([
            'message' => 'Sesión cerrada correctamente.'
        ]);
    }

    public function me(Request $request)
    {
        $user = $request->user();

        return response()->json(
            method_exists($user, 'toAuthArray') ? $user->toAuthArray() : $user
        );
    }

    public function refresh(Request $request)
    {
        $user = $request->user();

        $user?->currentAccessToken()?->delete();
        $token = $user->createToken('clinica-spa')->plainTextToken;

        return response()->json([
            'user'  => method_exists($user, 'toAuthArray') ? $user->toAuthArray() : $user,
            'token' => $token,
        ]);
    }
}