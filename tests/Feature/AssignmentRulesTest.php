<?php

namespace Tests\Feature;

use App\Models\Assignment;
use App\Models\LimitException;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AssignmentRulesTest extends TestCase
{
    use Fixtures, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->buildFixtures();
    }

    public function test_a_teacher_can_take_three_groups_but_not_a_fourth(): void
    {
        $t = $this->teacher();
        foreach ([1, 2, 3] as $i) {
            $this->actingAs($this->admin)->post('/assignments', $this->assignPayload($t, $this->groups[$i], $this->cpt101))->assertSessionHasNoErrors();
        }
        $this->post('/assignments', $this->assignPayload($t, $this->groups[4], $this->cpt101))->assertSessionHasErrors('grant_exception');
        $this->assertSame(3, Assignment::count());
    }

    public function test_a_second_course_in_an_existing_group_does_not_count_as_a_new_group(): void
    {
        $t = $this->teacher();
        foreach ([1, 2, 3] as $i) {
            Assignment::create($this->assignPayload($t, $this->groups[$i], $this->cpt101) + ['hours' => 45, 'hourly_rate' => 5000]);
        }
        $this->actingAs($this->admin)->post('/assignments', $this->assignPayload($t, $this->groups[1], $this->eco101))->assertSessionHasNoErrors();
        $this->assertSame(4, Assignment::count());
    }

    public function test_an_exception_raises_the_limit_for_the_year(): void
    {
        $t = $this->teacher();
        foreach ([1, 2, 3] as $i) {
            Assignment::create($this->assignPayload($t, $this->groups[$i], $this->cpt101) + ['hours' => 45, 'hourly_rate' => 5000]);
        }
        $this->actingAs($this->admin)->post('/assignments', $this->assignPayload($t, $this->groups[4], $this->cpt101, null, [
            'grant_exception' => 1, 'exception_reason' => 'Pas d\'autre enseignant qualifié',
        ]))->assertSessionHasNoErrors();

        $ex = LimitException::firstOrFail();
        $this->assertSame(4, $ex->max_groups);
        $this->assertSame($this->admin->id, $ex->approved_by);
        $this->assertSame(4, $t->fresh()->maxGroupsFor($this->year));
        // la dérogation est annuelle : l'année suivante revient à 3
        $this->assertSame(3, $t->fresh()->maxGroupsFor($this->nextYear));
    }

    public function test_an_exception_requires_a_reason(): void
    {
        $t = $this->teacher();
        foreach ([1, 2, 3] as $i) {
            Assignment::create($this->assignPayload($t, $this->groups[$i], $this->cpt101) + ['hours' => 45, 'hourly_rate' => 5000]);
        }
        $this->actingAs($this->admin)->post('/assignments', $this->assignPayload($t, $this->groups[4], $this->cpt101, null, ['grant_exception' => 1]))
            ->assertSessionHasErrors('exception_reason');
    }

    public function test_cancelled_assignments_free_up_capacity(): void
    {
        $t = $this->teacher();
        foreach ([1, 2, 3] as $i) {
            Assignment::create($this->assignPayload($t, $this->groups[$i], $this->cpt101) + ['hours' => 45, 'hourly_rate' => 5000]);
        }
        Assignment::first()->update(['status' => 'cancelled']);
        $this->actingAs($this->admin)->post('/assignments', $this->assignPayload($t, $this->groups[4], $this->cpt101))->assertSessionHasNoErrors();
    }

    public function test_two_teachers_cannot_share_the_same_course_of_a_group(): void
    {
        $a = $this->teacher();
        $b = $this->teacher();
        $this->actingAs($this->admin)->post('/assignments', $this->assignPayload($a, $this->groups[1], $this->cpt101))->assertSessionHasNoErrors();
        $this->post('/assignments', $this->assignPayload($b, $this->groups[1], $this->cpt101))->assertSessionHasErrors('course_id');
    }

    public function test_course_must_match_group_level_and_semester(): void
    {
        $t = $this->teacher();
        // CPT102 est une matière du semestre 2
        $this->actingAs($this->admin)->post('/assignments', $this->assignPayload($t, $this->groups[1], $this->cpt102))->assertSessionHasErrors('course_id');
        // groupe d'une autre année
        $this->post('/assignments', $this->assignPayload($t, $this->nextGroups[1], $this->cpt101))->assertSessionHasErrors('student_group_id');
    }

    public function test_defaults_hours_and_rate_from_course_and_teacher(): void
    {
        $t = $this->teacher(['hourly_rate' => 6500]);
        $this->actingAs($this->admin)->post('/assignments', $this->assignPayload($t, $this->groups[1], $this->cpt101))->assertSessionHasNoErrors();
        $a = Assignment::firstOrFail();
        $this->assertSame(45, $a->hours);
        $this->assertEquals(6500, $a->hourly_rate);
        $this->assertEquals(45 * 6500, $a->amount);
    }

    public function test_blacklisted_teacher_cannot_receive_new_assignments(): void
    {
        $t = $this->teacher(['status' => 'blacklisted']);
        $this->actingAs($this->admin)->post('/assignments', $this->assignPayload($t, $this->groups[1], $this->cpt101))->assertSessionHasErrors('teacher_id');
    }

    public function test_a_teacher_can_work_in_several_departments(): void
    {
        $other = \App\Models\Department::create(['code' => 'BA', 'name_fr' => 'Banque']);
        $t = $this->teacher();
        $this->actingAs($this->admin)->put('/teachers/'.$t->id, $t->only(['matricule', 'first_name', 'last_name', 'status']) + [
            'departments' => [$this->program->department_id, $other->id],
        ])->assertSessionHasNoErrors();
        $this->assertCount(2, $t->fresh()->departments);
    }

    public function test_viewer_accounts_are_read_only(): void
    {
        $viewer = User::create(['name' => 'V', 'email' => 'v@v.test', 'password' => 'secret123', 'role' => 'viewer']);
        $this->actingAs($viewer)->get('/assignments')->assertOk();
        $this->post('/assignments', $this->assignPayload($this->teacher(), $this->groups[1], $this->cpt101))->assertForbidden();
        $this->get('/settings')->assertForbidden();
    }

    public function test_bulk_group_creation(): void
    {
        $other = \App\Models\Program::create(['department_id' => $this->program->department_id, 'code' => 'FIN', 'name_fr' => 'Finance']);
        $this->actingAs($this->admin)->post('/groups/bulk', ['academic_year_id' => $this->year->id, 'program_id' => $other->id, 'level' => 'L2', 'count' => 6, 'prefix' => 'G'])
            ->assertSessionHasNoErrors();
        $this->assertSame(['G1', 'G2', 'G3', 'G4', 'G5', 'G6'], $other->groups()->orderBy('id')->pluck('name')->all());
    }
}
