<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Pet;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class PetController extends Controller
{
    public function index(Request $request)
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'species' => ['nullable', Rule::in(['dog', 'cat', 'other'])],
        ]);
        $search = $filters['q'] ?? null;
        $pets = Pet::withTrashed()->with('user')->withCount('appointments')
            ->when($filters['species'] ?? null, fn ($query, $species) => $query->where('species', $species))
            ->when(filled($search), fn ($query) => $query->where(fn ($query) => $query->whereLike('name', "%{$search}%")
                ->orWhereLike('breed', "%{$search}%")->orWhereHas('user', fn ($query) => $query->whereLike('name', "%{$search}%"))))
            ->orderBy('name')->paginate(15)->withQueryString();

        return view('admin.pets.index', compact('pets', 'filters'))
            ->fragmentIf($request->header('X-Page-Fragment') === 'filter-results', 'filter-results');
    }

    public function show(Pet $pet)
    {
        return view('pets.show', [
            'pet' => $pet->load('user'),
            'breed' => null,
            'admin' => true,
            'appointments' => $pet->appointments()->withDetails()->with('user')->latest('appointment_date')->paginate(10),
        ]);
    }
}
