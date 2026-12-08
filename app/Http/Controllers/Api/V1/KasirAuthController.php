<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Support\ApiProblem;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class KasirAuthController extends Controller
{
    public function login(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'email' => 'required|email',
            'password' => 'required|string',
        ]);

        if (config('shared_auth.enabled')) {
            return $this->loginWithSharedIdentity($validated);
        }

        $user = User::query()
            ->where('email', $validated['email'])
            ->whereIn('role', ['kasir', 'pemilik'])
            ->first();

        if (! $user
            || (array_key_exists('is_active', $user->getAttributes()) && ! $user->is_active)
            || ! Hash::check($validated['password'], $user->password)) {
            return ApiProblem::response(
                401,
                'Autentikasi gagal',
                'Email atau kata sandi kasir tidak sesuai.',
                '/api/v1/kasir/login',
            );
        }

        $abilities = $user->role === 'pemilik' ? ['kasir', 'pemilik'] : ['kasir'];
        $token = $user->createToken($user->role, $abilities);

        return response()->json([
            'token_type' => 'Bearer',
            'access_token' => $token->plainTextToken,
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'role' => $user->role,
            ],
        ]);
    }

    /**
     * @param  array{email: string, password: string}  $credentials
     */
    private function loginWithSharedIdentity(array $credentials): JsonResponse
    {
        $user = User::query()
            ->where('email', $credentials['email'])
            ->first();

        if (! $user
            || ! $user->is_active
            || ! $user->hasServiceRole('pesanan', ['kasir', 'pemilik'])
            || ! Hash::check($credentials['password'], $user->password)) {
            return ApiProblem::response(
                401,
                'Autentikasi gagal',
                'Email atau kata sandi kasir tidak sesuai.',
                '/api/v1/kasir/login',
            );
        }

        $token = $user->createToken(
            'warung-seblak-shared-auth',
            $user->tokenAbilities(),
            now()->addMinutes((int) config('shared_auth.token_expiration_minutes', 480)),
        );

        return response()->json([
            'token_type' => 'Bearer',
            'access_token' => $token->plainTextToken,
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'role' => $user->roleFor('pesanan'),
            ],
        ]);
    }

    public function logout(Request $request): JsonResponse
    {
        $request->user()->currentAccessToken()->delete();

        return response()->json(['message' => 'Logout berhasil.']);
    }
}
