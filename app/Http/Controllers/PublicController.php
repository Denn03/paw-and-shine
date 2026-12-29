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

    public function contact()
    {
        $coordinates = config('studio.latitude').','.config('studio.longitude');
        $address = trim((string) config('studio.address'));
        $placeId = trim((string) config('studio.map_place_id'));
        $key = trim((string) config('studio.map_api_key'));
        $location = config('studio.location_label');
        $destination = $address ?: $coordinates;
        $marker = $placeId === '' ? $address : 'place_id:'.$placeId;
        $search = ['api' => 1, 'query' => $destination];
        $mapUrl = 'https://www.google.com/maps?'.http_build_query([
            'q' => $destination, 'z' => 17, 'output' => 'embed',
        ], '', '&', PHP_QUERY_RFC3986);

        if ($key !== '' && $marker !== '') {
            $mapUrl = 'https://www.google.com/maps/embed/v1/place?'.http_build_query([
                'key' => $key, 'q' => $marker, 'zoom' => 17,
            ], '', '&', PHP_QUERY_RFC3986);
            if ($placeId !== '') {
                $search['query_place_id'] = $placeId;
            }
        }

        return view('public.contact', [
            'mapUrl' => $mapUrl,
            'mapLink' => 'https://www.google.com/maps/search/?'
                .http_build_query($search, '', '&', PHP_QUERY_RFC3986),
            'mapLocation' => $address ?: $location,
        ]);
    }
}
