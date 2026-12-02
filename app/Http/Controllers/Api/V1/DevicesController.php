<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Api\ApiController;
use App\Http\Requests\Api\DeviceRequest;
use App\Models\Device;
use Illuminate\Http\JsonResponse;

class DevicesController extends ApiController
{
    /**
     * Register (or re-assign) a push token to the signed-in user.
     */
    public function store(DeviceRequest $request): JsonResponse
    {
        $user = $request->user();

        Device::updateOrCreate(['token' => $request->validated('token')], [
            'owner_id' => $user->id,
            'owner_type' => $user->getMorphClass(),
            'platform' => $request->validated('platform'),
            'last_used_at' => now(),
        ]);

        return $this->success(null, __('messages.device_saved'));
    }

    public function destroy(DeviceRequest $request): JsonResponse
    {
        $request->user()->devices()->where('token', $request->validated('token'))->delete();

        return $this->success(null, __('messages.device_removed'));
    }
}
