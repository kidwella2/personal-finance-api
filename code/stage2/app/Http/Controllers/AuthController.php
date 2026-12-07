<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class AuthController extends Controller
{
    public function login(Request $request): JsonResponse
    {
        $input = json_decode($request->getContent());
        if (! is_object($input) || ! isset($input->username, $input->password)
            || ! is_scalar($input->username) || ! is_scalar($input->password)) {
            return response()->json(['error' => 'Username and password required'], 400);
        }

        $user = User::where('username', (string) $input->username)->first();
        if (! $user || ! Hash::check((string) $input->password, $user->password)) {
            return response()->json(['error' => 'Invalid username or password'], 401);
        }

        return response()->json([
            'message' => 'Login successful',
            'token' => Str::after($user->createToken('api-token', ['*'], now()->addHour())->plainTextToken, '|'),
            'user' => $input->username,
            'expires_in' => 3600,
        ]);
    }
}
