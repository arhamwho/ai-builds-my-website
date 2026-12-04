<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('projects', function (Blueprint $t) {
            $t->id();
            $t->string('ulid', 26)->unique();          // unguessable edit-link token
            $t->string('name');
            $t->string('city');
            $t->string('google_url', 500)->nullable();
            $t->json('social_links')->nullable();
            $t->json('candidates')->nullable();         // same-name businesses found by search
            $t->json('selected_candidate')->nullable(); // chosen by the user ({"none":true} = skip)
            // new -> disambiguate -> review -> (sections exist) -> published
            $t->string('status')->default('new');
            $t->string('slug')->nullable()->unique();
            $t->string('theme')->default('terracotta');
            $t->timestamp('published_at')->nullable();
            $t->timestamps();
        });

        Schema::create('sources', function (Blueprint $t) {
            $t->id();
            $t->foreignId('project_id')->constrained()->cascadeOnDelete();
            $t->string('type');                         // web, social, google, pdf, doc, image, user, search
            $t->string('label');
            $t->string('url', 500)->nullable();
            $t->string('path', 500)->nullable();
            $t->string('status')->default('pending');   // pending, ok, blocked, failed
            $t->string('note', 1000)->nullable();       // why it was blocked / what's limited
            $t->longText('text')->nullable();
            $t->timestamp('extracted_at')->nullable();
            $t->timestamps();
        });

        Schema::create('facts', function (Blueprint $t) {
            $t->id();
            $t->foreignId('project_id')->constrained()->cascadeOnDelete();
            $t->foreignId('source_id')->nullable()->constrained()->nullOnDelete();
            $t->string('field');                        // phone,email,address,hours,service,description,social,other
            $t->text('value');
            $t->string('source_label')->nullable();
            $t->text('quote')->nullable();              // verbatim evidence from the source
            $t->string('origin')->default('extracted'); // extracted | user
            $t->string('status')->default('pending');   // pending, confirmed, rejected
            $t->timestamps();
            $t->index(['project_id', 'field']);
        });

        Schema::create('sections', function (Blueprint $t) {
            $t->id();
            $t->foreignId('project_id')->constrained()->cascadeOnDelete();
            $t->string('key');                          // hero, about, services, contact
            $t->unsignedSmallInteger('position')->default(0);
            $t->json('content');
            $t->json('warnings')->nullable();           // unverified claims flagged by FactGuard
            $t->timestamps();
            $t->unique(['project_id', 'key']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sections');
        Schema::dropIfExists('facts');
        Schema::dropIfExists('sources');
        Schema::dropIfExists('projects');
    }
};
