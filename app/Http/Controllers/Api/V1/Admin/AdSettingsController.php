<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\UpdateAdConfigRequest;
use App\Services\AdService;
use App\Traits\ApiResponse;
use Illuminate\Http\JsonResponse;

class AdSettingsController extends Controller
{
    use ApiResponse;

    public function __construct(
        private readonly AdService $adService
    ) {}

    public function stats(): JsonResponse
    {
        return $this->successResponse(
            $this->adService->getStats(),
            'Ad monetization statistics retrieved successfully'
        );
    }

    public function update(UpdateAdConfigRequest $request): JsonResponse
    {
        $this->adService->updateConfig($request->validated(), $request->user());

        return $this->successResponse(
            $this->adService->getPublicConfig(),
            'Ad configuration updated successfully'
        );
    }
}
