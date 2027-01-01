<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class SuccessMessageTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_page_after_a_save_receives_the_success_message(): void
    {
        $role = Role::forceCreate(['name' => 'Administrator', 'slug' => 'administrator']);
        $company = Company::create(['name' => 'Sample Freight']);

        $this->actingAs(User::factory()->create(['role_id' => $role->id, 'active' => true]));

        $this->put("/companies/{$company->id}", ['name' => 'Sample Freight'])
            ->assertSessionHasNoErrors();

        $this->get("/companies/{$company->id}")->assertInertia(fn (Assert $page) => $page
            ->where('flash.success', 'Changes saved.')
            ->has('auth.user')
            ->has('auth.permissions'));
    }
}
