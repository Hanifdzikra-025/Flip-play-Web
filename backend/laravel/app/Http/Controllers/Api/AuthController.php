<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use PHPOpenSourceSaver\JWTAuth\JWTGuard;

class AuthController extends Controller
{
    public function register(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        $user = User::create($validated);

        return response()->json([
            'message' => 'User registered successfully',
            'user' => $user,
        ], JsonResponse::HTTP_CREATED);
    }

    public function login(Request $request): JsonResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'string', 'email'],
            'password' => ['required', 'string'],
        ]);

        $guard = $this->jwtGuard();
        $token = $guard->attempt($credentials);

        if (! is_string($token)) {
            return response()->json([
                'message' => 'Invalid email or password',
            ], JsonResponse::HTTP_UNAUTHORIZED);
        }

        $user = $guard->user();

        if (! $user instanceof User) {
            $guard->logout();

            return response()->json([
                'message' => 'Invalid email or password',
            ], JsonResponse::HTTP_UNAUTHORIZED);
        }

        return response()->json([
            'message' => 'Login successfully',
            'user' => $user,
            'token' => $token,
        ]);
    }

    public function me(Request $request): JsonResponse
    {
        $user = $request->user('api');

        if (! $user instanceof User) {
            return response()->json(['message' => 'Unauthenticated.'], JsonResponse::HTTP_UNAUTHORIZED);
        }

        return response()->json(['user' => $user], JsonResponse::HTTP_OK);
    }

    public function logout(): JsonResponse
    {
        $this->jwtGuard()->logout();

        return response()->json(['message' => 'Successfully logged out']);
    }

    private function jwtGuard(): JWTGuard
    {
        $guard = Auth::guard('api');

        if (! $guard instanceof JWTGuard) {
            throw new \LogicException('The api guard must use the JWT driver.');
        }

        return $guard;
    }
}
