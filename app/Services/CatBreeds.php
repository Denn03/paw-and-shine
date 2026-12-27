<?php

namespace App\Services;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

class CatBreeds
{
    public function lookup(string $name): ?array
    {
        $breed = $this->catalogue()[Str::lower(trim($name))] ?? null;

        return filled($breed['description'] ?? null) ? $breed : null;
    }

    public function source(): array
    {
        return filled(config('services.cat_api.key'))
            ? ['name' => 'The Cat API', 'url' => 'https://thecatapi.com/']
            : ['name' => 'Cat Facts API', 'url' => 'https://catfact.ninja/'];
    }

    public function catalogue(): array
    {
        $key = trim((string) config('services.cat_api.key'));
        $cacheKey = $key === '' ? 'cat-facts:breeds:v2' : 'cat-api:breeds:v2';

        return Cache::remember($cacheKey, now()->addHours(12), function () use ($key) {
            $client = Http::acceptJson()->connectTimeout(2)->timeout(4);
            try {
                $response = $key === ''
                    ? $client->get('https://catfact.ninja/breeds', ['limit' => 100])
                    : $client->withHeaders(['x-api-key' => $key])
                        ->get('https://api.thecatapi.com/v1/breeds', ['limit' => 1000]);
                $rows = $response->successful() ? $response->json($key === '' ? 'data' : null) : null;
                if (! is_array($rows)) {
                    return null;
                }

                if ($key === '') {
                    $lastPage = min(20, (int) $response->json('last_page', 1));
                    for ($page = 2; $page <= $lastPage; $page++) {
                        $next = $client->get('https://catfact.ninja/breeds', ['limit' => 100, 'page' => $page]);
                        $pageRows = $next->successful() ? $next->json('data') : null;
                        if (! is_array($pageRows)) {
                            return null;
                        }
                        $rows = array_merge($rows, $pageRows);
                    }
                }
            } catch (ConnectionException) {
                return null;
            }

            $breeds = [];
            foreach ($rows as $row) {
                $name = data_get($row, $key === '' ? 'breed' : 'name');
                if (! is_string($name) || trim($name) === '') {
                    continue;
                }

                $name = trim($name);
                $description = $key === '' ? $this->describeCatFactsBreed($row) : data_get($row, 'description');
                $breeds[Str::lower($name)] = [
                    'name' => $name,
                    'description' => is_string($description) ? trim($description) : null,
                ];
            }

            return $breeds ?: null;
        }) ?? [];
    }

    private function describeCatFactsBreed(array $row): string
    {
        $details = [];
        foreach (['country' => 'Country', 'coat' => 'Coat', 'pattern' => 'Pattern'] as $field => $label) {
            $value = $row[$field] ?? null;
            if (is_string($value) && trim($value) !== '') {
                $details[] = $label.': '.trim($value);
            }
        }

        return implode(' · ', $details);
    }
}
