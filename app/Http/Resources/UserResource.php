<?php

namespace App\Http\Resources;

use App\Enums\Role;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Spatie\Permission\Models\Permission;

/** @mixin User */
class UserResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        $role = $this->getRoleNames()->first();

        return [
            'id' => $this->id,
            'name' => $this->name,
            'email' => $this->email,
            'username' => $this->username,
            'no_wa' => $this->no_wa,
            'avatar_url' => $this->avatar ? asset('storage/'.ltrim((string) $this->avatar, '/')) : null,
            'role' => $role,
            'role_label' => $role ? (Role::tryFrom($role)?->label() ?? $role) : null,
            'permissions' => $this->isSuperadmin()
                ? Permission::pluck('name')->all()
                : $this->getAllPermissions()->pluck('name')->values()->all(),
        ];
    }
}
