<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Requests\Api\LoginRequest;
use App\Http\Resources\TenantResource;
use App\Http\Resources\UserResource;
use App\Models\User;
use App\Support\ActivityRecorder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;
use OpenApi\Attributes as OA;

/**
 * Login token Sanctum untuk aplikasi mobile.
 */
class AuthController extends ApiController
{
    #[OA\Post(
        path: '/auth/login',
        summary: 'Login dan dapatkan token',
        tags: ['Autentikasi'],
        requestBody: new OA\RequestBody(required: true, content: new OA\JsonContent(
            required: ['email', 'password'],
            properties: [
                new OA\Property(property: 'email', type: 'string', format: 'email', example: 'kasir@gmail.com'),
                new OA\Property(property: 'password', type: 'string', format: 'password', example: 'admin123'),
                new OA\Property(property: 'device_name', type: 'string', example: 'Samsung A15'),
            ],
        )),
        responses: [
            new OA\Response(response: 200, description: 'Berhasil: {token, token_type, user, tenant}', content: new OA\JsonContent(ref: '#/components/schemas/Envelope')),
            new OA\Response(response: 422, ref: '#/components/responses/ValidationError'),
            new OA\Response(response: 429, description: 'Terlalu banyak percobaan'),
        ],
    )]
    public function login(LoginRequest $request): JsonResponse
    {
        /** @var User|null $user */
        $user = User::query()->where('email', mb_strtolower($request->string('email')->trim()->value()))->first();

        if ($user === null || ! Hash::check($request->string('password')->value(), $user->password)) {
            Log::channel('security')->notice('Login API gagal', ['email' => $request->input('email'), 'ip' => $request->ip()]);

            throw ValidationException::withMessages(['email' => 'Email atau kata sandi salah.']);
        }

        if (! $user->is_active || $user->isBanned()) {
            throw ValidationException::withMessages(['email' => 'Akun ini sedang dinonaktifkan. Hubungi pemilik toko.']);
        }

        $deviceName = $request->string('device_name')->limit(60, '')->value() ?: 'android';
        $token = $user->createToken($deviceName)->plainTextToken;

        $user->forceFill(['last_login' => now(), 'last_ip' => $request->ip()])->save();
        Log::channel('security')->info('Login API berhasil', ['user_id' => $user->id, 'ip' => $request->ip()]);
        ActivityRecorder::log('auth', "Login aplikasi ({$deviceName})", ['ip' => $request->ip()], $user);

        return $this->ok([
            'token' => $token,
            'token_type' => 'Bearer',
            ...$this->identity($user),
        ], 'Berhasil masuk.');
    }

    #[OA\Get(
        path: '/auth/me',
        summary: 'Profil user & toko aktif',
        security: [['sanctum' => []]],
        tags: ['Autentikasi'],
        responses: [
            new OA\Response(response: 200, description: '{user, tenant}', content: new OA\JsonContent(ref: '#/components/schemas/Envelope')),
            new OA\Response(response: 401, ref: '#/components/responses/Unauthenticated'),
        ],
    )]
    public function me(Request $request): JsonResponse
    {
        return $this->ok($this->identity($request->user()));
    }

    #[OA\Post(
        path: '/auth/logout',
        summary: 'Cabut token yang sedang dipakai',
        security: [['sanctum' => []]],
        tags: ['Autentikasi'],
        responses: [new OA\Response(response: 200, description: 'Berhasil keluar')],
    )]
    public function logout(Request $request): JsonResponse
    {
        $request->user()?->currentAccessToken()?->delete();

        return $this->ok(null, 'Berhasil keluar.');
    }

    /** @return array{user: array<string, mixed>, tenant: array<string, mixed>|null} */
    private function identity(User $user): array
    {
        $user->loadMissing(['roles', 'permissions', 'tenant.plan']);

        return [
            'user' => (new UserResource($user))->resolve(),
            'tenant' => $user->tenant ? (new TenantResource($user->tenant))->resolve() : null,
        ];
    }
}
