<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('agents', function (Blueprint $t): void {
            $this->id($t);
            $t->string('display_name')->index();
            $t->string('agent_type_id', 30);
            $t->text('bio')->nullable();
            $this->status($t);
            $t->boolean('is_active')->default(true);
            $t->text('notes')->nullable();
            $this->audit($t);
            $this->fk($t, 'agent_type_id', 'agent_types');
        });

        Schema::create('projects', function (Blueprint $t): void {
            $this->id($t);
            $t->string('name')->index();
            $t->text('description')->nullable();
            $this->status($t);
            $t->boolean('is_active')->default(true);
            $t->text('notes')->nullable();
            $this->audit($t);
        });

        Schema::create('places', function (Blueprint $t): void {
            $this->id($t);
            $t->string('name')->index();
            $t->string('place_type_id', 30)->nullable();
            $t->text('address')->nullable();
            $t->string('city', 160)->nullable()->index();
            $t->string('state', 120)->nullable();
            $t->string('country', 120)->nullable();
            $this->status($t);
            $t->boolean('is_active')->default(true);
            $t->text('notes')->nullable();
            $this->audit($t);
            $this->fk($t, 'place_type_id', 'place_types');
        });

        Schema::create('sources', function (Blueprint $t): void {
            $this->id($t);
            $t->string('title')->index();
            $t->string('source_type', 160)->nullable();
            $t->date('source_date')->nullable();
            $t->text('reference')->nullable();
            $t->text('notes')->nullable();
            $this->audit($t);
        });

        Schema::create('agent_aliases', function (Blueprint $t): void {
            $this->id($t);
            $t->string('agent_id', 30);
            $t->string('alias');
            $t->text('notes')->nullable();
            $this->timestamps($t);
            $t->unique(['agent_id', 'alias']);
            $t->index('alias');
            $this->fk($t, 'agent_id', 'agents');
        });

        Schema::create('agent_languages', function (Blueprint $t): void {
            $t->string('agent_id', 30);
            $t->string('language_id', 30)->index();
            $t->primary(['agent_id', 'language_id']);
            $this->fk($t, 'agent_id', 'agents');
            $this->fk($t, 'language_id', 'languages');
        });

        Schema::create('memberships', function (Blueprint $t): void {
            $this->id($t);
            $t->string('agent_id', 30)->index();
            $t->string('membership_role_id', 30)->index();
            $t->date('start_date')->nullable();
            $t->date('end_date')->nullable();
            $this->status($t);
            $t->text('notes')->nullable();
            $this->audit($t);
            $this->fk($t, 'agent_id', 'agents');
            $this->fk($t, 'membership_role_id', 'membership_roles');
        });

        $this->links('agent_links', 'agent_id', 'agents');

        Schema::create('project_category_map', function (Blueprint $t): void {
            $t->string('project_id', 30);
            $t->string('category_id', 30)->index();
            $t->primary(['project_id', 'category_id']);
            $this->fk($t, 'project_id', 'projects');
            $this->fk($t, 'category_id', 'categories');
        });

        Schema::create('project_contributions', function (Blueprint $t): void {
            $this->id($t);
            $t->string('project_id', 30)->index();
            $t->string('agent_id', 30)->index();
            $t->string('role_id', 30)->nullable()->index();
            $t->date('start_date')->nullable();
            $t->date('end_date')->nullable();
            $this->status($t);
            $t->text('notes')->nullable();
            $this->audit($t);
            $this->fk($t, 'project_id', 'projects');
            $this->fk($t, 'agent_id', 'agents');
            $this->fk($t, 'role_id', 'roles');
        });

        $this->links('project_links', 'project_id', 'projects');

        Schema::create('occurrences', function (Blueprint $t): void {
            $this->id($t);
            $t->string('project_id', 30)->index();
            $t->string('name')->nullable()->index();
            $t->string('occurrence_format_id', 30)->nullable()->index();
            $t->date('start_date')->nullable();
            $t->date('end_date')->nullable();
            $t->time('start_time')->nullable();
            $t->time('end_time')->nullable();
            $t->text('description')->nullable();
            $this->status($t);
            $t->text('notes')->nullable();
            $this->audit($t);
            $this->fk($t, 'project_id', 'projects');
            $this->fk($t, 'occurrence_format_id', 'occurrence_formats');
        });

        Schema::create('occurrence_places', function (Blueprint $t): void {
            $t->string('occurrence_id', 30);
            $t->string('place_id', 30)->index();
            $t->text('notes')->nullable();
            $t->primary(['occurrence_id', 'place_id']);
            $this->fk($t, 'occurrence_id', 'occurrences');
            $this->fk($t, 'place_id', 'places');
        });

        $this->links('occurrence_links', 'occurrence_id', 'occurrences');

        Schema::create('participations', function (Blueprint $t): void {
            $this->id($t);
            $t->string('occurrence_id', 30)->index();
            $t->string('agent_id', 30)->index();
            $t->date('participation_date')->nullable();
            $t->time('start_time')->nullable();
            $t->time('end_time')->nullable();
            $t->string('credit_name')->nullable();
            $t->string('program_label')->nullable();
            $this->status($t);
            $t->text('notes')->nullable();
            $this->audit($t);
            $this->fk($t, 'occurrence_id', 'occurrences');
            $this->fk($t, 'agent_id', 'agents');
        });

        Schema::create('participation_languages', function (Blueprint $t): void {
            $t->string('participation_id', 30);
            $t->string('language_id', 30)->index();
            $t->primary(['participation_id', 'language_id']);
            $this->fk($t, 'participation_id', 'participations');
            $this->fk($t, 'language_id', 'languages');
        });

        Schema::create('participation_roles', function (Blueprint $t): void {
            $t->string('participation_id', 30);
            $t->string('role_id', 30)->index();
            $t->primary(['participation_id', 'role_id']);
            $this->fk($t, 'participation_id', 'participations');
            $this->fk($t, 'role_id', 'roles');
        });

        Schema::create('source_references', function (Blueprint $t): void {
            $t->id();
            $t->string('source_id', 30)->index();
            $t->string('sourceable_type', 50);
            $t->string('sourceable_id', 30);
            $t->text('note')->nullable();
            $t->timestamp('created_at')->useCurrent();
            $t->unsignedBigInteger('created_by')->nullable()->index();
            $t->index(['sourceable_type', 'sourceable_id']);
            $this->fk($t, 'source_id', 'sources');
            $this->fk($t, 'created_by', 'users');
        });
    }

    public function down(): void
    {
        foreach ([
            'source_references', 'participation_roles', 'participation_languages',
            'participations', 'occurrence_links', 'occurrence_places', 'occurrences',
            'project_links', 'project_contributions', 'project_category_map',
            'agent_links', 'memberships', 'agent_languages', 'agent_aliases',
            'sources', 'places', 'projects', 'agents',
        ] as $table) {
            Schema::dropIfExists($table);
        }
    }

    private function id(Blueprint $t): void
    {
        $t->string('id', 30)->primary();
    }

    private function status(Blueprint $t): void
    {
        $t->string('data_status', 16)->default('draft');
    }

    private function timestamps(Blueprint $t): void
    {
        $t->timestamp('created_at')->useCurrent();
        $t->timestamp('updated_at')->useCurrent()->useCurrentOnUpdate();
    }

    private function audit(Blueprint $t): void
    {
        $this->timestamps($t);
        $t->unsignedBigInteger('created_by')->nullable()->index();
        $t->unsignedBigInteger('updated_by')->nullable()->index();
        $this->fk($t, 'created_by', 'users');
        $this->fk($t, 'updated_by', 'users');
    }

    private function fk(Blueprint $t, string $column, string $parent): void
    {
        $t->foreign($column)->references('id')->on($parent)
            ->restrictOnDelete()->restrictOnUpdate();
    }

    private function links(string $table, string $ownerColumn, string $ownerTable): void
    {
        Schema::create($table, function (Blueprint $t) use ($ownerColumn, $ownerTable): void {
            $t->id();
            $t->string($ownerColumn, 30)->index();
            $t->string('link_type_id', 30)->index();
            $t->text('url');
            $t->string('label')->nullable();
            $this->timestamps($t);
            $this->fk($t, $ownerColumn, $ownerTable);
            $this->fk($t, 'link_type_id', 'link_types');
        });
    }
};
