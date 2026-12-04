<?php

namespace Tests\Feature;

use App\Filament\Resources\Occurrences\Pages\EditOccurrence;
use App\Filament\Resources\Occurrences\RelationManagers\ParticipationsRelationManager;
use App\Models\Agent;
use App\Models\AgentType;
use App\Models\Language;
use App\Models\Occurrence;
use App\Models\Participation;
use App\Models\Project;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\VocabularySeeder;
use Filament\Actions\CreateAction;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;
use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use RuntimeException;
use Tests\TestCase;
use Throwable;

class CompoundWritesTest extends TestCase
{
    use RefreshDatabase;

    public function test_failure_saving_roles_rolls_back_participation_and_languages(): void
    {
        $this->seed(VocabularySeeder::class);
        $this->actingAs(User::factory()->create(['role' => 'admin']));
        Filament::setCurrentPanel('admin');
        Filament::bootCurrentPanel();
        $agent = Agent::create(['display_name' => 'Agente fictício', 'agent_type_id' => AgentType::firstOrFail()->id]);
        $project = Project::create(['name' => 'Projeto fictício']);
        $occurrence = Occurrence::create(['project_id' => $project->id]);
        DB::listen(function (QueryExecuted $query): void {
            if (str_starts_with($query->sql, 'insert into `participation_roles`')) {
                throw new RuntimeException('Falha simulada na relação de funções.');
            }
        });
        try {
            Livewire::test(ParticipationsRelationManager::class, ['ownerRecord' => $occurrence, 'pageClass' => EditOccurrence::class])
                ->callAction(TestAction::make(CreateAction::class)->table(), [
                    'agent_id' => $agent->id, 'data_status' => 'draft',
                    'languages' => [Language::firstOrFail()->id], 'roles' => [Role::firstOrFail()->id],
                ]);
            $this->fail('A falha simulada deveria interromper a gravação.');
        } catch (Throwable $exception) {
            $this->assertStringContainsString('Falha simulada', $exception->getMessage());
        }
        $this->assertSame(0, Participation::count());
        $this->assertSame(0, DB::table('participation_languages')->count());
        $this->assertSame(0, DB::table('participation_roles')->count());
    }
}
