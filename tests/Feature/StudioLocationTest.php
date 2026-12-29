<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class StudioLocationTest extends TestCase
{
    public function test_contact_shows_the_configured_studio_pin_without_geolocation_or_weather(): void
    {
        config([
            'studio.map_api_key' => null,
            'studio.address' => null,
            'studio.map_place_id' => null,
            'studio.location_label' => 'Myaynigone, Sanchaung, Yangon',
            'studio.latitude' => '16.8034707',
            'studio.longitude' => '96.1405984',
        ]);
        Http::fake();
        $this->get(route('contact'))->assertOk()
            ->assertSee('Studio location')
            ->assertSee('Myaynigone, Sanchaung, Yangon')
            ->assertSee('maps?q=16.8034707%2C96.1405984&z=17&output=embed')
            ->assertSee('maps/search/?api=1&query=16.8034707%2C96.1405984')
            ->assertDontSee('Use my location')
            ->assertDontSee('Show studio map')
            ->assertDontSee('js/studio-map.js')
            ->assertDontSee('Current weather');
        $this->get('/contact/weather')->assertNotFound();
        Http::assertNothingSent();
    }

    public function test_map_uses_a_configured_key_address_and_place_id(): void
    {
        config([
            'studio.map_api_key' => 'test-browser-key',
            'studio.address' => null,
            'studio.map_place_id' => null,
            'studio.latitude' => '16.75',
            'studio.longitude' => '96.10',
        ]);

        $this->get(route('contact'))->assertOk()
            ->assertSee('maps?q=16.75%2C96.10&z=17&output=embed')
            ->assertSee('maps/search/?api=1&query=16.75%2C96.10');
        config(['studio.address' => 'City Hall, Yangon']);
        $this->get(route('contact'))->assertOk()
            ->assertSee('maps/embed/v1/place?key=test-browser-key&q=City%20Hall%2C%20Yangon&zoom=17');
        config(['studio.map_place_id' => 'test-place-id']);
        $this->get(route('contact'))->assertOk()
            ->assertSee('maps/embed/v1/place?key=test-browser-key&q=place_id%3Atest-place-id&zoom=17')
            ->assertSee('query_place_id=test-place-id');
    }
}
