<?php

namespace Tests\Feature;

use App\Models\Service;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AccountsAndCatalogTest extends TestCase
{
    public function test_admin_account_can_be_created_only_for_a_new_email_via_the_command(): void
    {
        $this->artisan('paw:create-admin')
            ->expectsQuestion('Full name', 'Studio Manager')
            ->expectsQuestion('Email address', 'studio@example.test')
            ->expectsQuestion('Password (at least 12 characters)', 'fixture-password')
            ->expectsQuestion('Confirm password', 'fixture-password')
            ->assertSuccessful();

        $admin = User::where('email', 'studio@example.test')->sole();
        $this->assertTrue($admin->isAdmin());
        $this->assertTrue(Hash::check('fixture-password', $admin->password));

        $existing = User::factory()->create();
        $this->artisan('paw:create-admin')
            ->expectsQuestion('Full name', $existing->name)
            ->expectsQuestion('Email address', $existing->email)
            ->expectsQuestion('Password (at least 12 characters)', 'fixture-password')
            ->expectsQuestion('Confirm password', 'fixture-password')
            ->assertFailed();
        $this->assertSame('customer', $existing->fresh()->role);
    }

    public function test_registration_validates_profile_details_and_always_creates_a_customer(): void
    {
        $this->post(route('register.store'), ['name' => 'Kay'])->assertSessionHasErrors(['email', 'phone', 'region', 'township', 'password']);
        $this->post(route('register.store'), $this->account() + [
            'password' => 'demo-password',
            'password_confirmation' => 'demo-password',
            'role' => 'admin',
        ])->assertRedirect(route('home'));

        $user = User::where('email', 'kay@example.test')->sole();
        $this->assertSame('customer', $user->role);
        $this->assertNull($user->image_path);
        $this->assertTrue(Hash::check('demo-password', $user->password));
        $this->assertAuthenticatedAs($user);
        $this->get(route('dashboard'))->assertRedirect(route('home'));
        $this->get(route('home'))->assertOk()
            ->assertSee('puppy-and-kitten.png')
            ->assertDontSee('Recent appointments')
            ->assertSee(route('about'))
            ->assertSee(route('contact'))
            ->assertSee(route('privacy'))
            ->assertSee(route('cookies'));
    }

    public function test_customer_can_register_with_a_profile_picture(): void
    {
        Storage::fake('local');
        $this->get(route('register'))->assertOk()
            ->assertSee('Profile picture (optional)')
            ->assertSee('enctype="multipart/form-data"', false);

        $details = $this->account() + [
            'password' => 'demo-password',
            'password_confirmation' => 'demo-password',
        ];
        $this->post(route('register.store'), $details + [
            'image' => UploadedFile::fake()->create('invalid.txt'),
        ])->assertSessionHasErrors('image');
        $this->assertDatabaseMissing('users', ['email' => $details['email']]);

        $this->post(route('register.store'), $details + ['image' => $this->png()])
            ->assertRedirect(route('home'));
        $customer = User::where('email', $details['email'])->sole();
        $this->assertAuthenticatedAs($customer);
        Storage::disk('local')->assertExists($customer->image_path);
        $this->get(route('profile.image'))->assertOk();
        $this->get(route('profile.edit'))->assertOk()->assertSee('Change profile picture');
        $this->get(route('profile.edit'))->assertOk()->assertSee('src="'.route('profile.image').'"', false);
    }

    public function test_login_logout_and_role_boundaries(): void
    {
        $user = User::factory()->create();
        $this->get(route('admin.dashboard'))->assertRedirect(route('login'));
        $this->get(route('login'))->assertOk();
        $this->post(route('login.store'), ['email' => $user->email, 'password' => 'wrong'])->assertSessionHasErrors('email');
        $this->post(route('login.store'), ['email' => $user->email, 'password' => 'password'])->assertRedirect();
        $this->assertAuthenticatedAs($user);
        $this->get(route('admin.dashboard'))->assertForbidden();
        $this->post(route('admin.services.store'), $this->service())->assertForbidden();
        $this->post(route('logout'))->assertRedirect(route('home'));
        $this->assertGuest();

        $admin = $this->admin();
        $this->post(route('login.store'), ['email' => $admin->email, 'password' => 'password'])->assertRedirect();
        $this->assertAuthenticatedAs($admin);
        $this->get(route('dashboard'))->assertRedirect(route('admin.dashboard'));
        $this->get(route('admin.dashboard'))->assertOk()->assertSee('Upcoming appointments');
        $this->get(route('admin.customers.index'))->assertOk();
        $this->get(route('admin.pets.index'))->assertOk();
        $this->get(route('appointments.create'))->assertForbidden();
    }

    public function test_customer_can_update_profile_and_change_password_with_current_password(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user)->get(route('profile.edit'))->assertOk();
        $this->patch(route('profile.update'), $this->account())->assertSessionHasNoErrors();
        $this->assertSame('Kamayut', $user->fresh()->township);

        $payload = ['password' => 'new-password', 'password_confirmation' => 'new-password'];
        $this->put(route('profile.password'), $payload + ['current_password' => 'wrong'])->assertSessionHasErrors('current_password');
        $this->put(route('profile.password'), $payload + ['current_password' => 'password'])->assertSessionHasNoErrors();
        $this->assertTrue(Hash::check('new-password', $user->fresh()->password));
    }

    public function test_owner_can_upload_and_replace_their_private_profile_picture(): void
    {
        Storage::fake('local');
        $owner = User::factory()->create();
        $other = User::factory()->create();
        $photo = route('profile.image');
        $upload = route('profile.image.update');

        $this->get($photo)->assertRedirect(route('login'));
        $this->actingAs($owner)->get($photo)->assertNotFound();
        $this->get(route('profile.edit'))->assertOk()->assertSee('Upload profile picture');
        $this->patch($upload, ['image' => UploadedFile::fake()->create('invalid.txt')])
            ->assertSessionHasErrors('image');
        $this->assertNull($owner->fresh()->image_path);

        $this->patch($upload, ['image' => $this->png()])->assertRedirect(route('profile.edit'));
        $firstPath = $owner->fresh()->image_path;
        Storage::disk('local')->assertExists($firstPath);
        $this->actingAs($owner->fresh())->get($photo)->assertOk()->assertHeader('X-Content-Type-Options', 'nosniff');
        $this->get(route('profile.edit'))->assertOk()->assertSee('src="'.$photo.'"', false);

        $this->patch($upload, ['image' => $this->png()])->assertRedirect(route('profile.edit'));
        Storage::disk('local')->assertMissing($firstPath);
        Storage::disk('local')->assertExists($owner->fresh()->image_path);

        $this->actingAs($other)->get($photo)->assertNotFound();

        $adminPhoto = route('admin.customers.image', $owner);
        $this->get($adminPhoto)->assertForbidden();

        $pet = $owner->pets()->create($this->pet());
        $this->actingAs($this->admin())->get($adminPhoto)->assertOk()
            ->assertHeader('X-Content-Type-Options', 'nosniff');
        $this->get(route('admin.customers.image', $other))->assertNotFound();
        $this->get(route('admin.customers.index'))->assertOk()->assertSee('src="'.$adminPhoto.'"', false);
        $this->get(route('admin.customers.show', $owner))->assertOk()->assertSee('src="'.$adminPhoto.'"', false);
        $this->get(route('admin.pets.show', $pet))->assertOk()->assertSee('src="'.$adminPhoto.'"', false);
    }

    public function test_admin_can_search_and_read_customer_details_without_editing_them(): void
    {
        $customer = User::factory()->create(['name' => 'Specific Customer']);
        $admin = $this->admin();
        $this->actingAs($admin)->get(route('admin.customers.index', ['q' => 'specific']))
            ->assertOk()->assertSee('Specific Customer')->assertSee('Remove')->assertDontSee('data-open-editor', false);
        $url = route('admin.customers.show', $customer);
        $this->get($url)->assertOk()->assertSee('Contact details')->assertDontSee('Save contact details');
        $this->patch($url, $this->account())->assertMethodNotAllowed();
        $this->assertSame('Specific Customer', $customer->fresh()->name);
        $this->get(route('admin.customers.show', $admin))->assertNotFound();
    }

    public function test_admin_filters_return_only_the_matching_results_for_fetch(): void
    {
        $customer = User::factory()->create(['name' => 'Alpha Customer', 'email' => 'alpha@example.test', 'phone' => '0123456789']);
        User::factory()->create(['name' => 'Beta Customer', 'email' => 'beta@example.test', 'phone' => '123456789']);
        $customer->pets()->create($this->pet());
        Service::create($this->service());

        $this->actingAs($this->admin());
        $headers = ['Accept' => 'application/json', 'X-Page-Fragment' => 'filter-results'];
        $this->get(route('admin.customers.index', ['q' => '0']), $headers)->assertOk()
            ->assertSee('data-ajax-results data-total="1"', false)
            ->assertSee('Alpha Customer')->assertDontSee('Beta Customer')->assertDontSee('<html', false);
        $this->get(route('admin.pets.index', ['species' => 'cat']), $headers)->assertOk()
            ->assertSee('Mochi')->assertDontSee('<html', false);
        $this->get(route('admin.services.index', ['status' => 'active']), $headers)->assertOk()
            ->assertSee('Bath')->assertDontSee('<html', false);
        $this->get(route('admin.services.index', ['status' => 'invalid']), $headers)
            ->assertUnprocessable()->assertJsonValidationErrors('status');
    }

    public function test_admin_can_open_and_save_service_editors_in_place(): void
    {
        $service = Service::create($this->service());
        $this->actingAs($this->admin());
        $headers = ['Accept' => 'application/json', 'X-Page-Fragment' => 'admin-editor'];

        $this->get(route('admin.services.index'))->assertOk()->assertSee('data-admin-dialog', false)
            ->assertSee('data-open-editor', false)->assertSee('js/admin-editor.js')
            ->assertSee('service-actions-heading', false)->assertSee('Delete Bath')
            ->assertSee(route('admin.services.destroy', $service))->assertDontSee('Open full page');
        $this->get(route('admin.services.create'), $headers)->assertOk()
            ->assertSee('data-admin-editor="Add a service"', false)->assertDontSee('<html', false);
        $this->get(route('admin.services.edit', $service), $headers)->assertOk()
            ->assertSee('data-admin-editor="Edit Bath"', false)
            ->assertDontSee('Delete service')->assertDontSee('<html', false);
        $this->putJson(route('admin.services.update', $service), array_replace($this->service(), ['name' => 'Deluxe bath']))
            ->assertOk()->assertJsonPath('message', 'The service was updated.');
        $this->assertSame('Deluxe bath', $service->fresh()->name);
        $this->postJson(route('admin.services.store'), $this->service())->assertCreated()
            ->assertJsonPath('message', 'The service was created.');

    }

    public function test_customer_can_create_update_and_archive_a_pet(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user)->get(route('pets.create'))->assertOk();
        $this->post(route('pets.store'), ['name' => 'Mochi', 'species' => 'cat', 'breed' => 'Mixed', 'gender' => 'female'])
            ->assertSessionHasErrors(['date_of_birth', 'estimated_age_months']);
        $this->post(route('pets.store'), $this->pet())->assertSessionHasNoErrors();

        $pet = $user->pets()->sole();
        $this->assertSame('About 2 yr', $pet->ageLabel());
        $this->get(route('pets.index'))->assertOk()->assertSee('Mochi');
        $this->get(route('pets.show', $pet))->assertOk()->assertSee('Appointment history');
        $this->get(route('pets.edit', $pet))->assertOk();
        $this->put(route('pets.update', $pet), array_replace($this->pet(), ['name' => 'Miso', 'date_of_birth' => '2024-01-01']))
            ->assertRedirect(route('pets.show', $pet));
        $this->assertSame('Miso', $pet->fresh()->name);
        $this->assertNull($pet->fresh()->estimated_age_months);

        $this->delete(route('pets.destroy', $pet))->assertRedirect(route('pets.index'));
        $this->assertSoftDeleted($pet);
        $this->get(route('pets.show', $pet))->assertNotFound();
        $this->actingAs($this->admin())->get(route('admin.pets.show', $pet))->assertOk()->assertSee('Archived');
    }

    public function test_private_pet_photos_and_pets_cannot_be_accessed_by_another_customer(): void
    {
        Storage::fake('local');
        $owner = User::factory()->create();
        $other = User::factory()->create();
        $this->actingAs($owner)->post(route('pets.store'), $this->pet() + ['image' => $this->png()])->assertSessionHasNoErrors();
        $pet = $owner->pets()->sole();
        Storage::disk('local')->assertExists($pet->image_path);
        $this->get(route('pets.image', $pet))->assertOk()->assertHeader('X-Content-Type-Options', 'nosniff');

        $this->actingAs($other)->get(route('pets.image', $pet))->assertForbidden();
        $this->get(route('pets.show', $pet))->assertForbidden();
        $this->get(route('pets.edit', $pet))->assertForbidden();
        $this->put(route('pets.update', $pet), $this->pet())->assertForbidden();
        $this->delete(route('pets.destroy', $pet))->assertForbidden();
        $this->assertNotSoftDeleted($pet);

        $photoUrl = route('pets.image', $pet);
        $this->actingAs($this->admin())->get(route('admin.pets.index'))
            ->assertOk()->assertSee('src="'.$photoUrl.'"', false);
        $this->get(route('admin.pets.index', ['species' => $pet->species]), ['X-Page-Fragment' => 'filter-results'])
            ->assertOk()->assertSee('src="'.$photoUrl.'"', false)->assertDontSee('<html', false);
        $this->get($photoUrl)->assertOk();
    }

    public function test_uploads_must_be_safe_raster_images(): void
    {
        Storage::fake('local');
        $this->actingAs(User::factory()->create())->post(route('pets.store'), $this->pet() + [
            'image' => UploadedFile::fake()->createWithContent('image.svg', '<svg xmlns="http://www.w3.org/2000/svg"></svg>'),
        ])->assertSessionHasErrors('image');

        $this->assertDatabaseCount('pets', 0);
    }

    public function test_dog_api_data_is_cached_and_outages_leave_pet_features_working(): void
    {
        $user = User::factory()->create();
        $pet = $user->pets()->create(array_replace($this->pet(), ['species' => 'dog', 'breed' => 'Golden Retriever']));
        Http::fake(['dogapi.dog/*' => Http::sequence()->push([
            'data' => [['attributes' => ['name' => 'Golden Retriever', 'description' => 'An outgoing, friendly breed.']]],
        ])->pushStatus(503)]);

        $this->actingAs($user)->get(route('pets.show', $pet))->assertOk()->assertSee('An outgoing, friendly breed.');
        $this->get(route('pets.show', $pet))->assertOk()->assertSee('An outgoing, friendly breed.');
        Http::assertSentCount(1);

        cache()->flush();
        $this->get(route('pets.show', $pet))->assertOk()->assertDontSee('An outgoing, friendly breed.');
        $this->post(route('pets.store'), array_replace($this->pet(), ['species' => 'dog']))->assertSessionHasNoErrors();
        $this->assertDatabaseCount('pets', 2);
        Http::assertSentCount(2);
    }

    public function test_admin_can_create_update_deactivate_and_delete_unused_service(): void
    {
        Storage::fake('local');
        $this->actingAs($this->admin())->get(route('admin.services.create'))->assertOk();
        $this->post(route('admin.services.store'), $this->service() + ['image' => $this->png()])->assertRedirect(route('admin.services.index'));
        $service = Service::sole();
        $this->assertSame('17000.25', $service->price);
        $this->assertNotNull($service->image_path);
        $this->get(route('admin.services.edit', $service))->assertOk();
        $this->get(route('services.image', $service))->assertOk();

        $this->put(route('admin.services.update', $service), array_replace($this->service(), ['name' => 'Gentle bath', 'price' => '17000.50', 'active' => 0]))
            ->assertRedirect(route('admin.services.index'));
        $this->assertSame('17000.50', $service->fresh()->price);
        $this->assertFalse($service->fresh()->active);
        $this->get(route('admin.services.index', ['status' => 'inactive']))->assertOk()->assertSee('Gentle bath');

        $this->post(route('logout'));
        $this->get(route('services.index'))->assertOk()->assertDontSee('Gentle bath');
        $this->get(route('services.image', $service))->assertNotFound();
        $this->actingAs($this->admin())->deleteJson(route('admin.services.destroy', $service))
            ->assertOk()->assertJsonPath('message', 'The service was deleted.');
        $this->assertDatabaseCount('services', 0);
        Storage::disk('local')->assertMissing($service->image_path);
    }

    public function test_seed_is_repeatable_and_public_pages_render(): void
    {
        $this->seed();
        $this->seed();
        $this->assertDatabaseCount('services', 7);
        $this->get(route('home'))->assertOk()->assertSee('Basic Bath');
        $this->get(route('about'))->assertOk();
        $this->get(route('contact'))->assertOk();
        $this->get(route('register'))->assertOk();
        $this->get(route('services.index'))->assertOk()->assertSee('Spa Treatment');
    }

    private function account(): array
    {
        return ['name' => 'Kay', 'email' => 'kay@example.test', 'phone' => '09123456789', 'region' => 'Yangon', 'township' => 'Kamayut'];
    }

    private function pet(): array
    {
        return ['name' => 'Mochi', 'species' => 'cat', 'breed' => 'Mixed', 'gender' => 'female', 'estimated_age_months' => 24];
    }

    private function service(): array
    {
        return ['name' => 'Bath', 'description' => 'A gentle bath.', 'price' => '17000.25', 'duration_minutes' => 30, 'active' => 1];
    }

    private function admin(): User
    {
        $user = User::factory()->create();
        $user->forceFill(['role' => 'admin'])->save();

        return $user;
    }

    private function png(): UploadedFile
    {
        return UploadedFile::fake()->createWithContent('pet.png', base64_decode(
            'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+a7t8AAAAASUVORK5CYII=',
        ));
    }
}
