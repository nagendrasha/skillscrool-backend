<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\RecordAdEventRequest;
use App\Services\AdService;
use App\Traits\ApiResponse;
use Illuminate\Http\JsonResponse;

class AdController extends Controller
{
    use ApiResponse;

    public function __construct(
        private readonly AdService $adService
    ) {}

    /**
     * Return remote AdMob configuration for mobile clients.
     */
    public function config(): JsonResponse
    {
        return $this->successResponse(
            $this->adService->getPublicConfig(),
            'Ad configuration retrieved successfully'
        );
    }

    /**
     * Record an ad impression, click, or skip event.
     */
    public function recordEvent(RecordAdEventRequest $request): JsonResponse
    {
        $event = $this->adService->recordEvent(
            $request->validated(),
            $request->user('sanctum')
        );

        return $this->successResponse([
            'id' => $event->id,
            'placement' => $event->placement,
            'event_type' => $event->event_type,
        ], 'Ad event recorded successfully', 201);
    }
}
