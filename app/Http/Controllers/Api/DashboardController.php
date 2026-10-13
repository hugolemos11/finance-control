<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\DashboardService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function index(Request $request, DashboardService $dashboard): JsonResponse
    {
        $request->validate(['month' => 'nullable|date_format:Y-m']);

        return response()->json($dashboard->summary(
            $request->user()->id,
            $request->input('month'),
        ));
    }
}
