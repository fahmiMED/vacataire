<?php

namespace App\Services;

use App\Models\Assignment;
use App\Models\Course;
use App\Models\Semester;
use App\Models\StudentGroup;
use Illuminate\Support\Collection;

/**
 * Reconduction des attributions d'un semestre source vers un semestre cible.
 *  - même année (S1 -> S2) : même groupe, cours "suite" (follow_up) ou choisi ;
 *  - année suivante (S1 -> S1, S2 -> S2) : groupe homologue (même filière/niveau/nom), même cours.
 * Un vacataire inactif / exclu ou ayant une faute bloquante n'est pas proposé par défaut.
 */
class RenewalService
{
    public function __construct(private GroupLimitService $limits) {}

    public function preview(Semester $source, Semester $target): Collection
    {
        $source->loadMissing('academicYear');
        $target->loadMissing('academicYear');
        $sameYear = $source->academic_year_id === $target->academic_year_id;
        $sameNumber = $source->number === $target->number;

        $assignments = Assignment::with(['teacher.limitExceptions', 'group.program', 'course.followUp'])
            ->where('semester_id', $source->id)
            ->where('status', '!=', 'cancelled')
            ->get()
            ->sortBy(fn ($a) => [$a->teacher->last_name, $a->group->label]);

        $targetGroups = StudentGroup::where('academic_year_id', $target->academic_year_id)->get();
        $existing = Assignment::where('semester_id', $target->id)->where('status', '!=', 'cancelled')->get();
        $blockingCache = [];

        return $assignments->map(function (Assignment $a) use ($sameYear, $sameNumber, $targetGroups, $existing, $source, $target, &$blockingCache) {
            $teacher = $a->teacher;

            $group = $sameYear ? $a->group : $targetGroups->first(fn ($g) => $g->program_id === $a->group->program_id
                && $g->level === $a->group->level && $g->name === $a->group->name);

            $course = $sameNumber ? $a->course : $a->course->followUp;
            if ($course && $course->semester_number !== $target->number) {
                $course = null;
            }

            $blockingCache[$teacher->id] ??= $teacher->blockingIncidentsFor($source->academicYear);
            $blocking = $blockingCache[$teacher->id];

            $alreadyRenewed = $group && $course && $existing->contains(fn ($e) => $e->teacher_id === $teacher->id
                && $e->student_group_id === $group->id && $e->course_id === $course->id);
            $occupiedBy = ($group && $course && ! $alreadyRenewed)
                ? $existing->first(fn ($e) => $e->student_group_id === $group->id && $e->course_id === $course->id)
                : null;

            $issues = [];
            if ($teacher->status !== 'active') $issues[] = 'teacher_'.$teacher->status;
            if ($blocking->isNotEmpty()) $issues[] = 'blocking_incident';
            if (! $group) $issues[] = 'no_target_group';
            if (! $course) $issues[] = 'no_target_course';
            if ($alreadyRenewed) $issues[] = 'already_renewed';
            if ($occupiedBy) $issues[] = 'slot_taken';

            $candidateCourses = $group
                ? Course::where('program_id', $group->program_id)->where('level', $group->level)
                    ->where('semester_number', $target->number)->orderBy('code')->get()
                : collect();

            return (object) [
                'assignment' => $a,
                'teacher' => $teacher,
                'target_group' => $group,
                'target_course' => $course,
                'candidate_courses' => $candidateCourses,
                'blocking' => $blocking,
                'issues' => $issues,
                'selected' => empty($issues),
            ];
        })->values();
    }

    /**
     * @param array<int, array{source_id:int, course_id:int|null}> $lines
     * @return array{created:int, skipped:array<int,string>}
     */
    public function apply(Semester $source, Semester $target, array $lines, ?int $userId): array
    {
        $preview = $this->preview($source, $target)->keyBy(fn ($row) => $row->assignment->id);
        $created = 0;
        $skipped = [];

        foreach ($lines as $line) {
            $row = $preview->get((int) $line['source_id']);
            if (! $row || ! $row->target_group) {
                continue;
            }
            $course = $row->target_course;
            if (! empty($line['course_id'])) {
                $course = $row->candidate_courses->firstWhere('id', (int) $line['course_id']) ?? $course;
            }
            if (! $course) {
                $skipped[] = $row->teacher->full_name.' – '.$row->target_group->label.' : '.__('app.renewal_issue.no_target_course');
                continue;
            }
            $exists = Assignment::where('semester_id', $target->id)->where('student_group_id', $row->target_group->id)
                ->where('course_id', $course->id)->where('status', '!=', 'cancelled')->exists();
            if ($exists) {
                $skipped[] = $row->teacher->full_name.' – '.$row->target_group->label.' : '.__('app.renewal_issue.slot_taken');
                continue;
            }
            $check = $this->limits->check($row->teacher, $target, $row->target_group->id);
            if ($check['exceeds']) {
                $skipped[] = $row->teacher->full_name.' – '.$row->target_group->label.' : '
                    .__('app.limit_exceeded_short', ['max' => $check['max']]);
                continue;
            }

            Assignment::create([
                'teacher_id' => $row->teacher->id,
                'semester_id' => $target->id,
                'student_group_id' => $row->target_group->id,
                'course_id' => $course->id,
                'hours' => $course->hours,
                'hourly_rate' => $row->assignment->hourly_rate,
                'status' => 'proposed',
                'renewed_from_id' => $row->assignment->id,
                'created_by' => $userId,
            ]);
            $created++;
        }

        return ['created' => $created, 'skipped' => $skipped];
    }
}
