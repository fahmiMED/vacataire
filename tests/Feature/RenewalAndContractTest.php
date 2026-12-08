<?php

namespace Tests\Feature;

use App\Models\Assignment;
use App\Models\Contract;
use App\Models\Incident;
use App\Services\RenewalService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RenewalAndContractTest extends TestCase
{
    use Fixtures, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->buildFixtures();
    }

    private function seedS1(): array
    {
        $good = $this->teacher();
        $bad = $this->teacher();
        $a1 = Assignment::create($this->assignPayload($good, $this->groups[1], $this->cpt101) + ['hours' => 45, 'hourly_rate' => 5000]);
        $a2 = Assignment::create($this->assignPayload($bad, $this->groups[2], $this->cpt101) + ['hours' => 45, 'hourly_rate' => 5000]);
        $a3 = Assignment::create($this->assignPayload($good, $this->groups[1], $this->eco101) + ['hours' => 30, 'hourly_rate' => 5000]);
        Incident::create(['teacher_id' => $bad->id, 'semester_id' => $this->s1->id, 'occurred_on' => '2026-12-01', 'type' => 'grading', 'severity' => 'major', 'blocks_renewal' => true, 'description' => 'Erreur']);

        return [$good, $bad, $a1, $a2, $a3];
    }

    public function test_preview_s1_to_s2_uses_follow_up_course_and_flags_blocking_incidents(): void
    {
        [$good, $bad, $a1, $a2, $a3] = $this->seedS1();
        $rows = app(RenewalService::class)->preview($this->s1, $this->s2)->keyBy(fn ($r) => $r->assignment->id);

        $this->assertTrue($rows[$a1->id]->selected);
        $this->assertSame($this->groups[1]->id, $rows[$a1->id]->target_group->id);
        $this->assertSame($this->cpt102->id, $rows[$a1->id]->target_course->id);

        $this->assertFalse($rows[$a2->id]->selected);
        $this->assertContains('blocking_incident', $rows[$a2->id]->issues);

        // ECO101 n'a pas de matière suite : à choisir manuellement
        $this->assertContains('no_target_course', $rows[$a3->id]->issues);
    }

    public function test_apply_creates_proposed_assignments_linked_to_origin(): void
    {
        [$good, , $a1] = $this->seedS1();
        $this->actingAs($this->admin)->post('/renewal', [
            'source_id' => $this->s1->id, 'target_id' => $this->s2->id,
            'lines' => [$a1->id => ['selected' => 1, 'course_id' => $this->cpt102->id]],
        ])->assertRedirect();

        $new = Assignment::where('semester_id', $this->s2->id)->firstOrFail();
        $this->assertSame('proposed', $new->status);
        $this->assertSame($a1->id, $new->renewed_from_id);
        $this->assertSame($good->id, $new->teacher_id);
        $this->assertSame($this->cpt102->id, $new->course_id);

        // relancer ne crée pas de doublon
        $rows = app(RenewalService::class)->preview($this->s1, $this->s2)->keyBy(fn ($r) => $r->assignment->id);
        $this->assertContains('already_renewed', $rows[$a1->id]->issues);
    }

    public function test_next_year_maps_to_homologous_groups_and_same_course(): void
    {
        [, , $a1] = $this->seedS1();
        $rows = app(RenewalService::class)->preview($this->s1, $this->nextS1)->keyBy(fn ($r) => $r->assignment->id);
        $this->assertSame($this->nextGroups[1]->id, $rows[$a1->id]->target_group->id);
        $this->assertSame($this->cpt101->id, $rows[$a1->id]->target_course->id);
        $this->assertTrue($rows[$a1->id]->selected);
    }

    public function test_contract_is_generated_from_confirmed_assignments_and_frozen(): void
    {
        [$good] = $this->seedS1();
        Assignment::create($this->assignPayload($good, $this->groups[3], $this->cpt101, null, ['status' => 'proposed']) + ['hours' => 45, 'hourly_rate' => 5000]);

        $this->actingAs($this->admin)->post('/contracts', ['teacher_id' => $good->id, 'semester_id' => $this->s1->id, 'language' => 'fr'])->assertRedirect();
        $c = Contract::firstOrFail();
        $this->assertSame('AABFS-DJ/2026-2027/S1/0001', $c->number);
        $this->assertSame(75, $c->total_hours);               // 45 + 30 (la ligne "proposée" est exclue)
        $this->assertEquals(75 * 5000, $c->total_amount);
        $this->assertCount(2, $c->snapshot['lines']);

        // Modifier le vacataire ne change pas l'ancien contrat
        $originalName = mb_strtoupper($good->last_name);
        $good->update(['last_name' => 'Changé']);
        $this->get('/contracts/'.$c->id.'/print')->assertOk()->assertDontSee('CHANGÉ')->assertSee($originalName);
    }

    public function test_regenerating_replaces_the_previous_draft(): void
    {
        [$good] = $this->seedS1();
        $this->actingAs($this->admin)->post('/contracts', ['teacher_id' => $good->id, 'semester_id' => $this->s1->id, 'language' => 'fr']);
        $this->post('/contracts', ['teacher_id' => $good->id, 'semester_id' => $this->s1->id, 'language' => 'ar']);
        $this->assertSame(['cancelled', 'draft'], Contract::orderBy('id')->pluck('status')->all());
        $this->assertSame('AABFS-DJ/2026-2027/S1/0002', Contract::latest('id')->value('number'));
    }

    public function test_generate_missing_contracts_in_one_click(): void
    {
        $this->seedS1();
        $this->actingAs($this->admin)->post('/contracts/generate-missing', ['semester_id' => $this->s1->id, 'language' => 'fr'])->assertRedirect();
        $this->assertSame(2, Contract::count());
        $this->post('/contracts/generate-missing', ['semester_id' => $this->s1->id, 'language' => 'fr']);
        $this->assertSame(2, Contract::count());
    }

    public function test_no_contract_without_confirmed_assignment(): void
    {
        $t = $this->teacher();
        $this->actingAs($this->admin)->post('/contracts', ['teacher_id' => $t->id, 'semester_id' => $this->s1->id, 'language' => 'fr'])
            ->assertSessionHas('error');
        $this->assertSame(0, Contract::count());
    }

    public function test_arabic_contract_is_right_to_left(): void
    {
        [$good] = $this->seedS1();
        $this->actingAs($this->admin)->post('/contracts', ['teacher_id' => $good->id, 'semester_id' => $this->s1->id, 'language' => 'ar']);
        $this->get('/contracts/'.Contract::first()->id.'/print')->assertOk()->assertSee('dir="rtl"', false)->assertSee('المحاسبة 1');
    }
}
