<?php

namespace App\Http\Controllers;

use App\Models\Service;
use App\Support\GroomingImage;
use Illuminate\Http\Request;

class PublicController extends Controller
{
    public function home()
    {
        return view('public.home', ['services' => Service::active()->orderBy('id')->take(3)->get()]);
    }

    public function services(Request $request)
    {
        $search = $request->validate(['q' => ['nullable', 'string', 'max:100']])['q'] ?? null;
        $services = Service::active()->when(filled($search), fn ($query) => $query
            ->where(fn ($matches) => $matches->whereLike('name', "%{$search}%")->orWhereLike('description', "%{$search}%")))
            ->orderBy('id')->paginate(12)->withQueryString();

        return view('public.services', compact('services', 'search'))
            ->fragmentIf($request->header('X-Page-Fragment') === 'filter-results', 'filter-results');
    }

    public function image(Service $service)
    {
        abort_unless($service->active || request()->user()?->isAdmin(), 404);

        return GroomingImage::response($service->image_path);
    }

}
