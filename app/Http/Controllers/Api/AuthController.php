<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ApiToken;
use App\Models\DeviceToken;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class AuthController extends Controller
{
    public function login(Request $request): JsonResponse
    {
        $data = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
            'device_token' => ['nullable', 'string', 'max:512'],
        ]);

        $user = User::query()->where('email', $data['email'])->first();

        if (! $user || ! is_string($user->password) || ! Hash::check($data['password'], $user->password)) {
            return response()->json([
                'message' => 'Email atau password salah.',
            ], 422);
        }

        $plain = Str::random(64);

        ApiToken::query()->create([
            'user_id' => $user->id,
            'name' => 'android',
            'token' => hash('sha256', $plain),
        ]);

        $this->storeDeviceToken($user, $data['device_token'] ?? null);

        return response()->json([
            'token' => $plain,
            'user' => $this->userPayload($user),
        ]);
    }

    public function me(Request $request): JsonResponse
    {
        return response()->json([
            'user' => $this->userPayload($request->user()),
        ]);
    }

    public function deviceToken(Request $request): JsonResponse
    {
        $data = $request->validate([
            'token' => ['required', 'string', 'max:512'],
            'platform' => ['nullable', 'string', 'max:20'],
        ]);

        $this->storeDeviceToken($request->user(), $data['token'], $data['platform'] ?? 'android');

        return response()->json(['message' => 'Token perangkat tersimpan.']);
    }

    public function logout(Request $request): JsonResponse
    {
        $plain = $request->bearerToken();

        if ($plain) {
            ApiToken::query()->where('token', hash('sha256', $plain))->delete();
        }

        if ($request->filled('device_token')) {
            DeviceToken::query()
                ->where('user_id', $request->user()->id)
                ->where('token', $request->string('device_token'))
                ->delete();
        }

        return response()->json(['message' => 'Keluar.']);
    }

    private function storeDeviceToken(User $user, ?string $token, string $platform = 'android'): void
    {
        if ($token === null || $token === '') {
            return;
        }

        DeviceToken::query()->updateOrCreate(
            ['token' => $token],
            ['user_id' => $user->id, 'platform' => $platform],
        );
    }

    /**
     * @return array{id: int, name: string, email: string}
     */
    private function userPayload(User $user): array
    {
        return [
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
        ];
    }
}
