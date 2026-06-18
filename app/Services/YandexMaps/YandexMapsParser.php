<?php

namespace App\Services\YandexMaps;

use Carbon\Carbon;
use GuzzleHttp\Cookie\CookieJar;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Http;
use RuntimeException;
use Throwable;

class YandexMapsParser
{
    private const MAX_REVIEWS = 600;
    private const PAGE_SIZE = 50;

    private ?CookieJar $cookies = null;

    public function parse(string $url): array
    {
        $this->cookies = new CookieJar;
        $this->validateUrl($url);
        $host = $this->apiHost($url);

        $page = $this->fetchHtml($url);
        $organizationId = $this->findOrganizationId($url.' '.$page['url'], $page['html']);

        if (! $organizationId) {
            throw new RuntimeException('Не удалось найти ID организации в ссылке Яндекса.');
        }

        $card = $this->fetchCard($organizationId, $host);
        $card = $card === [] ? $this->cardFromHtml($page['html']) : $card;
        $reviews = $this->fetchReviews($organizationId, $host, $page['html']);

        if ($card === [] && $reviews === []) {
            throw new RuntimeException('Яндекс вернул пустой ответ.');
        }

        return [
            'yandex_org_id' => $organizationId,
            'name' => Arr::get($card, 'title') ?? Arr::get($card, 'name'),
            'address' => Arr::get($card, 'fullAddress'),
            'category' => Arr::get($card, 'category'),
            'phone' => Arr::get($card, 'phone'),
            'working_hours' => Arr::get($card, 'workingTimeText'),
            'rating' => $this->toFloat(Arr::get($card, 'ratingData.ratingValue') ?? Arr::get($card, 'rating')),
            'reviews_count' => $this->toInt(Arr::get($card, 'ratingData.reviewCount') ?? Arr::get($card, 'reviewsCount')) ?: count($reviews),
            'ratings_count' => $this->toInt(Arr::get($card, 'ratingData.ratingCount') ?? Arr::get($card, 'ratingsCount')),
            'reviews' => $reviews,
        ];
    }

    private function apiHost(string $url): string
    {
        $host = parse_url($url, PHP_URL_HOST) ?: 'yandex.ru';

        preg_match('/(yandex\.(ru|com|kz|uz|by|com\.tr)|ya\.ru)$/i', $host, $matches);

        $host = $matches[1] ?? 'yandex.ru';

        return $host === 'ya.ru' ? 'yandex.ru' : $host;
    }

    private function validateUrl(string $url): void
    {
        $host = parse_url($url, PHP_URL_HOST);

        if (! $host || ! preg_match('/(^|\.)((yandex\.(ru|com|kz|uz|by|com\.tr))|ya\.ru)$/i', $host)) {
            throw new RuntimeException('Укажите ссылку на организацию в Яндекс.Картах.');
        }
    }

    private function fetchHtml(string $url): array
    {
        try {
            $response = Http::withHeaders($this->headers())
                ->withOptions($this->httpOptions(['allow_redirects' => true]))
                ->timeout(20)
                ->retry(2, 500)
                ->get($url);
        } catch (Throwable $exception) {
            throw new RuntimeException('Ошибка сети: '.$exception->getMessage());
        }

        if ($response->status() === 403 || str_contains($response->body(), 'showcaptcha')) {
            throw new RuntimeException('Яндекс вернул защиту или captcha.');
        }

        if (! $response->successful()) {
            throw new RuntimeException('Яндекс вернул HTTP '.$response->status().'.');
        }

        return [
            'html' => $response->body(),
            'url' => $response->handlerStats()['url'] ?? $url,
        ];
    }

    private function findOrganizationId(string $url, string $html): ?string
    {
        $query = [];
        parse_str((string) parse_url($url, PHP_URL_QUERY), $query);

        if (! empty($query['oid'])) {
            return (string) $query['oid'];
        }

        $patterns = [
            '/\/org\/[^\/]+\/(\d+)/',
            '/"oid"\s*:\s*"?(\d+)"?/',
            '/"businessId"\s*:\s*"?(\d+)"?/',
            '/"companyId"\s*:\s*"?(\d+)"?/',
        ];

        foreach ($patterns as $pattern) {
            if (preg_match($pattern, $url.' '.$html, $matches)) {
                return $matches[1];
            }
        }

        return null;
    }

    private function fetchCard(string $organizationId, string $host): array
    {
        $payload = $this->fetchJson("https://{$host}/maps/api/business/fetchCard?businessId={$organizationId}&ajax=1");
        $card = Arr::get($payload, 'data')
            ?? Arr::get($payload, 'business')
            ?? Arr::get($payload, 'company')
            ?? Arr::get($payload, 'card')
            ?? $payload;

        if (! is_array($card)) {
            return [];
        }

        return Arr::has($card, 'ratingData') || Arr::has($card, 'title') || Arr::has($card, 'name') ? $card : [];
    }

    private function cardFromHtml(string $html): array
    {
        return [
            'title' => $this->findText($html, 'shortTitle') ?? $this->findText($html, 'title'),
            'fullAddress' => $this->findText($html, 'fullAddress'),
            'category' => $this->findCategory($html),
            'phone' => $this->findText($html, 'number'),
            'workingTimeText' => $this->findText($html, 'workingTimeText'),
            'ratingData' => $this->findRatingData($html),
        ];
    }

    private function fetchReviews(string $organizationId, string $host, string $html): array
    {
        $reviews = [];
        $seen = [];
        $sessionId = $this->findText($html, 'sessionId');
        $requestId = $this->findText($html, 'requestSerpId') ?? $this->findText($html, 'requestId');

        for ($page = 1; count($reviews) < self::MAX_REVIEWS; $page++) {
            $payload = $this->fetchReviewsPage($host, [
                'businessId' => $organizationId,
                'page' => $page,
                'pageSize' => self::PAGE_SIZE,
                'reqId' => $requestId,
                'ranking' => 'by_relevance_org',
                'locale' => 'ru_RU',
                'sessionId' => $sessionId,
            ]);

            if ($payload === []) {
                break;
            }

            $items = $this->extractReviewItems($payload);

            if ($items === []) {
                break;
            }

            foreach ($items as $item) {
                $review = $this->normalizeReview($item);
                $key = $review['external_id'] ?? md5(($review['author'] ?? '').($review['date'] ?? '').($review['text'] ?? ''));

                if (! isset($seen[$key])) {
                    $seen[$key] = true;
                    $reviews[] = $review;
                }
            }

            if (count($items) < self::PAGE_SIZE) {
                break;
            }
        }

        return $reviews;
    }

    private function fetchReviewsPage(string $host, array $params): array
    {
        $params = array_filter($params, fn ($value) => $value !== null && $value !== '');
        $params['ajax'] = '1';
        $params['csrfToken'] = $this->fetchCsrfToken($host, $params);

        if (! $params['csrfToken']) {
            return [];
        }

        return $this->fetchSignedJson("https://{$host}/maps/api/business/fetchReviews", $params);
    }

    private function fetchCsrfToken(string $host, array $params): ?string
    {
        $payload = $this->fetchSignedJson("https://{$host}/maps/api/business/fetchReviews", $params);

        return is_string($payload['csrfToken'] ?? null) ? $payload['csrfToken'] : null;
    }

    private function fetchSignedJson(string $url, array $params): array
    {
        $params['s'] = $this->signature($params);

        try {
            $response = Http::withHeaders($this->headers())
                ->acceptJson()
                ->withOptions($this->httpOptions())
                ->timeout(20)
                ->retry(2, 500)
                ->get($url, $params);
        } catch (Throwable) {
            return [];
        }

        if ($response->status() === 403 || str_contains($response->body(), 'showcaptcha')) {
            throw new RuntimeException('Яндекс вернул защиту или captcha.');
        }

        $json = $response->successful() ? $response->json() : [];

        return is_array($json) ? $json : [];
    }

    private function signature(array $params): string
    {
        unset($params['s']);
        uksort($params, fn (string $first, string $second) => strcasecmp($first, $second));

        $query = collect($params)
            ->map(fn ($value, $key) => rawurlencode((string) $key).'='.rawurlencode((string) $value))
            ->implode('&');

        $hash = 5381;

        for ($index = 0, $length = strlen($query); $index < $length; $index++) {
            $hash = (($hash * 33) ^ ord($query[$index])) & 0xffffffff;
        }

        return (string) $hash;
    }

    private function fetchJson(string $url): array
    {
        try {
            $response = Http::withHeaders($this->headers())
                ->acceptJson()
                ->withOptions($this->httpOptions())
                ->timeout(20)
                ->retry(2, 500)
                ->get($url);
        } catch (Throwable) {
            return [];
        }

        if ($response->status() === 403 || str_contains($response->body(), 'showcaptcha')) {
            throw new RuntimeException('Яндекс вернул защиту или captcha.');
        }

        $json = $response->successful() ? $response->json() : [];

        return is_array($json) ? $json : [];
    }

    private function extractReviewItems(array $payload): array
    {
        foreach (['data.reviews', 'reviews', 'items', 'result.reviews', 'data.items'] as $path) {
            $items = Arr::get($payload, $path);

            if (is_array($items) && array_is_list($items)) {
                return $items;
            }
        }

        return [];
    }

    private function findText(string $html, string $key): ?string
    {
        if (! preg_match('/"'.preg_quote($key, '/').'":"((?:\\\\.|[^"\\\\])*)"/u', $html, $matches)) {
            return null;
        }

        $value = json_decode('"'.$matches[1].'"');

        return is_string($value) ? $value : null;
    }

    private function findCategory(string $html): ?string
    {
        if (! preg_match('/"categories":\[\{.*?"name":"((?:\\\\.|[^"\\\\])*)"/u', $html, $matches)) {
            return null;
        }

        $value = json_decode('"'.$matches[1].'"');

        return is_string($value) ? $value : null;
    }

    private function findRatingData(string $html): array
    {
        if (! preg_match('/"ratingData":\{"ratingCount":(\d+),"ratingValue":([\d.]+),"reviewCount":(\d+)/', $html, $matches)) {
            return [];
        }

        return [
            'ratingCount' => (int) $matches[1],
            'ratingValue' => (float) $matches[2],
            'reviewCount' => (int) $matches[3],
        ];
    }

    private function normalizeReview(array $item): array
    {
        return [
            'external_id' => (string) (Arr::get($item, 'id') ?? Arr::get($item, 'reviewId') ?? '') ?: null,
            'author' => Arr::get($item, 'author.name')
                ?? Arr::get($item, 'user.name')
                ?? Arr::get($item, 'name')
                ?? 'Анонимный пользователь',
            'date' => $this->normalizeDate(
                Arr::get($item, 'date')
                ?? Arr::get($item, 'updatedTime')
                ?? Arr::get($item, 'time')
            ),
            'text' => Arr::get($item, 'text')
                ?? Arr::get($item, 'comment.text')
                ?? Arr::get($item, 'review.text')
                ?? '',
            'rating' => $this->toInt(
                Arr::get($item, 'rating')
                ?? Arr::get($item, 'ratingValue')
            ),
            'raw_data' => $item,
        ];
    }

    private function normalizeDate(mixed $value): ?string
    {
        if (! $value) {
            return null;
        }

        try {
            if (is_numeric($value)) {
                return Carbon::createFromTimestamp((int) $value)->toDateString();
            }

            return Carbon::parse((string) $value)->toDateString();
        } catch (Throwable) {
            return null;
        }
    }

    private function toInt(mixed $value): int
    {
        if ($value === null || $value === '') {
            return 0;
        }

        return (int) preg_replace('/\D+/', '', (string) $value);
    }

    private function toFloat(mixed $value): ?float
    {
        if ($value === null || $value === '') {
            return null;
        }

        return (float) str_replace(',', '.', (string) $value);
    }

    private function headers(): array
    {
        return [
            'User-Agent' => config('services.yandex_maps.user_agent', 'Mozilla/5.0 (X11; Linux x86_64) AppleWebKit/537.36 Chrome/124 Safari/537.36'),
            'Accept-Language' => 'ru-RU,ru;q=0.9,en;q=0.8',
            'Referer' => 'https://yandex.ru/maps/',
        ];
    }

    private function httpOptions(array $options = []): array
    {
        return $options + ['cookies' => $this->cookies ??= new CookieJar];
    }
}
