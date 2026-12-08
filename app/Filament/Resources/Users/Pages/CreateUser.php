<?php

namespace App\Filament\Resources\Users\Pages;

use App\Filament\Resources\Users\UserResource;
use App\Models\User;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Arr;

class CreateUser extends CreateRecord
{
    protected static string $resource = UserResource::class;

    /** role / is_active are guarded from mass assignment, so set them explicitly. */
    protected function handleRecordCreation(array $data): Model
    {
        $user = new User;
        $user->fill(Arr::only($data, ['name', 'email', 'password']));
        $user->forceFill([
            'role' => $data['role'],
            'is_active' => $data['is_active'] ?? true,
            'email_verified_at' => now(),
        ])->save();

        return $user;
    }
}
