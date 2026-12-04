<?php

namespace Tests\Feature;

use App\Models\Fact;
use App\Models\Project;
use App\Services\Extractor;
use App\Services\FactGuard;
use App\Services\GeminiClient;
use App\Services\Researcher;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FakeGemini extends GeminiClient
{
    public $handler;

    public function generate(array $parts, ?string $system = null, bool $json = false, bool $search = false, float $temperature = 0.2): array
    {
        return ['text' => ($this->handler)($parts[0]['text'] ?? '', (string) $system, $search), 'sources' => []];
    }

    public function json(array $parts, ?string $system = null, float $temperature = 0.2): array
    {
        return self::decode($this->generate($parts, $system, true)['text']);
    }
}

class BuilderTest extends TestCase
{
    use RefreshDatabase;

    private function project(array $o = []): Project
    {
        return Project::create($o + ['ulid' => strtolower((string) \Illuminate\Support\Str::ulid()), 'name' => 'Sharma Salon', 'city' => 'Mumbai', 'status' => 'review']);
    }

    private function fake(callable $h): FakeGemini
    {
        $f = new FakeGemini;
        $f->handler = $h;
        $this->app->instance(GeminiClient::class, $f);

        return $f;
    }

    public function test_guard_flags_invented_numbers_and_links(): void
    {
        $g = new FactGuard;
        $corpus = "Business name: Sharma Salon\nservice: Haircut - Rs 500";
        $this->assertSame([], $g->violations(['body' => 'Haircut for Rs 500.'], $corpus));
        $this->assertNotEmpty($g->violations(['body' => 'Serving you for 25 years'], $corpus));
        $this->assertNotEmpty($g->violations(['body' => 'Visit https://fake.example'], $corpus));
    }

    public function test_extractor_drops_facts_not_backed_by_the_source(): void
    {
        $this->fake(fn () => json_encode(['facts' => [
            ['field' => 'phone', 'value' => '98200 11111', 'quote' => 'Call 98200 11111'],
            ['field' => 'phone', 'value' => '+91 98200 11111', 'quote' => 'Call 98200 11111'],       // adds a country code not in source
            ['field' => 'phone', 'value' => '+91 99999 00000', 'quote' => 'Call 99999 00000'],      // quote not in source
            ['field' => 'email', 'value' => 'a@b.com', 'quote' => 'Call 98200 11111'],               // value not in quote
            ['field' => 'service', 'value' => 'Haircut - Rs 500', 'quote' => 'Haircut Rs 500'],
        ]]));
        $p = $this->project();
        $s = $p->sources()->create(['type' => 'web', 'label' => 'Site', 'status' => 'ok', 'text' => 'Welcome. Call 98200 11111. Haircut Rs 500']);

        $n = app(Extractor::class)->extract($p, $s);

        $this->assertSame(2, $n);
        $this->assertSame(['phone', 'service'], $p->facts()->orderBy('field')->pluck('field')->all());
    }

    public function test_same_name_businesses_trigger_a_question_not_a_guess(): void
    {
        $this->fake(fn ($prompt, $sys, $search) => json_encode([
            ['name' => 'Sharma Salon', 'address' => 'Andheri', 'category' => 'Salon', 'website' => ''],
            ['name' => 'Sharma Salon', 'address' => 'Bandra', 'category' => 'Salon', 'website' => ''],
        ]));
        $p = $this->project(['status' => 'new']);

        app(Researcher::class)->run($p);

        $p->refresh();
        $this->assertSame('disambiguate', $p->status);
        $this->assertCount(2, $p->candidates);
        $this->assertNull($p->selected_candidate);
    }

    public function test_conflicting_phone_numbers_must_be_resolved_by_user(): void
    {
        $p = $this->project();
        $a = $p->facts()->create(['field' => 'phone', 'value' => '98200 11111', 'source_label' => 'Website']);
        $p->facts()->create(['field' => 'phone', 'value' => '98200 22222', 'source_label' => 'Instagram']);

        $this->post(route('project.facts', $p), [])->assertSessionHas('error');
        $this->assertSame(0, $p->facts()->where('status', 'confirmed')->count());

        $this->post(route('project.facts', $p), ['single' => ['phone' => $a->id]])->assertRedirect(route('editor.edit', $p));
        $this->assertSame(['98200 11111'], $p->facts()->where('status', 'confirmed')->pluck('value')->all());
    }

    public function test_generate_edit_regenerate_publish(): void
    {
        $p = $this->project();
        foreach ([['phone', '98200 11111'], ['service', 'Haircut - Rs 500']] as [$f, $v]) {
            $p->facts()->create(['field' => $f, 'value' => $v, 'status' => 'confirmed']);
        }
        $p->facts()->create(['field' => 'phone', 'value' => '00000 00000', 'status' => 'rejected']);

        $this->fake(fn () => json_encode([
            'hero' => ['headline' => 'Sharma Salon', 'subheadline' => 'Hair care in Mumbai', 'cta_label' => 'Call us'],
            'about' => ['title' => 'About', 'body' => 'Serving for 25 years.'], // invented!
            'services' => ['title' => 'Services', 'items' => [['name' => 'Haircut', 'price' => 'Rs 500', 'description' => '']]],
            'contact' => ['title' => 'Contact', 'intro' => 'Call us.'],
        ]));

        $this->post(route('editor.generate', $p))->assertSessionHas('ok');
        $this->assertSame(4, $p->sections()->count());
        $this->assertNotNull($p->sections()->where('key', 'about')->first()->warnings); // flagged, not hidden

        $this->post(route('editor.update', [$p, 'about']), ['title' => 'About', 'body' => 'Friendly salon.'])->assertSessionHas('ok');
        $this->assertNull($p->sections()->where('key', 'about')->first()->fresh()->warnings);

        $this->post(route('editor.publish', $p), ['slug' => 'sharma-salon', 'theme' => 'forest'])->assertSessionHas('ok');
        $html = $this->get('/s/sharma-salon')->assertOk()->getContent();
        $this->assertStringContainsString('98200 11111', $html);
        $this->assertStringNotContainsString('00000 00000', $html);
        $this->assertStringContainsString('Rs 500', $html);

        $this->post(route('editor.unpublish', $p));
        $this->get('/s/sharma-salon')->assertNotFound();
    }

    public function test_unknown_edit_link_is_404(): void
    {
        $this->get('/p/doesnotexist')->assertNotFound();
    }
}
