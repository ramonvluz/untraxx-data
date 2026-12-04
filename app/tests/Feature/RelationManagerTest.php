<?php

namespace Tests\Feature;

use App\Filament\RelationManagers\LinksRelationManager;
use App\Filament\RelationManagers\SourceReferencesRelationManager;
use App\Filament\Resources\Agents\Pages\EditAgent;
use App\Filament\Resources\Agents\RelationManagers\AliasesRelationManager;
use App\Filament\Resources\Agents\RelationManagers\MembershipsRelationManager;
use App\Filament\Resources\Occurrences\Pages\EditOccurrence;
use App\Filament\Resources\Projects\Pages\EditProject;
use App\Filament\Resources\Projects\RelationManagers\ContributionsRelationManager;
use App\Filament\Resources\Sources\Pages\EditSource;
use App\Filament\Resources\Sources\RelationManagers\ReferencesRelationManager;
use App\Models\Agent;
use App\Models\AgentType;
use App\Models\Membership;
use App\Models\MembershipRole;
use App\Models\Occurrence;
use App\Models\Project;
use App\Models\ProjectContribution;
use App\Models\Source;
use App\Models\SourceReference;
use App\Models\SourceType;
use App\Models\User;
use Database\Seeders\VocabularySeeder;
use Filament\Actions\CreateAction;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class RelationManagerTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(VocabularySeeder::class);
        $this->actingAs(User::factory()->create(['role' => 'admin']));
        Filament::setCurrentPanel('admin');
    }

    private function agent(): Agent
    {
        return Agent::create(['display_name' => 'Agente Fictício', 'agent_type_id' => AgentType::firstOrFail()->id]);
    }

    public function test_contextual_membership_and_contribution_creation(): void
    {
        $agent = $this->agent();
        $project = Project::create(['name' => 'Projeto Fictício']);
        $membershipRole = MembershipRole::firstOrFail();

        Livewire::test(MembershipsRelationManager::class, ['ownerRecord' => $agent, 'pageClass' => EditAgent::class])
            ->callAction(TestAction::make(CreateAction::class)->table(), [
                'membership_role_id' => $membershipRole->id,
                'data_status' => 'draft',
            ])->assertHasNoActionErrors();

        Livewire::test(ContributionsRelationManager::class, ['ownerRecord' => $project, 'pageClass' => EditProject::class])
            ->callAction(TestAction::make(CreateAction::class)->table(), [
                'agent_id' => $agent->id,
                'data_status' => 'draft',
            ])->assertHasNoActionErrors();

        $this->assertSame($agent->id, Membership::firstOrFail()->agent_id);
        $this->assertSame($project->id, ProjectContribution::firstOrFail()->project_id);
    }

    public function test_links_and_source_references_render_and_create_with_context(): void
    {
        $agent = $this->agent();
        $project = Project::create(['name' => 'Projeto Fictício']);
        $occurrence = Occurrence::create(['project_id' => $project->id]);
        $source = Source::create(['title' => 'Fonte Fictícia']);

        foreach ([[$agent, EditAgent::class], [$project, EditProject::class], [$occurrence, EditOccurrence::class]] as [$owner, $page]) {
            Livewire::test(LinksRelationManager::class, ['ownerRecord' => $owner, 'pageClass' => $page])->assertOk();
            Livewire::test(SourceReferencesRelationManager::class, ['ownerRecord' => $owner, 'pageClass' => $page])->assertOk();
        }

        Livewire::test(SourceReferencesRelationManager::class, ['ownerRecord' => $agent, 'pageClass' => EditAgent::class])
            ->callAction(TestAction::make(CreateAction::class)->table(), [
                'source_id' => $source->id,
                'note' => 'Nota fictícia',
            ])->assertHasNoActionErrors();

        $this->assertDatabaseHas('source_references', [
            'source_id' => $source->id,
            'sourceable_type' => 'agent',
            'sourceable_id' => $agent->id,
        ]);

        Livewire::test(ReferencesRelationManager::class, ['ownerRecord' => $source, 'pageClass' => EditSource::class])
            ->callAction(TestAction::make(CreateAction::class)->table(), [
                'sourceable_type' => 'occurrence',
                'sourceable_id' => $occurrence->id,
            ])->assertHasNoActionErrors();

        $this->assertSame(2, SourceReference::count());
    }

    public function test_quick_source_creation_links_the_same_source_to_an_agent(): void
    {
        $agent = $this->agent();

        Livewire::test(SourceReferencesRelationManager::class, [
            'ownerRecord' => $agent,
            'pageClass' => EditAgent::class,
        ])->callAction([
            TestAction::make(CreateAction::class)->table(),
            TestAction::make('createOption')->schemaComponent('source_id'),
        ], [
            'title' => 'Fonte Rápida Fictícia',
            'source_type_id' => SourceType::create(['name' => 'Cartaz'])->id,
            'reference' => 'Referência fictícia',
        ])->assertHasNoActionErrors()
            ->callMountedAction()->assertHasNoActionErrors();

        $source = Source::where('title', 'Fonte Rápida Fictícia')->firstOrFail();
        $this->assertDatabaseHas('source_references', [
            'source_id' => $source->id,
            'sourceable_type' => 'agent',
            'sourceable_id' => $agent->id,
        ]);
    }

    public function test_alias_duplicate_is_reported_before_database_constraint(): void
    {
        $agent = $this->agent();

        Livewire::test(AliasesRelationManager::class, ['ownerRecord' => $agent, 'pageClass' => EditAgent::class])
            ->callAction(TestAction::make(CreateAction::class)->table(), ['alias' => 'Nome Fictício'])
            ->assertHasNoActionErrors();

        Livewire::test(AliasesRelationManager::class, ['ownerRecord' => $agent, 'pageClass' => EditAgent::class])
            ->callAction(TestAction::make(CreateAction::class)->table(), ['alias' => 'Nome Fictício'])
            ->assertHasActionErrors(['alias']);
    }
}
