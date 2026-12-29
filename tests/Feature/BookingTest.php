<?php

namespace Tests\Feature;

use App\Models\Appointment;
use App\Models\Pet;
use App\Models\Service;
use App\Models\User;
use Illuminate\Database\MySqlConnection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use PDO;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class BookingTest extends TestCase
{
    private const DATE = '2030-04-02';

    private User $customer;

    private Pet $pet;

    private Service $bath;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo(now()->setDate(2030, 4, 1)->setTime(10, 0));
        $this->customer = User::factory()->create();
        $this->pet = $this->petFor($this->customer);
        $this->bath = Service::create([
            'name' => 'Bath', 'description' => 'A gentle bath.', 'price' => '10000.25',
            'duration_minutes' => 45, 'active' => true,
        ]);
    }

    public function test_multiple_services_use_a_single_buffer_and_preserve_server_side_snapshots(): void
    {
        $trim = Service::create([
            'name' => 'Trim', 'description' => 'A tidy trim.', 'price' => '5000.40',
            'duration_minutes' => 30, 'active' => true,
        ]);
        $payload = $this->payload('10:00', ['service_ids' => [$this->bath->id, $trim->id], 'total_price' => '0.00', 'reserved_minutes' => 1, 'status' => 'completed']);
        $this->actingAs($this->customer)->get(route('appointments.create'))->assertOk()->assertSee('Preferred start time');
        $this->postJson(route('appointments.availability'), $payload)->assertOk()->assertJson([
            'start_time' => '10:00:00', 'end_time' => '11:30:00', 'service_minutes' => 75,
            'buffer_minutes' => 15, 'reserved_minutes' => 90, 'total_price' => '15000.65',
        ]);
        $this->post(route('appointments.store'), $payload)->assertSessionHasNoErrors();

        $appointment = Appointment::sole();
        $this->assertSame('pending', $appointment->status);
        $this->assertSame('unpaid', $appointment->payment_status);
        $this->assertSame('cash', $appointment->payment_method);
        $this->assertSame('15000.65', $appointment->total_price);
        $this->assertSame(90, $appointment->reserved_minutes);
        $this->assertSame(15, $appointment->buffer_minutes);

        $trim->update(['name' => 'Premium trim', 'price' => '99999.99', 'duration_minutes' => 90]);
        $this->assertDatabaseHas('appointment_service', [
            'appointment_id' => $appointment->id, 'service_id' => $trim->id,
            'service_name' => 'Trim', 'price' => '5000.40', 'duration_minutes' => 30,
        ]);
        $this->get(route('appointments.show', $appointment))->assertOk()->assertSee('15,000.65 MMK')->assertSee('Trim')->assertDontSee('Premium trim');
        $this->get(route('appointments.index'))->assertOk()->assertSee($appointment->reference);
    }

    #[DataProvider('intervalCases')]
    public function test_overlap_boundaries_and_business_hours(string $time, bool $available, string $message): void
    {
        $this->existing('09:00:00', '10:00:00', 'pending');
        $this->existing('12:00:00', '14:00:00', 'confirmed');

        $response = $this->actingAs($this->customer)->postJson(route('appointments.availability'), $this->payload($time));
        $response->assertStatus($available ? 200 : 422)->assertJsonPath('available', $available)
            ->assertJsonPath('message', fn ($value) => str_contains($value, $message));

        if (! $available) {
            $this->post(route('appointments.store'), $this->payload($time))->assertSessionHasErrors('start_time');
            $this->assertDatabaseCount('appointments', 2);
        }
    }

    public static function intervalCases(): array
    {
        return [
            ['08:45', false, 'opens at 09:00'],
            ['09:00', false, 'overlaps'],
            ['09:30', false, 'overlaps'],
            ['10:00', true, 'finish at 11:00'],
            ['10:01', false, '15-minute increments'],
            ['10:15', true, 'finish at 11:15'],
            ['10:30', true, 'finish at 11:30'],
            ['11:00', true, 'finish at 12:00'],
            ['11:15', false, 'overlaps'],
            ['14:00', true, 'finish at 15:00'],
            ['17:00', true, 'finish at 18:00'],
            ['17:15', false, 'after shop closing time'],
        ];
    }

    public function test_past_dates_and_times_are_rejected_before_saving(): void
    {
        $this->actingAs($this->customer);
        foreach (['2030-03-31', '2030-04-01'] as $date) {
            $payload = $this->payload('09:45', ['appointment_date' => $date]);
            $this->postJson(route('appointments.availability'), $payload)->assertUnprocessable()
                ->assertJsonPath('message', 'Please select a future appointment time.');
            $this->post(route('appointments.store'), $payload)->assertSessionHasErrors('start_time');
        }
        $this->assertDatabaseCount('appointments', 0);
    }

    public function test_booked_intervals_expose_only_time_and_booking_label(): void
    {
        $this->existing('09:00:00', '10:00:00', 'pending');
        $this->existing('12:00:00', '14:00:00', 'confirmed');
        $this->existing('14:00:00', '15:00:00', 'cancelled');
        $this->existing('15:00:00', '16:00:00', 'completed');

        $this->actingAs($this->customer)->getJson(route('appointments.intervals', ['appointment_date' => self::DATE]))
            ->assertOk()->assertExactJson(['intervals' => [
                ['start_time' => '09:00', 'end_time' => '10:00', 'status' => 'Booked'],
                ['start_time' => '12:00', 'end_time' => '14:00', 'status' => 'Booked'],
            ]]);

        $this->post(route('appointments.store'), $this->payload('14:30'))->assertSessionHasNoErrors();
        $this->assertDatabaseCount('appointments', 5);
    }

    public function test_final_submission_cannot_double_book_a_time_that_two_customers_checked(): void
    {
        $other = User::factory()->create();
        $otherPet = $this->petFor($other);
        $payload = $this->payload('10:00');
        $otherPayload = $this->payload('10:00', ['pet_id' => $otherPet->id]);
        $this->actingAs($this->customer)->postJson(route('appointments.availability'), $payload)->assertOk();
        $this->actingAs($other)->postJson(route('appointments.availability'), $otherPayload)->assertOk();

        $this->actingAs($this->customer)->post(route('appointments.store'), $payload)->assertSessionHasNoErrors();
        $this->actingAs($other)->post(route('appointments.store'), $otherPayload)->assertSessionHasErrors('start_time');
        $this->assertDatabaseCount('appointments', 1);
        $this->assertDatabaseCount('appointment_service', 1);
        $this->assertDatabaseCount('appointment_days', 1);
    }

    public function test_inactive_services_are_hidden_and_never_bookable(): void
    {
        $this->actingAs($this->customer)->postJson(route('appointments.availability'), $this->payload('10:00'))->assertOk();
        $this->bath->update(['active' => false]);

        $this->get(route('appointments.create'))->assertOk()->assertSee('No grooming services are available');
        $this->postJson(route('appointments.availability'), $this->payload('10:00'))->assertUnprocessable()->assertJsonValidationErrors('service_ids');
        $this->post(route('appointments.store'), $this->payload('10:00'))->assertSessionHasErrors('service_ids');
        $this->assertDatabaseCount('appointments', 0);
    }

    public function test_public_service_search_and_guest_sign_in_preserve_the_selected_service(): void
    {
        Service::create(['name' => 'Inactive Bath', 'description' => 'Not bookable.', 'price' => '8000.00',
            'duration_minutes' => 30, 'active' => false]);
        $this->petFor($this->customer);
        $headers = ['Accept' => 'application/json', 'X-Page-Fragment' => 'filter-results'];
        $this->get(route('services.index', ['q' => 'bath']), $headers)->assertOk()
            ->assertSee('data-total="1"', false)->assertSee('Book Bath')->assertDontSee('Inactive Bath');

        $booking = route('appointments.create', ['service' => $this->bath->id]);
        $this->get($booking)->assertRedirect(route('login'));
        $this->post(route('login.store'), ['email' => $this->customer->email, 'password' => 'password'])
            ->assertRedirect($booking);
        $this->get($booking)->assertOk()->assertSee('Search grooming services')->assertSee('Search pets')->assertSee('checked', false);
        $this->get(route('appointments.index'))->assertOk()->assertSee('Recently booked');
    }

    public function test_invalid_inputs_other_peoples_pets_and_other_peoples_appointments_are_rejected(): void
    {
        $appointment = $this->existing('09:00:00', '10:00:00');
        $this->actingAs($this->customer)->get(route('appointments.show', $appointment))->assertForbidden();
        $this->get(route('appointments.index'))->assertOk()->assertDontSee($appointment->reference);
        $this->post(route('appointments.store'), $this->payload('10:00', ['pet_id' => $appointment->pet_id]))->assertSessionHasErrors('pet_id');
        $this->postJson(route('appointments.availability'), ['service_ids' => []])->assertUnprocessable()
            ->assertJsonValidationErrors(['service_ids', 'appointment_date', 'start_time']);
        $this->post(route('appointments.store'), $this->payload('10:00', ['service_ids' => [$this->bath->id, (string) $this->bath->id]]))
            ->assertSessionHasErrors();
        $this->patch(route('admin.appointments.update', $appointment), ['status' => 'completed'])->assertForbidden();
    }

    public function test_admin_status_changes_release_time_but_cannot_reopen_a_conflicting_booking(): void
    {
        $appointment = $this->existing('10:00:00', '11:00:00', 'pending');
        $admin = User::factory()->create();
        $admin->forceFill(['role' => 'admin'])->save();
        $changes = ['payment_status' => 'paid', 'payment_method' => 'cash', 'admin_notes' => 'Verified payment offline'];

        $this->actingAs($admin)->get(route('admin.appointments.show', $appointment))->assertOk()
            ->assertSee('data-appointment-update', false)->assertSee('js/appointment-status.js');
        $this->get(route('admin.appointments.index', ['status' => 'pending', 'q' => $appointment->reference]))
            ->assertOk()->assertSee($appointment->reference);
        $headers = ['Accept' => 'application/json', 'X-Page-Fragment' => 'filter-results'];
        $this->get(route('admin.appointments.index', ['status' => 'pending']), $headers)
            ->assertOk()->assertSee($appointment->reference)->assertDontSee('<html', false);
        $this->patchJson(route('admin.appointments.update', $appointment), $changes + ['status' => 'confirmed'])
            ->assertOk()->assertJsonPath('status', 'confirmed')->assertJsonPath('payment_status', 'paid')
            ->assertJsonPath('payment_method_label', Appointment::METHODS['cash']);
        $this->assertSame('confirmed', $appointment->fresh()->status);
        $this->patch(route('admin.appointments.update', $appointment), $changes + ['status' => 'cancelled'])->assertSessionHasNoErrors();

        $this->actingAs($this->customer)->post(route('appointments.store'), $this->payload('10:00'))->assertSessionHasNoErrors();
        $this->get(route('appointments.index', ['status' => 'pending']), $headers)
            ->assertOk()->assertSee('data-ajax-results data-total="1"', false)
            ->assertDontSee($appointment->reference)->assertDontSee('<html', false);
        $this->actingAs($admin)->patchJson(route('admin.appointments.update', $appointment), $changes + ['status' => 'pending'])
            ->assertUnprocessable()->assertJsonValidationErrors('status');
        $this->assertSame('cancelled', $appointment->fresh()->status);
        $this->assertSame('paid', $appointment->fresh()->payment_status);
    }

    public function test_legacy_single_service_history_survives_pet_removal_and_service_changes(): void
    {
        $appointment = $this->existing('09:00:00', '10:00:00', owner: $this->customer);
        $this->bath->update(['price' => '99999.99', 'duration_minutes' => 120]);
        $this->actingAs($this->customer)->delete(route('pets.destroy', $appointment->pet))->assertSessionHasNoErrors();
        $this->get(route('appointments.show', $appointment))->assertOk()->assertSee('10,000.25 MMK')->assertSee('45 min');
        $this->assertDatabaseHas('appointments', ['id' => $appointment->id, 'pet_id' => $appointment->pet_id]);

        $admin = User::factory()->create();
        $admin->forceFill(['role' => 'admin'])->save();
        $this->actingAs($admin)->deleteJson(route('admin.services.destroy', $this->bath))
            ->assertUnprocessable()->assertJsonValidationErrors('service');
        $this->assertDatabaseHas('services', ['id' => $this->bath->id]);
    }

    public function test_admin_can_save_appointment_state_from_the_list_without_replacing_other_fields(): void
    {
        $appointment = $this->existing('10:00:00', '11:00:00', 'pending');
        $appointment->update(['admin_notes' => 'Keep the pet separate on arrival.']);
        $stateUrl = route('admin.appointments.state', $appointment);
        $this->actingAs($this->customer)->patchJson($stateUrl, ['status' => 'confirmed'])->assertForbidden();

        $admin = User::factory()->create();
        $admin->forceFill(['role' => 'admin'])->save();
        $formId = 'appointment-state-'.$appointment->id;
        $this->actingAs($admin)->get(route('admin.appointments.index'))->assertOk()
            ->assertSee('aria-label="Admin navigation"', false)
            ->assertSee('data-quick-appointment', false)
            ->assertSee('name="payment_method"', false)
            ->assertSee('form="'.$formId.'"', false)
            ->assertSee($stateUrl)
            ->assertSee(route('admin.appointments.show', $appointment));

        $this->patchJson($stateUrl, ['status' => 'invalid'])->assertUnprocessable()
            ->assertJsonValidationErrors('status');
        $this->patchJson($stateUrl, ['status' => 'confirmed'])->assertOk()->assertJsonPath('status', 'confirmed');
        $this->patchJson($stateUrl, ['payment_status' => 'paid', 'payment_method' => 'wave_pay'])->assertOk()
            ->assertJsonPath('status', 'confirmed')->assertJsonPath('payment_method', 'wave_pay')
            ->assertJsonPath('payment_received_on', '2030-04-01');
        $this->assertDatabaseHas('appointments', [
            'id' => $appointment->id,
            'status' => 'confirmed',
            'payment_status' => 'paid',
            'payment_method' => 'wave_pay',
            'admin_notes' => 'Keep the pet separate on arrival.',
        ]);
    }

    public function test_admin_can_correct_the_payment_date_and_status_updates_preserve_it(): void
    {
        $appointment = $this->existing('10:00:00', '11:00:00');
        $admin = User::factory()->create();
        $admin->forceFill(['role' => 'admin'])->save();
        $updateUrl = route('admin.appointments.update', $appointment);
        $stateUrl = route('admin.appointments.state', $appointment);
        $data = ['status' => 'confirmed', 'payment_status' => 'paid', 'payment_method' => 'aya_pay'];

        $this->actingAs($admin)->patchJson($updateUrl, $data + ['payment_received_on' => '2030-04-02'])
            ->assertUnprocessable()->assertJsonValidationErrors('payment_received_on');
        $this->patchJson($updateUrl, $data + ['payment_received_on' => '2030-03-31'])
            ->assertOk()->assertJsonPath('payment_received_on', '2030-03-31');
        $this->patchJson($stateUrl, ['status' => 'completed'])
            ->assertOk()->assertJsonPath('payment_received_on', '2030-03-31');
        $this->patchJson($stateUrl, ['payment_status' => 'refunded'])
            ->assertOk()->assertJsonPath('payment_received_on', null);
    }

    public function test_admin_can_count_and_filter_appointments_by_one_day_or_an_inclusive_range(): void
    {
        $outside = $this->existing('10:00:00', '11:00:00');
        $outside->update(['appointment_date' => '2028-01-01']);
        $first = $this->existing('11:00:00', '12:00:00', 'confirmed');
        $first->update(['appointment_date' => '2027-12-01']);
        $last = $this->existing('12:00:00', '13:00:00', 'pending');
        $last->update(['appointment_date' => '2027-12-31']);

        $admin = User::factory()->create();
        $admin->forceFill(['role' => 'admin'])->save();
        $this->actingAs($admin);
        $headers = ['Accept' => 'application/json', 'X-Page-Fragment' => 'filter-results'];
        $range = ['from' => '2027-12-01', 'to' => '2027-12-31'];
        $this->get(route('admin.appointments.index', $range), $headers)->assertOk()
            ->assertSee('2 appointments found')->assertSee($first->reference)->assertSee($last->reference)
            ->assertDontSee($outside->reference)->assertDontSee('<html', false);
        $this->get(route('admin.appointments.index', $range + ['status' => 'confirmed']), $headers)->assertOk()
            ->assertSee('1 appointment found')->assertSee($first->reference)->assertDontSee($last->reference);
        $this->get(route('admin.appointments.index', ['date' => '2027-12-31']), $headers)->assertOk()
            ->assertSee('1 appointment found')->assertSee($last->reference)->assertDontSee($first->reference);
        $this->get(route('admin.appointments.index', $range + ['date' => '2027-12-31']), $headers)
            ->assertUnprocessable()->assertJsonValidationErrors('date');
        $this->get(route('admin.appointments.index', ['from' => '2027-12-01']), $headers)
            ->assertUnprocessable()->assertJsonValidationErrors('to');
    }

    public function test_admin_appointment_filters_total_only_matching_completed_paid_appointments(): void
    {
        $this->customer->update(['name' => 'Private report customer']);
        $this->bath->update(['name' => 'Private report service']);
        $records = [
            ['cash', '100000.10', '2027-01-01', 'completed', 'paid', '2027-01-01'],
            ['cash', '399999.90', '2027-02-28', 'completed', 'paid', '2027-02-28'],
            ['kpay', '25000.30', '2027-01-14', 'completed', 'paid', '2027-01-14'],
            ['wave_pay', '1000.05', '2027-01-14', 'completed', 'paid', '2027-01-14'],
            ['aya_pay', '4000.15', '2027-02-14', 'completed', 'paid', '2027-02-14'],
            ['bank_transfer', '1225.20', null, 'completed', 'paid', '2027-02-28'],
            ['cash', '900000.99', '2027-02-28', 'completed', 'paid', '2027-03-01'],
            ['cash', '900000.99', '2027-01-20', 'confirmed', 'paid', '2027-01-20'],
            ['cash', '900000.99', null, 'completed', 'unpaid', '2027-01-20'],
            ['cash', '900000.99', '2027-02-20', 'completed', 'refunded', '2027-02-20'],
        ];
        foreach ($records as [$method, $amount, $receivedOn, $status, $payment, $date]) {
            $this->existing('10:00:00', '11:00:00', owner: $this->customer)->update([
                'appointment_date' => $date, 'status' => $status, 'payment_status' => $payment,
                'payment_method' => $method, 'payment_received_on' => $receivedOn, 'total_price' => $amount,
            ]);
        }

        $dates = ['from' => '2027-01-01', 'to' => '2027-02-28'];
        $url = route('admin.appointments.index', $dates);
        $this->get($url)->assertRedirect(route('login'));
        $this->actingAs($this->customer)->get($url)->assertForbidden();
        $admin = User::factory()->create();
        $admin->forceFill(['role' => 'admin'])->save();
        $this->actingAs($admin)->get($url)->assertOk()
            ->assertSee('Total received')->assertSee('data-received-total="531,225.70 MMK"', false)
            ->assertDontSee('Completed and paid appointments matching the filters')
            ->assertSee('Bank transfer (legacy)')->assertDontSee('Payment report');
        $this->get('/admin/payments')->assertNotFound();

        $headers = ['Accept' => 'application/json', 'X-Page-Fragment' => 'filter-results'];
        $this->get(route('admin.appointments.index', $dates + ['payment_method' => 'cash', 'payment_status' => 'paid']), $headers)
            ->assertOk()->assertSee('3 appointments found')->assertSee('data-received-total="500,000 MMK"', false)
            ->assertDontSee('25,000.30 MMK')->assertDontSee('<html', false);
        $this->get(route('admin.appointments.index', $dates + ['payment_method' => 'cash', 'payment_status' => 'refunded']), $headers)
            ->assertOk()->assertSee('1 appointment found')->assertSee('data-received-total="0 MMK"', false);
        $this->get(route('admin.appointments.index', ['date' => '2027-02-28']), $headers)
            ->assertOk()->assertSee('data-received-total="401,225.10 MMK"', false);
    }

    public function test_removing_a_customer_disables_access_and_preserves_booking_and_payment_history(): void
    {
        $appointment = $this->existing('09:00:00', '10:00:00', 'completed', $this->customer);
        $appointment->update(['payment_status' => 'paid', 'payment_method' => 'cash', 'payment_received_on' => self::DATE]);
        $otherAppointment = $this->existing('11:00:00', '12:00:00');
        $remove = route('admin.customers.destroy', $this->customer);
        $this->actingAs($this->customer)->deleteJson($remove)->assertForbidden();

        $admin = User::factory()->create();
        $admin->forceFill(['role' => 'admin'])->save();
        $this->actingAs($admin)->deleteJson(route('admin.customers.destroy', $admin))->assertNotFound();
        $this->deleteJson($remove)->assertOk()->assertJsonPath('message', 'The customer was removed.');
        $this->assertSoftDeleted($this->customer);
        $this->assertDatabaseHas('pets', ['id' => $appointment->pet_id]);
        $this->get(route('admin.customers.index'))->assertOk()->assertDontSee($this->customer->email);
        $this->get(route('admin.customers.show', $this->customer))->assertOk()
            ->assertSee('Archived')->assertSee('Appointment history')
            ->assertSee($appointment->reference)->assertSee(route('admin.appointments.show', $appointment))
            ->assertSee($this->bath->name)->assertDontSee($otherAppointment->reference);
        $this->get(route('admin.appointments.show', $appointment))->assertOk()->assertSee($this->customer->name);
        $this->get(route('admin.pets.show', $appointment->pet_id))->assertOk()->assertSee($this->customer->name);
        $this->get(route('admin.appointments.index', ['date' => self::DATE]))->assertOk()
            ->assertSee('data-received-total="10,000.25 MMK"', false);

        $sessionKey = auth()->guard('web')->getName();
        auth()->forgetGuards();
        $this->withSession([$sessionKey => $this->customer->id])->get(route('dashboard'))->assertRedirect(route('login'));
        $this->post(route('login.store'), ['email' => $this->customer->email, 'password' => 'password'])
            ->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_archived_customers_can_be_filtered_and_restored_by_an_admin(): void
    {
        $customer = $this->customer;
        $customer->update(['name' => 'Mochi Owner']);
        $other = User::factory()->create(['name' => 'Active Owner']);
        $appointment = $this->existing('09:00:00', '10:00:00', 'completed', $customer);
        $appointment->update(['payment_status' => 'paid']);
        $customer->delete();

        $restoreUrl = route('admin.customers.restore', $customer);
        $this->actingAs($other)->patchJson($restoreUrl)->assertForbidden();
        $admin = User::factory()->create();
        $admin->forceFill(['role' => 'admin'])->save();
        $this->actingAs($admin)->get(route('admin.customers.index'))->assertOk()
            ->assertSee('Active Owner')->assertDontSee('Mochi Owner');

        $archivedUrl = route('admin.customers.index', ['status' => 'archived', 'q' => 'Mochi']);
        $headers = ['Accept' => 'application/json', 'X-Page-Fragment' => 'filter-results'];
        $this->get($archivedUrl, $headers)->assertOk()->assertSee('Mochi Owner')
            ->assertSee($restoreUrl)->assertSee('Restore')->assertDontSee('Active Owner')->assertDontSee('<html', false);
        $this->patchJson(route('admin.customers.restore', $other))->assertNotFound();

        config(['session.driver' => 'database']);
        DB::table('sessions')->insert([
            ['id' => 'old-customer-session', 'user_id' => $customer->id, 'payload' => '', 'last_activity' => now()->timestamp],
            ['id' => 'other-customer-session', 'user_id' => $other->id, 'payload' => '', 'last_activity' => now()->timestamp],
        ]);
        $this->patchJson($restoreUrl)->assertOk()->assertJsonPath('message', 'The customer was restored.');
        $this->assertNotSoftDeleted($customer);
        $this->assertDatabaseHas('users', ['id' => $customer->id, 'remember_token' => null]);
        $this->assertDatabaseMissing('sessions', ['id' => 'old-customer-session']);
        $this->assertDatabaseHas('sessions', ['id' => 'other-customer-session']);
        $this->assertDatabaseHas('pets', ['id' => $appointment->pet_id, 'user_id' => $customer->id]);
        $this->assertDatabaseHas('appointments', ['id' => $appointment->id, 'user_id' => $customer->id, 'payment_status' => 'paid']);
        $this->get($archivedUrl, $headers)->assertOk()->assertSee('No archived customers match this view');
        $this->get(route('admin.customers.index'))->assertOk()->assertSee('Mochi Owner');

        $this->post(route('logout'))->assertRedirect(route('home'));
        $this->post(route('login.store'), ['email' => $customer->email, 'password' => 'password'])
            ->assertRedirect(route('home'));
        $this->assertAuthenticatedAs($customer);
    }

    public function test_mysql_schema_compiles_all_money_fields_as_decimal_ten_two_without_connecting(): void
    {
        $sqliteSchema = Schema::getFacadeRoot();
        $pdo = $this->createMock(PDO::class);
        $pdo->method('getAttribute')->with(PDO::ATTR_SERVER_VERSION)->willReturn('8.0.36');
        $mysql = new MySqlConnection($pdo, 'offline', '', [
            'driver' => 'mysql', 'charset' => 'utf8mb4', 'engine' => 'InnoDB',
        ]);
        Schema::swap($mysql->getSchemaBuilder());

        try {
            $statements = $mysql->pretend(function () {
                (require database_path('migrations/2026_12_12_000002_create_grooming_catalog.php'))->up();
                (require database_path('migrations/2026_12_12_000003_create_appointment_schedule.php'))->up();
            });
        } finally {
            Schema::swap($sqliteSchema);
        }

        $sql = collect($statements)->pluck('query');
        $this->assertMatchesRegularExpression('/create table .services. .*? .price. decimal\\(10, 2\\)/i', $sql->join("\n"));
        $this->assertMatchesRegularExpression('/create table .appointments. .*? .total_price. decimal\\(10, 2\\)/i', $sql->join("\n"));
        $this->assertMatchesRegularExpression('/create table .appointment_service. .*? .price. decimal\\(10, 2\\)/i', $sql->join("\n"));
    }

    private function existing(string $start, string $end, string $status = 'confirmed', ?User $owner = null): Appointment
    {
        $owner ??= User::factory()->create();
        $pet = $this->petFor($owner);

        return $owner->appointments()->create([
            'reference' => 'PS-'.Str::ulid(), 'pet_id' => $pet->id, 'service_id' => $this->bath->id,
            'appointment_date' => self::DATE, 'start_time' => $start, 'end_time' => $end,
            'service_minutes' => 45, 'buffer_minutes' => 15, 'reserved_minutes' => 60,
            'total_price' => '10000.25', 'status' => $status,
        ]);
    }

    private function petFor(User $owner): Pet
    {
        return $owner->pets()->create(['name' => 'Rin', 'species' => 'cat', 'breed' => 'Mixed', 'gender' => 'male', 'estimated_age_months' => 24]);
    }

    private function payload(string $start, array $changes = []): array
    {
        return array_replace([
            'pet_id' => $this->pet->id, 'service_ids' => [$this->bath->id],
            'appointment_date' => self::DATE, 'start_time' => $start, 'payment_method' => 'cash',
        ], $changes);
    }
}
