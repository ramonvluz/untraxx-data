<?php

namespace Tests\Feature;

use App\Filament\Resources\Users\Pages\CreateUser;
use App\Filament\Resources\Users\Pages\EditUser;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Tests\TestCase;

class SecurityRefinementTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->actingAs(User::factory()->create(['role' => 'admin']));
        Filament::setCurrentPanel('admin');
    }

    public function test_short_password_is_rejected_on_create_and_change_and_empty_edit_preserves_hash(): void
    {
        Livewire::test(CreateUser::class)->fillForm([
            'name' => 'Conta fictícia', 'email' => 'conta@example.test', 'role' => 'editor',
            'password' => 'curta', 'is_active' => true,
        ])->call('create')->assertHasFormErrors(['password' => 'min']);

        $user = User::factory()->create(['role' => 'editor']);
        $hash = $user->password;
        Livewire::test(EditUser::class, ['record' => $user->id])
            ->fillForm(['password' => 'curta'])->call('save')->assertHasFormErrors(['password' => 'min']);
        Livewire::test(EditUser::class, ['record' => $user->id])
            ->assertSchemaStateSet(['password' => null])->fillForm(['name' => 'Nome corrigido', 'password' => null])->call('save')->assertHasNoFormErrors();
        $this->assertSame($hash, $user->refresh()->password);
        Livewire::test(EditUser::class, ['record' => $user->id])
            ->fillForm(['password' => 'SenhaFicticia123!'])->call('save')->assertHasNoFormErrors();
        $this->assertTrue(Hash::check('SenhaFicticia123!', $user->refresh()->password));
    }

    public function test_reloaded_inactive_user_is_logged_out_before_access_is_denied(): void
    {
        $user = User::factory()->create(['role' => 'editor', 'is_active' => false]);
        $this->actingAs($user->fresh())->get('/admin')->assertForbidden();
        $this->assertGuest();
        $this->get('/admin')->assertRedirect('/admin/login');
    }

    public function test_last_active_admin_cannot_be_demoted_disabled_or_deleted(): void
    {
        $admin = auth()->user();
        foreach (['role' => 'viewer', 'is_active' => false] as $field => $value) {
            try {
                $admin->fresh()->update([$field => $value]);
                $this->fail('O último administrador deve ser preservado.');
            } catch (ValidationException $exception) {
                $this->assertArrayHasKey($field, $exception->errors());
            }
        }
        $this->expectException(ValidationException::class);
        $admin->fresh()->delete();
    }

    public function test_admin_can_be_demoted_when_another_active_admin_exists(): void
    {
        $other = User::factory()->create(['role' => 'admin']);
        $other->update(['role' => 'editor']);
        $this->assertSame('editor', $other->refresh()->role);
    }
}
