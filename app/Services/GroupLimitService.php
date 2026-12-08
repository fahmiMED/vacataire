<?php

namespace App\Services;

use App\Models\Semester;
use App\Models\Teacher;

/**
 * Règle : un vacataire enseigne au maximum N groupes distincts par semestre
 * (N = 3 par défaut, modifiable par une dérogation annuelle).
 */
class GroupLimitService
{
    /**
     * @return array{current:int, after:int, max:int, exceeds:bool}
     */
    public function check(Teacher $teacher, Semester $semester, int $groupId, ?int $exceptAssignmentId = null): array
    {
        $groupIds = $teacher->groupIdsIn($semester, $exceptAssignmentId);
        $current = count($groupIds);
        $after = in_array($groupId, $groupIds, true) ? $current : $current + 1;
        $max = $teacher->maxGroupsFor($semester->academic_year_id);

        return ['current' => $current, 'after' => $after, 'max' => $max, 'exceeds' => $after > $max];
    }
}
