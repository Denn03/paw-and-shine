<?php

namespace App\Http\Controllers;

use App\Models\Pet;
use App\Services\CatBreeds;
use App\Services\DogBreeds;
use App\Support\GroomingImage;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class PetController extends Controller
{
    public function index(Request $request)
    {
        return view('pets.index', ['pets' => $request->user()->pets()->orderBy('name')->paginate(12)]);
    }

    public function create()
    {
        return view('pets.form', ['pet' => new Pet]);
    }

    public function breeds(string $species, DogBreeds $dogs, CatBreeds $cats)
    {
        $provider = match ($species) {
            'dog' => DogBreeds::SOURCE,
            'cat' => $cats->source(),
        };
        $catalogue = match ($species) {
            'dog' => $dogs->catalogue(),
            'cat' => $cats->catalogue(),
        };
        $names = array_column($catalogue, 'name');
        $names = collect($names)->filter(fn ($name) => is_string($name))
            ->map(fn (string $name) => trim($name))
            ->filter(fn (string $name) => $name !== '' && Str::length($name) <= 100)
            ->unique(fn (string $name) => Str::lower($name))
            ->sort(SORT_NATURAL | SORT_FLAG_CASE)->values()->all();

        return response()->json([
            'breeds' => $names ?: config('pets.fallback_breeds.'.$species),
            'source' => $names ? 'api' : 'fallback',
            'provider' => $names ? $provider['name'] : null,
            'descriptions' => (object) collect($catalogue)
                ->whereIn('name', $names)
                ->filter(fn (array $breed) => filled($breed['description']))
                ->pluck('description', 'name')->all(),
        ]);
    }

    public function store(Request $request)
    {
        $data = $this->validatePet($request);
        $pet = GroomingImage::save($request, $data, $request->user()->pets()->make(), 'pets');

        return redirect()->route('pets.show', $pet)->with('success', 'Your pet was added.');
    }

    public function show(Pet $pet, DogBreeds $dogs, CatBreeds $cats)
    {
        Gate::authorize('view', $pet);

        return view('pets.show', [
            'pet' => $pet,
            'breed' => match ($pet->species) {
                'dog' => $dogs->lookup($pet->breed),
                'cat' => $cats->lookup($pet->breed),
                default => null,
            },
            'breedSource' => $pet->species === 'cat' ? $cats->source() : DogBreeds::SOURCE,
            'appointments' => $pet->appointments()->withDetails()->latest('appointment_date')->latest('start_time')->paginate(10),
        ]);
    }

    public function edit(Pet $pet)
    {
        Gate::authorize('update', $pet);

        return view('pets.form', compact('pet'));
    }

    public function update(Request $request, Pet $pet)
    {
        Gate::authorize('update', $pet);
        GroomingImage::save($request, $this->validatePet($request), $pet, 'pets');

        return redirect()->route('pets.show', $pet)->with('success', 'Your pet was updated.');
    }

    public function destroy(Pet $pet)
    {
        Gate::authorize('delete', $pet);
        $pet->delete();

        return redirect()->route('pets.index')->with('success', 'Your pet was removed from your active pets.');
    }

    public function image(Pet $pet)
    {
        Gate::authorize('view', $pet);

        return GroomingImage::response($pet->image_path);
    }

    private function validatePet(Request $request): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'species' => ['required', Rule::in(['dog', 'cat', 'other'])],
            'breed' => ['required', 'string', 'max:100'],
            'gender' => ['required', Rule::in(['female', 'male', 'unknown'])],
            'date_of_birth' => ['nullable', 'required_without:estimated_age_months', 'date_format:Y-m-d', 'before_or_equal:today'],
            'estimated_age_months' => ['nullable', 'required_without:date_of_birth', 'integer', 'between:0,1200'],
            'weight' => ['nullable', 'numeric', 'min:0.01', 'max:9999.99', 'decimal:0,2'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'image' => GroomingImage::RULES,
        ], ['date_of_birth.required_without' => 'Enter a birth date or an estimated age in months.']);
        $data['date_of_birth'] = $data['date_of_birth'] ?? null;
        $data['estimated_age_months'] = $data['date_of_birth'] ? null : ($data['estimated_age_months'] ?? null);

        return $data;
    }
}
