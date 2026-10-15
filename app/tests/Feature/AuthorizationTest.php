<?php

namespace Tests\Feature;

use App\Models\Agent;
use App\Models\AgentType;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Tests\TestCase;

class AuthorizationTest extends TestCase
{
    use RefreshDatabase;

    public function test_three_roles_have_the_approved_permissions(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $editor = User::factory()->create(['role' => 'editor']);
        $viewer = User::factory()->create(['role' => 'viewer']);

        $this->assertTrue(Gate::forUser($admin)->allows('create', Agent::class));
        $this->assertTrue(Gate::forUser($editor)->allows('create', Agent::class));
        $this->assertFalse(Gate::forUser($viewer)->allows('create', Agent::class));
        $this->assertTrue(Gate::forUser($viewer)->allows('viewAny', Agent::class));
        $this->assertTrue(Gate::forUser($admin)->allows('create', AgentType::class));
        $this->assertFalse(Gate::forUser($editor)->allows('create', AgentType::class));
        $this->assertTrue(Gate::forUser($admin)->allows('create', User::class));
        $this->assertFalse(Gate::forUser($editor)->allows('create', User::class));
    }

    public function test_inactive_account_loses_access_even_with_existing_session(): void
    {
        $user = User::factory()->create(['role' => 'editor']);
        $this->actingAs($user)->get('/admin')->assertOk();

        User::whereKey($user->id)->update(['is_active' => false]);

        $this->get('/admin')->assertForbidden();
        $this->assertGuest();
    }

    public function test_inactive_account_cannot_access_panel_at_login(): void
    {
        $user = User::factory()->create(['is_active' => false]);

        $this->assertFalse($user->canAccessPanel(Filament::getPanel('admin')));
    }
}
