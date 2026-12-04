<?php

namespace Tests\Feature;

use App\Actions\AttachSourceReference;
use App\Filament\RelationManagers\SourceReferencesRelationManager;
use App\Filament\Resources\Agents\Pages\EditAgent;
use App\Filament\Resources\Agents\Pages\ListAgents;
use App\Filament\Resources\Agents\Pages\ViewAgent;
use App\Filament\Resources\Agents\RelationManagers\MembershipsRelationManager;
use App\Filament\Resources\Agents\RelationManagers\ParticipationsHistoryRelationManager;
use App\Filament\Resources\Occurrences\OccurrenceResource;
use App\Filament\Resources\Occurrences\Pages\CreateOccurrence;
use App\Filament\Resources\Sources\Pages\EditSource;
use App\Filament\Resources\Sources\RelationManagers\ReferencesRelationManager;
use App\Filament\Support\RecordPresentation;
use App\Models\Agent;
use App\Models\AgentAlias;
use App\Models\AgentType;
use App\Models\Occurrence;
use App\Models\Participation;
use App\Models\Project;
use App\Models\Source;
use App\Models\User;
use Database\Seeders\VocabularySeeder;
use Filament\Actions\CreateAction;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class FunctionalRefinementTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(VocabularySeeder::class);
        $this->actingAs(User::factory()->create(['role' => 'admin']));
        Filament::setCurrentPanel('admin');
        Filament::bootCurrentPanel();
    }

    private function agent(): Agent
    {
        return Agent::create(['display_name' => 'Homônimo fictício', 'agent_type_id' => AgentType::firstOrFail()->id]);
    }

    public function test_blocked_delete_displays_notification_and_preserves_record(): void
    {
        $agent = $this->agent();
        app(AttachSourceReference::class)->handle(Source::create(['title' => 'Fonte fictícia']), $agent);
        Livewire::test(EditAgent::class, ['record' => $agent->id])->callAction('hardDelete')->assertNotified('Exclusão bloqueada');
        $this->assertDatabaseHas('agents', ['id' => $agent->id]);
    }

    public function test_occurrence_times_compare_only_when_dates_are_comparable(): void
    {
        $project = Project::create(['name' => 'Projeto fictício']);
        $data = ['project_id' => $project->id, 'start_date' => '2026-10-16', 'end_date' => '2026-10-16', 'start_time' => '23:00', 'end_time' => '02:00'];
        Livewire::test(CreateOccurrence::class)->fillForm($data)->call('create')->assertHasFormErrors(['end_time']);
        Livewire::test(CreateOccurrence::class)->fillForm(array_replace($data, ['end_date' => '2026-10-17']))->call('create')->assertHasNoFormErrors();
        $this->assertSame('23:00:00', Occurrence::firstOrFail()->start_time);
        $this->assertSame('02:00:00', Occurrence::firstOrFail()->end_time);
        Livewire::test(CreateOccurrence::class)->fillForm(array_replace($data, ['start_date' => null, 'end_date' => null]))->call('create')->assertHasNoFormErrors();
    }

    public function test_alias_search_has_no_duplicate_results(): void
    {
        $agent = $this->agent();
        AgentAlias::create(['agent_id' => $agent->id, 'alias' => 'Nome alternativo fictício']);
        AgentAlias::create(['agent_id' => $agent->id, 'alias' => 'Outro nome alternativo']);
        Livewire::test(ListAgents::class)->searchTable('alternativo')->assertCanSeeTableRecords([$agent])->assertCountTableRecords(1);
    }

    public function test_viewer_history_links_open_readable_pages(): void
    {
        $agent = $this->agent();
        $project = Project::create(['name' => 'Projeto fictício']);
        $occurrence = Occurrence::create(['project_id' => $project->id]);
        $participation = Participation::create(['agent_id' => $agent->id, 'occurrence_id' => $occurrence->id]);
        $this->actingAs(User::factory()->create(['role' => 'viewer']));
        $url = OccurrenceResource::getUrl('view', ['record' => $occurrence]);
        Livewire::test(ParticipationsHistoryRelationManager::class, ['ownerRecord' => $agent, 'pageClass' => ViewAgent::class])
            ->assertActionHasUrl(TestAction::make('abrir')->table($participation), $url);
        $this->get($url)->assertOk();
        $this->get(RecordPresentation::url($participation))->assertOk();
    }

    public function test_identical_names_and_repeated_participations_have_distinct_labels(): void
    {
        $first = $this->agent();
        $second = $this->agent();
        $this->assertNotSame(RecordPresentation::label($first), RecordPresentation::label($second));
        $project = Project::create(['name' => 'Projeto fictício']);
        $occurrence = Occurrence::create(['project_id' => $project->id]);
        $one = Participation::create(['agent_id' => $first->id, 'occurrence_id' => $occurrence->id]);
        $two = Participation::create(['agent_id' => $first->id, 'occurrence_id' => $occurrence->id]);
        $this->assertNotSame(RecordPresentation::label($one), RecordPresentation::label($two));
    }

    public function test_source_reference_note_can_be_edited_without_recreating_link(): void
    {
        $agent = $this->agent();
        $source = Source::create(['title' => 'Fonte fictícia']);
        $reference = app(AttachSourceReference::class)->handle($source, $agent, 'Nota original')->refresh();
        $created = $reference->created_at->toDateTimeString();
        $author = $reference->created_by;
        Livewire::test(SourceReferencesRelationManager::class, ['ownerRecord' => $agent, 'pageClass' => EditAgent::class])
            ->callAction(TestAction::make('editNote')->table($reference), ['note' => 'Nota corrigida'])->assertHasNoActionErrors();
        $this->assertSame('Nota corrigida', $reference->refresh()->note);
        $this->assertSame($created, $reference->created_at->toDateTimeString());
        $this->assertSame($author, $reference->created_by);
        $this->assertSame(1, $source->references()->count());
    }

    public function test_changing_source_target_type_clears_selected_record(): void
    {
        $agent = $this->agent();
        $source = Source::create(['title' => 'Fonte fictícia']);
        Livewire::test(ReferencesRelationManager::class, ['ownerRecord' => $source, 'pageClass' => EditSource::class])
            ->mountAction(TestAction::make(CreateAction::class)->table())
            ->fillForm(['sourceable_type' => 'agent', 'sourceable_id' => $agent->id])
            ->set('mountedActions.0.data.sourceable_type', 'place')
            ->assertActionDataSet(['sourceable_id' => null])
            ->callMountedAction()->assertHasActionErrors(['sourceable_id']);
        $this->assertSame(0, $source->references()->count());
    }

    public function test_archived_agent_allows_reading_history_but_not_new_membership(): void
    {
        $agent = $this->agent();
        $agent->update(['is_active' => false]);
        Livewire::test(MembershipsRelationManager::class, ['ownerRecord' => $agent, 'pageClass' => EditAgent::class])
            ->assertActionDisabled(TestAction::make(CreateAction::class)->table());
    }

    public function test_validation_messages_are_readable_portuguese(): void
    {
        $this->assertSame('Preencha o campo nome.', __('validation.required', ['attribute' => 'nome']));
        $this->assertStringNotContainsString('validation.', __('validation.after_or_equal', ['attribute' => 'data final', 'date' => 'data inicial']));
    }
}
