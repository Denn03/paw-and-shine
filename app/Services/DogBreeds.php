<?php

namespace App\Services;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

class DogBreeds
{
    public const SOURCE = ['name' => 'Dog API by Kinduff', 'url' => 'https://dogapi.dog/'];

    public function lookup(string $name): ?array
    {
        $breed = $this->catalogue()[Str::lower(trim($name))] ?? null;

        return filled($breed['description'] ?? null) ? $breed : null;
    }

    public function catalogue(): array
    {
        $breeds = Cache::get('dog-api:breeds:v3');

        if ($breeds === null) {
            $breeds = $this->fetch();
            if ($breeds === null) {
                return [];
            }

            Cache::put('dog-api:breeds:v3', $breeds, now()->addHours(12));
        }

        return $breeds;
    }

    private function fetch(): ?array
    {
        try {
            $response = Http::acceptJson()->connectTimeout(2)->timeout(4)
                ->get('https://dogapi.dog/api/v2/breeds', ['page' => ['size' => 1000]]);
        } catch (ConnectionException) {
            return null;
        }

        $rows = $response->successful() ? $response->json('data') : null;
        if (! is_array($rows) || $rows === []) {
            return null;
        }

        $breeds = [];
        foreach ($rows as $row) {
            $name = data_get($row, 'attributes.name');
            $description = data_get($row, 'attributes.description');
            if (is_string($name) && trim($name) !== '') {
                $name = trim($name);
                $breeds[Str::lower($name)] = ['name' => $name, 'description' => is_string($description) ? trim($description) : null];
            }
        }

        return $breeds ?: null;
    }
}
