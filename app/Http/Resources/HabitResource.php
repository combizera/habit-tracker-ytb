<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Models\Habit;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Habit */
class HabitResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            // With the offset of the app, because the day it was created is the first one that can be marked
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
