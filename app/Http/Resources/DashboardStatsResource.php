<?php

declare(strict_types=1);

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class DashboardStatsResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'total_days_present' => $this->resource['total_days_present'],
            'total_days_absent' => $this->resource['total_days_absent'],
            'total_approved_leaves' => $this->resource['total_approved_leaves'],
        ];
    }
}
