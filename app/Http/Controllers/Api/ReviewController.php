<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ReviewController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $request->validate([
            'page' => ['sometimes', 'integer', 'min:1'],
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:50'],
        ]);

        $organization = $request->user()->organizations()->latest()->first();

        if (! $organization) {
            return response()->json([
                'message' => 'Организация еще не сохранена.',
            ], 404);
        }

        $reviews = $organization->reviews()
            ->latest('date')
            ->latest('id')
            ->paginate(
                perPage: (int) $request->integer('per_page', 50),
                page: (int) $request->integer('page', 1),
            );

        return response()->json($reviews);
    }
}
