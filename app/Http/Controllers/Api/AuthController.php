<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\TenantService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class AuthController extends Controller
{
   
    // For login and generate Access Token
    public function login(Request $request)
    {   
        $request->validate([
            'client_code' => 'required|string',
            'email'       => 'required|email',
            'password'    => 'required|string',
        ]);

        try {
            $client = TenantService::configure($request->client_code);
        } catch (\RuntimeException $e) {
            return response()->json(['message' => 'Invalid client code'], 404);
        }

        $user = User::on('tenant')->where('email', $request->email)->first();

        if (! $user || ! Hash::check($request->password, $user->password)) {
            return response()->json(['message' => 'Invalid credentials'], 401);
        }

        $token = $user->createToken('auth_token')->plainTextToken;

        return response()->json([
            'message'     => 'Login successful',
            'client_code' => $client->client_code,
            'user'        => $user,
            'token'       => $token,
            'token_type'  => 'Bearer',
        ]);
    }



    
    public function me(Request $request)
    {
        return response()->json($request->user());
    }

    public function logout(Request $request)
    {
        $request->user()->currentAccessToken()->delete();

        return response()->json(['message' => 'Logged out successfully']);
    }
}