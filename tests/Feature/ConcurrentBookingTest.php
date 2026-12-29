<?php

namespace Tests\Feature;

use App\Models\Service;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Symfony\Component\Process\Process;
use Tests\TestCase;

class ConcurrentBookingTest extends TestCase
{
    public function test_concurrent_submissions_for_an_empty_date_only_create_one_reservation(): void
    {
        $database = tempnam(sys_get_temp_dir(), 'paw-race-');
        $this->assertIsString($database);
        $lockSignal = $database.'.lock';
        $secondSignal = $database.'.second';
        $workers = [];

        try {
            DB::purge('sqlite');
            config(['database.connections.sqlite.database' => $database]);
            $this->artisan('migrate', ['--force' => true])->assertSuccessful();

            $service = Service::create([
                'name' => 'Bath', 'description' => 'A gentle bath.',
                'price' => '10000.00', 'duration_minutes' => 45, 'active' => true,
            ]);
            $date = today()->addWeek()->toDateString();

            foreach ([true, false] as $first) {
                $customer = User::factory()->create();
                $pet = $customer->pets()->create([
                    'name' => 'Kit', 'species' => 'cat', 'breed' => 'Mixed',
                    'gender' => 'unknown', 'estimated_age_months' => 24,
                ]);

                $worker = new Process([
                    PHP_BINARY, '-r', $this->workerCode(), $database,
                    (string) $customer->id, (string) $pet->id, (string) $service->id, $date, $first ? 'first' : 'second',
                ], base_path(), ['DB_CONNECTION' => 'sqlite', 'DB_DATABASE' => $database, 'DB_URL' => ''], timeout: 18);
                $workers[] = $worker;
                $worker->start();
            }

            $this->assertSame(0, $workers[0]->wait(), $workers[0]->getErrorOutput());
            $this->assertSame(2, $workers[1]->wait(), $workers[1]->getErrorOutput());
            $this->assertFileExists($lockSignal);
            $this->assertFileExists($secondSignal);
            $this->assertStringContainsString('overlaps', $workers[1]->getOutput());
            $this->assertDatabaseCount('appointments', 1);
            $this->assertDatabaseCount('appointment_service', 1);
            $this->assertDatabaseCount('appointment_days', 1);
        } finally {
            foreach ($workers as $worker) {
                $worker->stop(1);
            }
            DB::purge('sqlite');
            foreach ([$database, $lockSignal, $secondSignal] as $path) {
                if (is_file($path)) {
                    unlink($path);
                }
            }
        }
    }

    private function workerCode(): string
    {
        return <<<'PHP'
            require 'vendor/autoload.php';
            $app = require 'bootstrap/app.php';
            $app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

            [, $database, $user, $pet, $service, $date, $worker] = $argv;
            if (config('database.default') !== 'sqlite'
                || config('database.connections.sqlite.database') !== $database
                || config('database.connections.sqlite.url')) {
                throw new RuntimeException('The worker requires its isolated SQLite fixture.');
            }

            $waitFor = static function (string $path) {
                $deadline = microtime(true) + 8;
                while (! is_file($path)) {
                    if (microtime(true) >= $deadline) {
                        throw new RuntimeException('The competing booking did not reach the race synchronization point.');
                    }
                    usleep(20_000);
                    clearstatcache(true, $path);
                }
            };

            $customer = App\Models\User::findOrFail($user);
            if ($worker === 'first') {
                Illuminate\Support\Facades\DB::listen(function ($query) use ($database, $waitFor) {
                    if (! str_contains($query->sql, 'appointment_days')) {
                        return;
                    }
                    touch($database.'.lock');
                    $waitFor($database.'.second');
                    usleep(300_000);
                });
            } else {
                $waitFor($database.'.lock');
                touch($database.'.second');
            }

            try {
                $app->make(App\Services\AppointmentScheduler::class)->book($customer, [
                    'pet_id' => $pet, 'service_ids' => [$service], 'appointment_date' => $date,
                    'start_time' => '09:00', 'payment_method' => 'cash',
                ]);
            } catch (Illuminate\Validation\ValidationException $error) {
                fwrite(STDOUT, $error->getMessage());
                exit(2);
            }
            PHP;
    }
}
