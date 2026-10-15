<?php

namespace Tests\Feature;

use App\Models\Agent;
use App\Models\AgentType;
use App\Models\Occurrence;
use App\Models\Place;
use App\Models\Project;
use App\Models\Source;
use App\Models\User;
use Database\Seeders\VocabularySeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PanelSmokeTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_open_five_modules_and_contextual_history(): void
    {
        $this->seed(VocabularySeeder::class);
        $admin = User::factory()->create(['role' => 'admin']);
        $this->actingAs($admin);

        $agent = Agent::create(['display_name' => 'Agente Fictício', 'agent_type_id' => AgentType::firstOrFail()->id]);
        $project = Project::create(['name' => 'Projeto Fictício']);
        $occurrence = Occurrence::create(['project_id' => $project->id]);
        $place = Place::create(['name' => 'Lugar Fictício']);
        $source = Source::create(['title' => 'Fonte Fictícia']);

        foreach (['agents', 'projects', 'occurrences', 'places', 'sources', 'users',
            'agent-types', 'categories', 'languages', 'link-types', 'membership-roles',
            'occurrence-formats', 'place-types', 'roles'] as $slug) {
            $this->get('/admin/'.$slug)->assertOk();
            $this->get('/admin/'.$slug.'/create')->assertOk();
        }

        foreach (['agents' => $agent, 'projects' => $project, 'occurrences' => $occurrence,
            'places' => $place, 'sources' => $source] as $slug => $record) {
            $this->get('/admin/'.$slug.'/'.$record->id)->assertOk()->assertSee('Editar');
            $this->get('/admin/'.$slug.'/'.$record->id.'/edit')->assertOk();
        }
    }

    public function test_viewer_can_read_but_cannot_open_create_form(): void
    {
        $this->seed(VocabularySeeder::class);
        $viewer = User::factory()->create(['role' => 'viewer']);
        $agent = Agent::create(['display_name' => 'Agente Fictício', 'agent_type_id' => AgentType::firstOrFail()->id]);
        $this->actingAs($viewer)->get('/admin/agents')->assertOk();
        $this->get('/admin/agents/'.$agent->id)->assertOk()->assertDontSee('>Editar<', false);
        $this->get('/admin/agents/create')->assertForbidden();
        $this->get('/admin/agents/'.$agent->id.'/edit')->assertForbidden();
        $this->get('/admin/users')->assertForbidden();
    }
}
