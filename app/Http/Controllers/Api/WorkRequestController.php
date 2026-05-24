<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\WorkRequest\StoreWorkRequest;
use App\Http\Resources\WorkRequestResource;
use App\Models\WorkRequest;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class WorkRequestController extends Controller
{
    public function store(StoreWorkRequest $request): JsonResponse
    {
        $workRequest = WorkRequest::query()->create([
            'user_id' => $request->user()->id,
            'type' => $request->validated('type'),
            'description' => $request->validated('description'),
            'amount_or_duration' => $request->validated('amount_or_duration'),
            'status' => 'pending',
        ]);

        return response()->json([
            'message' => 'Request submitted successfully.',
            'request' => new WorkRequestResource($workRequest),
        ], 201);
    }

    public function myRequests(Request $request): AnonymousResourceCollection
    {
        $requests = WorkRequest::query()
            ->where('user_id', $request->user()->id)
            ->latest()
            ->get();

        return WorkRequestResource::collection($requests);
    }
}
