<?php

namespace Tests\Feature;

use App\Enums\VitalOrgan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_are_redirected_to_the_login_page()
    {
        $this->get('/dashboard')->assertRedirect('/login');
    }

    public function test_vital_users_can_visit_the_dashboard()
    {
        $user = User::factory()->vital(VitalOrgan::Brain)->create();
        $this->actingAs($user);

        $this->get('/dashboard')->assertOk();
    }

    public function test_part_users_receive_forbidden_on_dashboard()
    {
        $user = User::factory()->create();
        $this->actingAs($user);

        $this->get('/dashboard')->assertForbidden();
    }
}
