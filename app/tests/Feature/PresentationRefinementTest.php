<?php

namespace Tests\Feature;

use App\Filament\Resources\Agents\Pages\CreateAgent;
use App\Filament\Resources\Agents\Pages\EditAgent;
use App\Filament\Resources\Occurrences\Pages\ListOccurrences;
use App\Filament\Resources\Places\Pages\ListPlaces;
use App\Filament\Resources\Projects\Pages\ListProjects;
use App\Filament\Resources\Sources\Pages\ListSources;
use App\Filament\Widgets\HomeOverview;
use App\Models\Agent;
use App\Models\AgentType;
use App\Models\Category;
use App\Models\Occurrence;
use App\Models\OccurrenceFormat;
use App\Models\Place;
use App\Models\Project;
use App\Models\Source;
use App\Models\SourceType;
use App\Models\User;
use Database\Seeders\VocabularySeeder;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use ReflectionMethod;
use Tests\TestCase;

class PresentationRefinementTest extends TestCase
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

    public function test_category_format_and_city_filters_use_existing_data(): void
    {
        $category = Category::firstOrFail();
        $included = Project::create(['name' => 'Projeto incluído']);
        $excluded = Project::create(['name' => 'Projeto excluído']);
        $included->categories()->attach($category);
        Livewire::test(ListProjects::class)->filterTable('categories', [$category->id])->assertCanSeeTableRecords([$included])->assertCanNotSeeTableRecords([$excluded]);
        $format = OccurrenceFormat::firstOrFail();
        $one = Occurrence::create(['project_id' => $included->id, 'occurrence_format_id' => $format->id]);
        $two = Occurrence::create(['project_id' => $included->id]);
        Livewire::test(ListOccurrences::class)->filterTable('occurrence_format_id', $format->id)->assertCanSeeTableRecords([$one])->assertCanNotSeeTableRecords([$two]);
        $here = Place::create(['name' => 'Lugar aqui', 'city' => 'Cidade fictícia A']);
        $there = Place::create(['name' => 'Lugar lá', 'city' => 'Cidade fictícia B']);
        Livewire::test(ListPlaces::class)->filterTable('city', 'Cidade fictícia A')->assertCanSeeTableRecords([$here])->assertCanNotSeeTableRecords([$there]);
    }

    public function test_source_filters_preserve_unknown_dates(): void
    {
        $cartaz = SourceType::create(['name' => 'Cartaz']);
        $entrevista = SourceType::create(['name' => 'Entrevista']);
        $included = Source::create(['title' => 'Cartaz fictício', 'source_type_id' => $cartaz->id, 'source_date' => '2020-05-01']);
        $other = Source::create(['title' => 'Entrevista fictícia', 'source_type_id' => $entrevista->id, 'source_date' => '2010-05-01']);
        $unknown = Source::create(['title' => 'Sem data', 'source_type_id' => $cartaz->id]);
        Livewire::test(ListSources::class)->filterTable('source_type_id', $cartaz->id)->assertCanSeeTableRecords([$included, $unknown])->assertCanNotSeeTableRecords([$other]);
        Livewire::test(ListSources::class)->filterTable('source_date', ['from' => '2020-01-01', 'until' => '2020-12-31'])
            ->assertCanSeeTableRecords([$included])->assertCanNotSeeTableRecords([$other, $unknown]);
        $this->assertNull($unknown->refresh()->source_date);
    }

    public function test_titles_and_fields_use_the_approved_portuguese(): void
    {
        $agent = Agent::create(['display_name' => 'Agente fictício', 'agent_type_id' => AgentType::firstOrFail()->id]);
        Livewire::test(CreateAgent::class)->assertSee('Novo agente')->assertSee('Status dos dados');
        $component = Livewire::test(EditAgent::class, ['record' => $agent->id]);
        $this->assertSame('Agente fictício', $component->instance()->getTitle());
        $component->assertSee('Outros nomes')->assertSee('Status dos dados')->assertDontSee('Criar agent alias');
    }

    public function test_viewer_home_has_review_links_but_no_creation_shortcuts(): void
    {
        $agent = Agent::create(['display_name' => 'Revisão fictícia', 'agent_type_id' => AgentType::firstOrFail()->id]);
        $this->actingAs(User::factory()->create(['role' => 'viewer']));
        Livewire::test(HomeOverview::class)->assertSee('Revisão fictícia')->assertSee('Em preenchimento')->assertDontSee('Novo agente');
        $data = (new ReflectionMethod(HomeOverview::class, 'getViewData'))->invoke(new HomeOverview);
        $this->assertCount(1, $data['pending']);
        $this->get($data['pending']->first()['url'])->assertOk();
    }

    public function test_recent_list_includes_five_latest_records_even_from_the_same_module(): void
    {
        for ($i = 1; $i <= 6; $i++) {
            Agent::create(['display_name' => 'Agente '.$i, 'agent_type_id' => AgentType::firstOrFail()->id,
                'data_status' => 'verified', 'updated_at' => now()->subMinutes(7 - $i)]);
        }
        $data = (new ReflectionMethod(HomeOverview::class, 'getViewData'))->invoke(new HomeOverview);
        $this->assertCount(5, $data['recent']);
        $this->assertStringContainsString('Agente 6', $data['recent']->first()['label']);
        $this->assertFalse($data['recent']->contains(fn ($item) => str_contains($item['label'], 'Agente 1')));
    }
}
