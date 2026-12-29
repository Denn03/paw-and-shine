<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Service;
use App\Support\GroomingImage;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class ServiceController extends Controller
{
    public function index(Request $request)
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', Rule::in(['active', 'inactive'])],
        ]);
        $search = $filters['q'] ?? null;
        $services = Service::query()->when(filled($search), fn ($query) => $query->whereLike('name', "%{$search}%"))
            ->when($filters['status'] ?? null, fn ($query, $status) => $query->where('active', $status === 'active'))
            ->orderBy('name')->paginate(15)->withQueryString();

        return view('admin.services.index', compact('services', 'filters'))
            ->fragmentIf($request->header('X-Page-Fragment') === 'filter-results', 'filter-results');
    }

    public function create(Request $request)
    {
        return view('admin.services.form', ['service' => new Service(['active' => true])])
            ->fragmentIf($request->header('X-Page-Fragment') === 'admin-editor', 'admin-editor');
    }

    public function store(Request $request)
    {
        $service = new Service;
        GroomingImage::save($request, $this->validateService($request, $service), $service, 'services');

        return $request->expectsJson()
            ? response()->json(['message' => 'The service was created.'], 201)
            : redirect()->route('admin.services.index')->with('success', 'The service was created.');
    }

    public function edit(Request $request, Service $service)
    {
        return view('admin.services.form', compact('service'))
            ->fragmentIf($request->header('X-Page-Fragment') === 'admin-editor', 'admin-editor');
    }

    public function update(Request $request, Service $service)
    {
        GroomingImage::save($request, $this->validateService($request, $service), $service, 'services');

        return $request->expectsJson()
            ? response()->json(['message' => 'The service was updated.'])
            : redirect()->route('admin.services.index')->with('success', 'The service was updated.');
    }

    public function destroy(Request $request, Service $service)
    {
        $image = DB::transaction(function () use ($service) {
            $current = Service::query()->lockForUpdate()->findOrFail($service->id);
            if ($current->appointments()->exists() || $current->legacyAppointments()->exists()) {
                throw ValidationException::withMessages(['service' => 'This service has appointment history. Set it to inactive to remove it from booking.']);
            }

            $current->delete();

            return $current->image_path;
        }, 5);

        if ($image) {
            Storage::disk('local')->delete($image);
        }

        return $request->expectsJson()
            ? response()->json(['message' => 'The service was deleted.'])
            : redirect()->route('admin.services.index')->with('success', 'The service was deleted.');
    }

    private function validateService(Request $request, Service $service): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:120', Rule::unique(Service::class)->ignore($service->id)],
            'description' => ['required', 'string', 'max:2000'],
            'price' => ['required', 'regex:/^[0-9]{1,8}(\.[0-9]{1,2})?$/'],
            'duration_minutes' => ['required', 'integer', 'between:1,525'],
            'active' => ['required', 'boolean'],
            'image' => GroomingImage::RULES,
        ]);
    }
}
