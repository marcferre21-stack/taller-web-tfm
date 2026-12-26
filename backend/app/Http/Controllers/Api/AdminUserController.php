<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Laravel\Sanctum\PersonalAccessToken;

/**
 * Comptes del personal (administrador i mecànic): només l'administrador els gestiona.
 *
 * Els clients no tenen compte, així que tots els usuaris d'aquesta taula són personal.
 * Un administrador no pot canviar-se el rol ni esborrar el seu propi compte: així
 * sempre en queda almenys un amb permís per gestionar la resta.
 */
class AdminUserController extends Controller
{
    private const ROLES = ['admin', 'mecanic'];

    private function present(User $u, int $currentId): array
    {
        return [
            'id' => $u->id,
            'name' => $u->name,
            'email' => $u->email,
            'role' => $u->role,
            'created_at' => $u->created_at?->toIso8601String(),
            'is_current' => $u->id === $currentId,
        ];
    }

    /** @return array<string, string> */
    private function messages(): array
    {
        return [
            'name.required' => 'Cal indicar el nom.',
            'name.min' => 'El nom és massa curt.',
            'name.max' => 'El nom no pot passar de 120 caràcters.',
            'email.required' => 'Cal indicar el correu electrònic.',
            'email.email' => 'El correu electrònic no és vàlid.',
            'email.unique' => 'Ja hi ha un compte amb aquest correu.',
            'role.required' => 'Cal triar el rol.',
            'role.in' => 'El rol no és vàlid.',
            'password.required' => 'Cal indicar una contrasenya.',
            'password.min' => 'La contrasenya ha de tenir almenys 12 caràcters.',
            'password.max' => 'La contrasenya no pot passar de 100 caràcters.',
        ];
    }

    /** El correu es desa sempre en minúscules i sense espais. */
    private function normalizeEmail(Request $request): void
    {
        if (is_string($request->input('email'))) {
            $request->merge(['email' => Str::lower(trim($request->input('email')))]);
        }
    }

    /** Tanca les sessions d'un usuari (tokens), menys la que s'està fent servir ara, si és la seva. */
    private function revokeTokens(User $user, Request $request): void
    {
        $current = $request->user()->id === $user->id ? $request->user()->currentAccessToken() : null;
        $keep = $current instanceof PersonalAccessToken ? $current->id : null;

        $user->tokens()->when($keep, fn ($q) => $q->where('id', '!=', $keep))->delete();
    }

    /** GET /api/admin/users */
    public function index(Request $request): JsonResponse
    {
        $users = User::query()->orderBy('name')->orderBy('id')->get();
        $me = $request->user()->id;

        return response()->json(['data' => $users->map(fn (User $u) => $this->present($u, $me))]);
    }

    /** POST /api/admin/users: crea un compte de personal (per exemple, el del tribunal). */
    public function store(Request $request): JsonResponse
    {
        $this->normalizeEmail($request);
        $data = $request->validate([
            'name' => ['required', 'string', 'min:2', 'max:120'],
            'email' => ['required', 'email', 'max:190', Rule::unique('users', 'email')],
            'role' => ['required', Rule::in(self::ROLES)],
            'password' => ['required', 'string', 'min:12', 'max:100'],
        ], $this->messages());

        $user = new User;
        $user->name = trim($data['name']);
        $user->email = $data['email'];
        $user->role = $data['role'];
        $user->password = $data['password']; // el model el guarda xifrat
        $user->save();

        return response()->json(['data' => $this->present($user, $request->user()->id)], 201);
    }

    /** PUT /api/admin/users/{user}: nom, correu i rol; la contrasenya només si s'envia. */
    public function update(Request $request, User $user): JsonResponse
    {
        $this->normalizeEmail($request);
        $data = $request->validate([
            'name' => ['required', 'string', 'min:2', 'max:120'],
            'email' => ['required', 'email', 'max:190', Rule::unique('users', 'email')->ignore($user->id)],
            'role' => ['required', Rule::in(self::ROLES)],
            'password' => ['nullable', 'string', 'min:12', 'max:100'],
        ], $this->messages());

        if ($user->id === $request->user()->id && $data['role'] !== $user->role) {
            return response()->json([
                'message' => 'No pots canviar el teu propi rol.',
                'errors' => ['role' => ['No pots canviar el teu propi rol.']],
            ], 422);
        }

        $user->name = trim($data['name']);
        $user->email = $data['email'];
        $user->role = $data['role'];
        if (filled($data['password'] ?? null)) {
            $user->password = $data['password'];
        }
        $user->save();

        // Amb una contrasenya nova, les sessions obertes d'aquest compte deixen de ser vàlides.
        if (filled($data['password'] ?? null)) {
            $this->revokeTokens($user, $request);
        }

        return response()->json(['data' => $this->present($user, $request->user()->id)]);
    }

    /** DELETE /api/admin/users/{user}: les cites i pressupostos que va gestionar queden sense responsable. */
    public function destroy(Request $request, User $user): JsonResponse
    {
        if ($user->id === $request->user()->id) {
            return response()->json(['message' => 'No pots esborrar el teu propi compte.'], 422);
        }

        $user->tokens()->delete();
        $user->delete();

        return response()->json(['data' => ['ok' => true]]);
    }
}
