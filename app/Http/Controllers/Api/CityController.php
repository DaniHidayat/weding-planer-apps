<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\City;
use Illuminate\Http\JsonResponse;

class CityController extends Controller
{
    public function __invoke(): JsonResponse
    {
        return response()->json([
            'data' => City::query()->orderBy('name')->get(['id', 'name', 'latitude', 'longitude']),
        ]);
    }
}
