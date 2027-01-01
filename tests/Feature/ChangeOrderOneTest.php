<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\Driver;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use App\Models\Vehicle;
use App\Support\Permissions;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class ChangeOrderOneTest extends TestCase
{
    use RefreshDatabase;

    private Company $company;

    protected function setUp(): void
    {
        parent::setUp();

        Permissions::forget();
        $this->company = Company::create(['name' => 'Sample Freight']);
    }

    private function userWith(bool $sensitive): User
    {
        $role = Role::forceCreate(['name' => $sensitive ? 'Administrator' : 'Manager', 'slug' => $sensitive ? 'administrator' : 'manager']);

        if ($sensitive) {
            $role->permissions()->attach(Permission::forceCreate([
                'name' => Permissions::VIEW_SENSITIVE_FIELDS, 'slug' => 'drivers.view_sensitive', 'group' => 'Drivers',
            ])->id);
        }

        return User::factory()->create(['role_id' => $role->id, 'active' => true]);
    }

    private function driverInput(array $extra = []): array
    {
        return ['company_id' => $this->company->id, 'first_name' => 'Sam', 'last_name' => 'Driver', ...$extra];
    }

    private function vehicleInput(array $extra = []): array
    {
        return ['company_id' => $this->company->id, 'vin' => '1FUJGLDR5CSBP1234', ...$extra];
    }

    public function test_an_administrator_can_save_every_new_driver_field(): void
    {
        $this->actingAs($this->userWith(sensitive: true))->post('/drivers', $this->driverInput([
            'hired_on' => '2024-01-10',
            'license_expires_on' => '2028-03-31',
            'hazmat_expires_on' => '2027-06-30',
            'terminated_on' => '2026-12-01',
            'ssn_last_four' => '0042',
        ]))->assertSessionHasNoErrors();

        $driver = Driver::firstOrFail();

        $this->assertSame('2028-03-31', $driver->license_expires_on->toDateString());
        $this->assertSame('2027-06-30', $driver->hazmat_expires_on->toDateString());
        $this->assertSame('2026-12-01', $driver->terminated_on->toDateString());
        $this->assertSame('0042', $driver->ssn_last_four);
        $this->assertStringNotContainsString('0042', DB::table('drivers')->value('ssn_last_four'));

        foreach (["/drivers/{$driver->id}", "/drivers/{$driver->id}/edit"] as $url) {
            $this->get($url)->assertInertia(fn (Assert $page) => $page
                ->where('driver.ssn_last_four', '0042')
                ->where('canViewSensitive', true));
        }
    }

    public function test_the_social_is_neither_sent_to_nor_changed_by_users_without_the_permission(): void
    {
        $driver = Driver::create($this->driverInput(['ssn_last_four' => '1234']));

        $this->actingAs($this->userWith(sensitive: false));

        foreach (["/drivers/{$driver->id}", "/drivers/{$driver->id}/edit"] as $url) {
            $this->get($url)->assertInertia(fn (Assert $page) => $page
                ->missing('driver.ssn_last_four')
                ->where('canViewSensitive', false));
        }

        $this->put("/drivers/{$driver->id}", $this->driverInput(['first_name' => 'Alex', 'ssn_last_four' => '9999']))
            ->assertSessionHasNoErrors();

        $this->assertSame('Alex', $driver->fresh()->first_name);
        $this->assertSame('1234', $driver->fresh()->ssn_last_four);
    }

    public function test_driver_dates_and_the_social_are_validated(): void
    {
        $this->actingAs($this->userWith(sensitive: true));

        $this->post('/drivers', $this->driverInput([
            'hired_on' => '2026-01-10', 'terminated_on' => '2026-01-09', 'ssn_last_four' => '12a4', 'license_expires_on' => 'soon',
        ]))->assertSessionHasErrors(['terminated_on', 'ssn_last_four', 'license_expires_on']);

        $this->post('/drivers', $this->driverInput(['ssn_last_four' => '123']))->assertSessionHasErrors('ssn_last_four');

        // A termination date with no hire date on file is allowed.
        $this->post('/drivers', $this->driverInput(['terminated_on' => '2026-01-09']))->assertSessionHasNoErrors();
    }

    public function test_vehicle_type_is_dot_or_non_dot_and_gvwr_takes_commas(): void
    {
        $this->actingAs($this->userWith(sensitive: false));

        $this->post('/vehicles', $this->vehicleInput(['vehicle_type' => 'tractor', 'gvwr' => 'heavy']))
            ->assertSessionHasErrors(['vehicle_type', 'gvwr']);

        $this->post('/vehicles', $this->vehicleInput(['vehicle_type' => 'non-dot', 'body_type' => 'trailer', 'gvwr' => '80,000']))
            ->assertSessionHasNoErrors();

        $vehicle = Vehicle::firstOrFail();

        $this->assertSame(['non-dot', 'trailer', 80000], [$vehicle->vehicle_type, $vehicle->body_type, $vehicle->gvwr]);

        $this->put("/vehicles/{$vehicle->id}", $this->vehicleInput(['gvwr' => '']))->assertSessionHasNoErrors();
        $this->assertNull($vehicle->fresh()->gvwr);
    }

    public function test_every_new_company_field_saves_and_shows(): void
    {
        $fields = [
            'txdmv_number' => '006123456C', 'ein' => '12-3456789',
            'owner_name' => 'Pat Owner', 'owner_phone' => '555 0101', 'owner_email' => 'owner@example.com',
            'contact_phone' => '555 0102', 'contact_email' => 'contact@example.com',
            'consortium_name' => 'Test Consortium', 'consortium_phone' => '555 0103', 'consortium_email' => 'drug@example.com',
            'insurance_company' => 'Test Insurance', 'insurance_policy_number' => 'POL-1',
            'insurance_agent_name' => 'Lee Agent', 'insurance_agent_phone' => '555 0104', 'insurance_coverage' => "1,000,000 liability\n100,000 cargo",
        ];

        $this->actingAs($this->userWith(sensitive: false))
            ->put("/companies/{$this->company->id}", ['name' => 'Sample Freight', ...$fields, 'ein' => '123456789'])
            ->assertSessionHasNoErrors();

        $this->get("/companies/{$this->company->id}")->assertInertia(function (Assert $page) use ($fields) {
            foreach ($fields as $name => $value) {
                $page->where("company.{$name}", $value);
            }
        });

        $this->put("/companies/{$this->company->id}", ['name' => 'Sample Freight', 'ein' => '12345', 'owner_email' => 'nope'])
            ->assertSessionHasErrors(['ein', 'owner_email']);

        $this->get('/companies?search=006123')->assertInertia(fn (Assert $page) => $page->has('companies.data', 1));
    }

    public function test_lists_sort_by_the_new_columns_with_blanks_last(): void
    {
        $this->actingAs($this->userWith(sensitive: true));

        Driver::create($this->driverInput(['last_name' => 'Blank']));
        Driver::create($this->driverInput(['last_name' => 'Later', 'license_expires_on' => '2029-01-01', 'ssn_last_four' => '1234']));
        Driver::create($this->driverInput(['last_name' => 'Sooner', 'license_expires_on' => '2027-01-01']));

        $order = fn (string $url) => collect($this->get($url)->inertiaProps('drivers.data'))->pluck('last_name')->all();

        $this->assertSame(['Sooner', 'Later', 'Blank'], $order('/drivers?sort=license_expires_on'));
        $this->assertSame(['Later', 'Sooner', 'Blank'], $order('/drivers?sort=license_expires_on&direction=desc'));
        $this->assertArrayNotHasKey('ssn_last_four', $this->get('/drivers')->inertiaProps('drivers.data.0'));

        foreach (['companies?sort=txdmv_number', 'companies?sort=owner_name', 'drivers?sort=hazmat_expires_on', 'vehicles?sort=vehicle_type', 'vehicles?sort=gvwr', 'vehicles?sort=id;drop'] as $url) {
            $this->get('/'.$url)->assertOk();
        }
    }

    public function test_the_migration_keeps_the_old_vehicle_type_and_can_be_undone(): void
    {
        $migration = require database_path('migrations/2027_01_01_000000_add_change_order_1_fields.php');
        $migration->down();

        DB::table('vehicles')->insert(['company_id' => $this->company->id, 'vin' => 'OLDVEHICLE12345', 'vehicle_type' => 'tractor']);

        $migration->up();
        $row = DB::table('vehicles')->first();
        $this->assertSame([null, 'tractor'], [$row->vehicle_type, $row->body_type]);

        $migration->down();
        $this->assertSame('tractor', DB::table('vehicles')->value('vehicle_type'));

        $migration->up();
    }
}
