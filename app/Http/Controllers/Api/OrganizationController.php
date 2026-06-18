<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Organization;
use App\Services\YandexMaps\YandexMapsParser;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Throwable;

class OrganizationController extends Controller
{
    public function show(Request $request): JsonResponse
    {
        return response()->json([
            'organization' => $request->user()->organizations()->latest()->first(),
        ]);
    }

    public function store(Request $request, YandexMapsParser $parser): JsonResponse
    {
        $validated = $request->validate([
            'yandex_url' => [
                'required',
                'url',
                'max:2048',
                'regex:/^https?:\/\/([^\/]+\.)?(yandex\.(ru|com|kz|uz|by|com\.tr)|ya\.ru)\/.+/i',
            ],
        ], [
            'yandex_url.regex' => 'Укажите ссылку на организацию в Яндекс.Картах.',
        ]);

        $organization = Organization::updateOrCreate(
            ['user_id' => $request->user()->id],
            [
                'yandex_url' => $validated['yandex_url'],
                'parse_error' => null,
            ],
        );

        $this->parseAndSave($organization, $parser);

        return response()->json([
            'message' => 'Ссылка сохранена.',
            'organization' => $organization->fresh(),
        ]);
    }

    public function refresh(Request $request, YandexMapsParser $parser): JsonResponse
    {
        $organization = $request->user()->organizations()->latest()->first();

        if (! $organization) {
            return response()->json([
                'message' => 'Сначала сохраните ссылку на организацию.',
            ], 404);
        }

        $organization->update(['parse_error' => null]);

        $this->parseAndSave($organization, $parser);

        return response()->json([
            'message' => 'Данные обновлены.',
            'organization' => $organization->fresh(),
        ]);
    }

    private function parseAndSave(Organization $organization, YandexMapsParser $parser): void
    {
        try {
            $data = $parser->parse($organization->yandex_url);

            $organization->reviews()->delete();

            $organization->update([
                'yandex_org_id' => $data['yandex_org_id'],
                'name' => $data['name'],
                'address' => $data['address'],
                'category' => $data['category'],
                'phone' => $data['phone'],
                'working_hours' => $data['working_hours'],
                'rating' => $data['rating'],
                'reviews_count' => $data['reviews_count'],
                'ratings_count' => $data['ratings_count'],
                'last_parsed_at' => now(),
                'parse_status' => 'success',
                'parse_error' => null,
            ]);

            foreach ($data['reviews'] as $review) {
                $organization->reviews()->create($review);
            }
        } catch (Throwable $exception) {
            $organization->update([
                'parse_status' => 'failed',
                'parse_error' => $exception->getMessage(),
            ]);
        }
    }
}
