<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class BreedCatalogueTest extends TestCase
{
    public function test_pet_forms_enhance_the_existing_breed_field_with_both_dropdowns(): void
    {
        $customer = User::factory()->create();
        $pet = $customer->pets()->create([
            'name' => 'Mochi', 'species' => 'cat', 'gender' => 'female',
            'breed' => 'Local rescue mix', 'estimated_age_months' => 24,
        ]);

        $this->getJson(route('pets.breeds', 'cat'))->assertUnauthorized();
        $this->actingAs($customer)->get(route('pets.edit', $pet))->assertOk()
            ->assertSee('js/pet-breeds.js')
            ->assertSee(route('pets.breeds', 'dog'))
            ->assertSee(route('pets.breeds', 'cat'))
            ->assertSee('data-fallback-breeds=', false)
            ->assertSee('value="Local rescue mix"', false);
    }

    public function test_dog_names_are_sorted_and_cached(): void
    {
        Http::fake(['dogapi.dog/*' => Http::response(['data' => [
            ['attributes' => ['name' => 'Poodle', 'description' => 'Poodle description.']],
            ['attributes' => ['name' => 'Beagle', 'description' => 'Beagle description.']],
            ['attributes' => ['name' => 'Akita']],
        ]])]);

        $this->actingAs(User::factory()->create())->getJson(route('pets.breeds', 'dog'))
            ->assertOk()->assertExactJson([
                'breeds' => ['Akita', 'Beagle', 'Poodle'], 'source' => 'api', 'provider' => 'Dog API by Kinduff',
                'descriptions' => ['Beagle' => 'Beagle description.', 'Poodle' => 'Poodle description.'],
            ]);
        $this->getJson(route('pets.breeds', 'dog'))->assertOk();
        Http::assertSentCount(1);
    }

    public function test_cat_names_use_the_provider_key_on_the_server(): void
    {
        config(['services.cat_api.key' => 'test-cat-api-key']);
        Http::fake(['api.thecatapi.com/*' => Http::response([
            ['name' => 'Siamese'], ['name' => 'Bengal', 'description' => 'An active and curious breed.'],
            ['name' => 'Siamese'], ['name' => '  '], ['name' => 123],
        ])]);

        $customer = User::factory()->create();
        $pet = $customer->pets()->create([
            'name' => 'Mochi', 'species' => 'cat', 'gender' => 'female',
            'breed' => 'bengal', 'estimated_age_months' => 24,
        ]);

        $this->actingAs($customer)->getJson(route('pets.breeds', 'cat'))
            ->assertOk()->assertExactJson([
                'breeds' => ['Bengal', 'Siamese'], 'source' => 'api', 'provider' => 'The Cat API',
                'descriptions' => ['Bengal' => 'An active and curious breed.'],
            ])
            ->assertDontSee('test-cat-api-key');
        $this->get(route('pets.show', $pet))->assertOk()
            ->assertSee('About the Bengal')
            ->assertSee('An active and curious breed.')
            ->assertSee('The Cat API')
            ->assertDontSee('test-cat-api-key');
        Http::assertSent(fn (Request $request) => str_starts_with($request->url(), 'https://api.thecatapi.com/v1/breeds?')
            && $request->hasHeader('x-api-key', 'test-cat-api-key'));
        Http::assertSentCount(1);
    }

    public function test_both_dropdowns_remain_available_without_a_provider_response(): void
    {
        config(['services.cat_api.key' => null]);
        Http::fake([
            'dogapi.dog/*' => Http::response([], 503),
            'catfact.ninja/*' => Http::response([], 503),
        ]);

        $this->actingAs(User::factory()->create())->getJson(route('pets.breeds', 'dog'))
            ->assertOk()->assertJsonPath('source', 'fallback')->assertJsonFragment(['Golden Retriever']);
        $this->getJson(route('pets.breeds', 'cat'))
            ->assertOk()->assertJsonPath('source', 'fallback')->assertJsonFragment(['Siamese']);
        Http::assertSentCount(2);
    }

    public function test_cat_facts_supplies_breed_details_across_pages_without_an_api_key(): void
    {
        config(['services.cat_api.key' => null]);
        Http::preventStrayRequests();
        Http::fake(['catfact.ninja/breeds*' => Http::sequence()->push([
            'data' => [['breed' => 'Siamese', 'country' => 'Thailand', 'coat' => 'Short', 'pattern' => 'Point']],
            'last_page' => 2,
        ])->push(['data' => [['breed' => 'Bengal']]])]);

        $customer = User::factory()->create();
        $pet = $customer->pets()->create([
            'name' => 'Mochi', 'species' => 'cat', 'gender' => 'female',
            'breed' => 'Siamese', 'estimated_age_months' => 24,
        ]);
        $this->actingAs($customer)->getJson(route('pets.breeds', 'cat'))
            ->assertOk()
            ->assertJsonPath('breeds', ['Bengal', 'Siamese'])
            ->assertJsonPath('provider', 'Cat Facts API')
            ->assertJsonPath('descriptions.Siamese', 'Country: Thailand · Coat: Short · Pattern: Point');
        $this->get(route('pets.show', $pet))->assertOk()->assertSee('Cat Facts API');
        Http::assertSent(fn (Request $request) => str_starts_with($request->url(), 'https://catfact.ninja/breeds?')
            && ! $request->hasHeader('x-api-key'));
        Http::assertSent(fn (Request $request) => str_contains($request->url(), 'page=2'));
        Http::assertSentCount(2);
    }
}
