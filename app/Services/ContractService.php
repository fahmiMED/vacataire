<?php

namespace App\Services;

use App\Models\Assignment;
use App\Models\Contract;
use App\Models\Semester;
use App\Models\Setting;
use App\Models\Teacher;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * Génère un contrat de vacation pour un vacataire et un semestre.
 * Le contenu (vacataire, cours, montants) est figé dans "snapshot" :
 * un ancien contrat reste consultable tel qu'il a été émis.
 */
class ContractService
{
    public function generate(Teacher $teacher, Semester $semester, string $language, ?int $userId): Contract
    {
        $semester->loadMissing('academicYear');
        $assignments = Assignment::with(['group.program.department', 'course'])
            ->where('teacher_id', $teacher->id)->where('semester_id', $semester->id)
            ->where('status', 'confirmed')->get();

        if ($assignments->isEmpty()) {
            throw new RuntimeException(__('app.contract_no_confirmed'));
        }

        return DB::transaction(function () use ($teacher, $semester, $language, $userId, $assignments) {
            // Un nouveau contrat remplace l'éventuel brouillon précédent du même semestre
            $previous = Contract::where('teacher_id', $teacher->id)->where('semester_id', $semester->id)
                ->where('status', 'draft')->get();

            $number = $this->nextNumber($semester);
            $lines = $assignments->map(fn ($a) => [
                'department' => ['fr' => $a->group->program->department->name_fr, 'ar' => $a->group->program->department->name_ar, 'en' => $a->group->program->department->name_en],
                'program' => ['fr' => $a->group->program->name_fr, 'ar' => $a->group->program->name_ar, 'en' => $a->group->program->name_en],
                'group' => $a->group->label,
                'course_code' => $a->course->code,
                'course' => ['fr' => $a->course->name_fr, 'ar' => $a->course->name_ar, 'en' => $a->course->name_en],
                'hours' => (int) $a->hours,
                'hourly_rate' => (float) $a->hourly_rate,
                'amount' => $a->amount,
            ])->values()->all();

            $contract = Contract::create([
                'number' => $number,
                'teacher_id' => $teacher->id,
                'semester_id' => $semester->id,
                'issued_on' => now()->toDateString(),
                'start_date' => $semester->start_date,
                'end_date' => $semester->end_date,
                'total_hours' => array_sum(array_column($lines, 'hours')),
                'total_amount' => array_sum(array_column($lines, 'amount')),
                'currency' => Setting::get('currency', 'DJF'),
                'language' => $language,
                'status' => 'draft',
                'created_by' => $userId,
                'snapshot' => [
                    'institution' => [
                        'fr' => Setting::institutionName('fr'), 'ar' => Setting::institutionName('ar'), 'en' => Setting::institutionName('en'),
                        'city' => Setting::get('city'),
                        'signatory_name' => Setting::get('signatory_name'),
                        'signatory_title' => Setting::get('signatory_title'),
                        'logo_path' => Setting::get('logo_path'),
                    ],
                    'teacher' => $teacher->only(['matricule', 'title', 'first_name', 'last_name', 'gender', 'email', 'phone',
                        'nationality', 'id_number', 'highest_degree', 'speciality', 'bank_name', 'bank_account', 'address']),
                    'academic_year' => $semester->academicYear->label,
                    'semester_number' => $semester->number,
                    'max_groups' => $teacher->maxGroupsFor($semester->academic_year_id),
                    'lines' => $lines,
                ],
            ]);

            foreach ($previous as $old) {
                $old->update(['status' => 'cancelled', 'notes' => trim($old->notes."\n".__('app.replaced_by', ['number' => $number]))]);
            }

            return $contract;
        });
    }

    private function nextNumber(Semester $semester): string
    {
        $prefix = Setting::get('contract_prefix', 'AABFS-DJ').'/'.$semester->academicYear->label.'/S'.$semester->number.'/';
        $last = Contract::where('number', 'like', $prefix.'%')->orderByDesc('number')->value('number');
        $seq = $last ? ((int) substr($last, strlen($prefix))) + 1 : 1;

        return $prefix.str_pad((string) $seq, 4, '0', STR_PAD_LEFT);
    }
}
