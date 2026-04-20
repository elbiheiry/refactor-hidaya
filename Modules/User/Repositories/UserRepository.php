<?php

namespace Modules\User\Repositories;

use Modules\User\Entities\User;
use Modules\User\Interfaces\UserInterface;
use Illuminate\Support\Facades\Hash;

class UserRepository implements UserInterface
{
    public function getUsersPaginated(int $limit, int $start, string $search, string $column, string $order, array $filters)
    {
        return (new User())->getModel($limit, $start, $search, $column, $order, $filters);
    }

    public function findUserById(int $id)
    {
        return User::findOrFail($id);
    }

    public function updateUser(int $id, array $data): void
    {
        User::findOrFail($id)->update($data);
    }

    public function updateUserStatus(int $id, int $status): void
    {
        $user = User::findOrFail($id);
        $user->status = $status;
        $user->save();
    }

    public function deleteUser(int $id): void
    {
        User::findOrFail($id)->delete();
    }

    public function exportUsers()
    {
        return User::all();
    }

    public function register(array $data): array
    {
        $user = User::create([
            'name'     => $data['name'],
            'email'    => $data['email'] ?? null,
            'phone'    => $data['phone'] ?? null,
            'password' => Hash::make($data['password']),
        ]);
        return ['user' => $user, 'token' => $user->createToken(config('app.name'))->accessToken];
    }

    public function login(string $email, string $password, array $deviceData): array
    {
        $user = User::where('email', $email)->first();
        if (!$user || !Hash::check($password, $user->password)) {
            return ['success' => false];
        }
        return ['success' => true, 'user' => $user, 'token' => $user->createToken(config('app.name'))->accessToken];
    }

    public function guestLogin(array $data): array
    {
        $user = User::firstOrCreate(
            ['device_id' => $data['device_id']],
            ['name' => 'Guest', 'is_guest' => 1]
        );
        return ['user' => $user, 'token' => $user->createToken(config('app.name'))->accessToken];
    }

    public function logout(int $userId): void
    {
        User::find($userId)?->token()?->revoke();
    }

    public function sendOtp(array $data): array
    {
        $user = User::where('phone', $data['phone'])->first();
        if (!$user) {
            return ['success' => false];
        }
        $otp = rand(1000, 9999);
        $user->otp = $otp;
        $user->save();
        return ['success' => true, 'otp' => $otp];
    }

    public function verifyOtp(array $data): array
    {
        $user = User::where('phone', $data['phone'])->where('otp', $data['otp'])->first();
        return $user ? ['success' => true, 'user' => $user] : ['success' => false];
    }

    public function resetPassword(array $data): void
    {
        $user = User::where('phone', $data['phone'])->first();
        if ($user) {
            $user->password = Hash::make($data['password']);
            $user->otp = null;
            $user->save();
        }
    }

    public function getProfile(int $userId): object
    {
        return User::findOrFail($userId);
    }

    public function updateProfile(int $userId, array $data): object
    {
        $user = User::findOrFail($userId);
        $user->fill($data);
        $user->save();
        return $user;
    }

    public function deleteAccount(int $userId): void
    {
        User::findOrFail($userId)->delete();
    }

    public function sendFriendRequest(int $fromUserId, int $toUserId): object
    {
        return new \stdClass();
    }

    public function acceptFriendRequest(int $requestId, int $userId): void {}

    public function getNotifications(int $userId, int $page)
    {
        return collect([]);
    }
}
