<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    /** POST /api/login: retorna un token d'accés si les credencials són correctes. */
    public function login(Request $request): JsonResponse
    {
        $data = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ], [
            'email.required' => 'Cal indicar el correu electrònic.',
            'email.email' => 'El correu electrònic no és vàlid.',
            'password.required' => 'Cal indicar la contrasenya.',
        ]);

        $user = User::where('email', $data['email'])->first();

        // Missatge genèric: no revelem si el correu existeix o no.
        if (! $user || ! Hash::check($data['password'], $user->password)) {
            throw ValidationException::withMessages([
                'email' => ['Correu o contrasenya incorrectes.'],
            ]);
        }

        $token = $user->createToken('panell')->plainTextToken;

        return response()->json(['data' => [
            'token' => $token,
            'user' => ['id' => $user->id, 'name' => $user->name, 'email' => $user->email, 'role' => $user->role],
        ]]);
    }

    /** GET /api/me: usuari autenticat. */
    public function me(Request $request): JsonResponse
    {
        $u = $request->user();

        return response()->json(['data' => ['id' => $u->id, 'name' => $u->name, 'email' => $u->email, 'role' => $u->role]]);
    }

    /** POST /api/logout: revoca el token actual. */
    public function logout(Request $request): JsonResponse
    {
        $request->user()->currentAccessToken()->delete();

        return response()->json(['data' => ['ok' => true]]);
    }
}
