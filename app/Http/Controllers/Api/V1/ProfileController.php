<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Requests\Api\UpdatePasswordRequest;
use App\Http\Requests\Api\UpdateProfileRequest;
use App\Http\Resources\UserResource;
use App\Support\ActivityRecorder;
use Illuminate\Http\JsonResponse;
use OpenApi\Attributes as OA;

/** Profil milik user yang login. */
class ProfileController extends ApiController
{
    #[OA\Put(
        path: '/profile',
        summary: 'Ubah nama & nomor WhatsApp',
        security: [['sanctum' => []]],
        tags: ['Profil'],
        requestBody: new OA\RequestBody(required: true, content: new OA\JsonContent(properties: [
            new OA\Property(property: 'name', type: 'string'),
            new OA\Property(property: 'no_wa', type: 'string', nullable: true),
        ])),
        responses: [new OA\Response(response: 200, description: 'User'), new OA\Response(response: 422, ref: '#/components/responses/ValidationError')],
    )]
    public function update(UpdateProfileRequest $request): JsonResponse
    {
        $user = $request->user();
        $user->update($request->validated());
        ActivityRecorder::updated('profil', 'Mengubah profil lewat aplikasi', $request->validated(), $user);

        return $this->ok(new UserResource($user->load('roles', 'permissions')), 'Profil disimpan.');
    }

    #[OA\Put(
        path: '/profile/password',
        summary: 'Ganti kata sandi',
        security: [['sanctum' => []]],
        tags: ['Profil'],
        requestBody: new OA\RequestBody(required: true, content: new OA\JsonContent(properties: [
            new OA\Property(property: 'current_password', type: 'string'),
            new OA\Property(property: 'password', type: 'string'),
            new OA\Property(property: 'password_confirmation', type: 'string'),
        ])),
        responses: [new OA\Response(response: 200, description: 'Berhasil'), new OA\Response(response: 422, ref: '#/components/responses/ValidationError')],
    )]
    public function password(UpdatePasswordRequest $request): JsonResponse
    {
        $user = $request->user();
        $user->update(['password' => $request->validated('password')]);

        // Token lain dicabut; token yang sedang dipakai tetap aktif.
        $current = $user->currentAccessToken();
        $user->tokens()->when($current !== null && isset($current->id), fn ($q) => $q->whereKeyNot($current->id))->delete();
        ActivityRecorder::log('auth', 'Mengganti kata sandi lewat aplikasi', [], $user);

        return $this->ok(null, 'Kata sandi diganti. Perangkat lain sudah dikeluarkan.');
    }
}
