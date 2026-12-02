<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Api\ApiController;
use App\Http\Requests\Api\ChangePasswordRequest;
use App\Http\Requests\Api\UpdateProfileRequest;
use App\Http\Resources\UserResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class ProfileController extends ApiController
{
    public function show(Request $request): JsonResponse
    {
        return $this->success(new UserResource($request->user()));
    }

    public function update(UpdateProfileRequest $request): JsonResponse
    {
        $request->user()->update($request->validated());

        return $this->success(new UserResource($request->user()->fresh()), __('messages.updated'));
    }

    /**
     * Users who signed up with OTP only have no password yet and may simply set one.
     */
    public function changePassword(ChangePasswordRequest $request): JsonResponse
    {
        $user = $request->user();

        if ($user->password && ! Hash::check((string) $request->validated('current_password'), $user->password)) {
            return $this->error(__('messages.wrong_password'), 422);
        }

        $user->password = $request->validated('password');
        $user->save();

        return $this->success(null, __('messages.password_changed'));
    }

    /**
     * Permanently delete the signed-in user's own account. A password is required when one is set.
     */
    public function destroy(Request $request): JsonResponse
    {
        $user = $request->user();

        if ($user->password && ! Hash::check((string) $request->input('password'), $user->password)) {
            return $this->error(__('messages.wrong_password'), 422);
        }

        $user->tokens()->delete();
        $user->devices()->delete();
        $user->notifications()->delete();
        $user->forceDelete();

        return $this->success(null, __('messages.account_deleted'));
    }
}
