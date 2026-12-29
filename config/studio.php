<?php

return [
    'email' => env('STUDIO_EMAIL'),
    'phone' => env('STUDIO_PHONE'),
    'address' => env('STUDIO_ADDRESS'),
    'location_label' => env('STUDIO_LOCATION_LABEL', 'Myaynigone, Sanchaung, Yangon'),
    'latitude' => env('STUDIO_LATITUDE', '16.8034707'),
    'longitude' => env('STUDIO_LONGITUDE', '96.1405984'),
    'map_api_key' => env('GOOGLE_MAPS_EMBED_API_KEY'),
    'map_place_id' => env('STUDIO_MAP_PLACE_ID'),
];
