<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\City;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CityController extends Controller
{
    public function __invoke(Request $request): JsonResponse
    {
        $query = City::query();
        $search = trim((string) $request->query('q', ''));
        if ($search !== '') {
            $query->where('name', 'like', '%'.$search.'%');
        }

        return response()->json([
            'data' => $query->orderBy('name')->limit(50)->get(['id', 'name', 'latitude', 'longitude']),
        ]);
    }
}
