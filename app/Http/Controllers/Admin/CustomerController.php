<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Support\GroomingImage;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class CustomerController extends Controller
{
    public function index(Request $request)
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', Rule::in(['archived'])],
        ]);
        $search = $filters['q'] ?? null;
        $archived = ($filters['status'] ?? null) === 'archived';
        $customers = User::where('role', 'customer')->withCount(['pets', 'appointments'])
            ->when($archived, fn ($query) => $query->onlyTrashed())
            ->when(filled($search), fn ($query) => $query->where(fn ($query) => $query->whereLike('name', "%{$search}%")
                ->orWhereLike('email', "%{$search}%")->orWhereLike('phone', "%{$search}%")))
            ->orderBy('name')->paginate(15)->withQueryString();

        return view('admin.customers.index', compact('customers', 'search', 'archived'))
            ->fragmentIf($request->header('X-Page-Fragment') === 'filter-results', 'filter-results');
    }

    public function show(User $customer)
    {
        abort_unless($customer->role === 'customer', 404);
        $customer->loadCount(['pets', 'appointments']);
        $appointments = $customer->appointments()->withDetails()->with('user')
            ->latest('appointment_date')->latest('start_time')->latest('id')->paginate(10);

        return view('admin.customers.show', compact('customer', 'appointments'));
    }

    public function image(User $customer)
    {
        abort_unless($customer->role === 'customer', 404);

        return GroomingImage::response($customer->image_path);
    }

    public function destroy(Request $request, User $customer)
    {
        abort_unless($customer->role === 'customer', 404);
        $customer->delete();

        return $request->expectsJson()
            ? response()->json(['message' => 'The customer was removed.'])
            : back()->with('success', 'The customer was removed.');
    }

    public function restore(Request $request, User $customer)
    {
        DB::transaction(function () use ($customer) {
            $archived = User::onlyTrashed()->where('role', 'customer')->lockForUpdate()->findOrFail($customer->id);

            // A restored customer signs in again instead of resuming an old database session.
            if (config('session.driver') === 'database') {
                DB::connection(config('session.connection'))->table(config('session.table'))
                    ->where('user_id', $archived->id)->delete();
            }
            $archived->setRememberToken(null);
            $archived->restore();
        });

        return $request->expectsJson()
            ? response()->json(['message' => 'The customer was restored.'])
            : back()->with('success', 'The customer was restored.');
    }
}
