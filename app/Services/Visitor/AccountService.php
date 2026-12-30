<?php

namespace App\Services\Visitor;

use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class AccountService
{
    public function updateProfile(User $customer, array $data): User
    {
        $oldAvatar = null;
        $newAvatar = null;

        try {
            $updated = DB::transaction(function () use ($customer, $data, &$oldAvatar, &$newAvatar) {
                $avatarPath = $customer->avatar;

                if (! empty($data['avatar'])) {
                    $oldAvatar = $customer->avatar;
                    $newAvatar = $avatarPath = $this->uploadAvatar($data['avatar']);
                }

                $customer->update([
                    'name' => $data['name'],
                    'email' => $data['email'],
                    'phone' => $data['phone'] ?? null,
                    'avatar' => $avatarPath,
                ]);

                return $customer->fresh();
            });
        } catch (\Throwable $e) {
            if ($newAvatar) {
                $this->deleteAvatar($newAvatar);
            }

            throw $e;
        }

        if ($oldAvatar && $oldAvatar !== $newAvatar) {
            $this->deleteAvatar($oldAvatar);
        }

        return $updated;
    }

    public function updatePassword(User $customer, string $newPassword): void
    {
        $customer->update(['password' => Hash::make($newPassword)]);
    }

    public function removeAvatar(User $customer): User
    {
        $oldAvatar = $customer->avatar;

        $updated = DB::transaction(function () use ($customer) {
            $customer->update(['avatar' => null]);

            return $customer->fresh();
        });

        if ($oldAvatar && $oldAvatar !== User::DEFAULT_AVATAR) {
            $this->deleteAvatar($oldAvatar);
        }

        return $updated;
    }

    private function uploadAvatar(UploadedFile $image): string
    {
        $filename = Str::uuid().'.'.$image->getClientOriginalExtension();
        $path = $image->storeAs('customers/avatars', $filename, 'public');

        if (! $path) {
            throw new \Exception('Failed to upload avatar.');
        }

        return $path;
    }

    private function deleteAvatar(?string $path): void
    {
        if ($path && $path !== User::DEFAULT_AVATAR && Storage::disk('public')->exists($path)) {
            Storage::disk('public')->delete($path);
        }
    }
}
