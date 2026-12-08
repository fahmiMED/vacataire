<?php

namespace Database\Seeders;

use App\Models\AcademicYear;
use App\Models\Assignment;
use App\Models\Course;
use App\Models\Department;
use App\Models\Incident;
use App\Models\LimitException;
use App\Models\Program;
use App\Models\Semester;
use App\Models\StudentGroup;
use App\Models\Teacher;
use App\Models\User;
use App\Services\ContractService;
use App\Services\GroupLimitService;
use App\Services\RenewalService;
use Illuminate\Database\Seeder;

/**
 * Jeu de démonstration (fictif) : php artisan db:seed --class=DemoSeeder
 */
class DemoSeeder extends Seeder
{
    public function run(): void
    {
        $this->call(DatabaseSeeder::class);
        $admin = User::where('role', 'admin')->first();
        User::firstOrCreate(['email' => 'gestion@vacataires.local'], ['name' => 'Service scolarité', 'password' => 'Gestion@2026', 'role' => 'manager']);
        User::firstOrCreate(['email' => 'lecture@vacataires.local'], ['name' => 'Direction (lecture)', 'password' => 'Lecture@2026', 'role' => 'viewer', 'locale' => 'ar']);

        // Années et semestres
        $y1 = AcademicYear::firstOrCreate(['label' => '2025-2026'], ['start_date' => '2025-10-01', 'end_date' => '2026-07-15']);
        $y2 = AcademicYear::firstOrCreate(['label' => '2026-2027'], ['start_date' => '2026-10-01', 'end_date' => '2027-07-15']);
        $s = [];
        foreach ([[$y1, '2025-10-01', '2026-02-15', '2026-02-16', '2026-07-15'], [$y2, '2026-10-01', '2027-02-15', '2027-02-16', '2027-07-15']] as [$y, $a, $b, $c, $d]) {
            $s[$y->label][1] = Semester::firstOrCreate(['academic_year_id' => $y->id, 'number' => 1], ['start_date' => $a, 'end_date' => $b]);
            $s[$y->label][2] = Semester::firstOrCreate(['academic_year_id' => $y->id, 'number' => 2], ['start_date' => $c, 'end_date' => $d]);
        }
        $s['2026-2027'][1]->makeCurrent();

        // Départements et filières
        $deps = [
            ['FC', 'Finance & Comptabilité', 'المالية والمحاسبة', 'Finance & Accounting', 'Dr Ahmed Hassan Omar'],
            ['BA', 'Banque & Assurance', 'البنوك والتأمين', 'Banking & Insurance', 'Dr Fatouma Ali Robleh'],
            ['MG', 'Management', 'الإدارة', 'Management', 'Pr Ibrahim Moussa Dirieh'],
        ];
        foreach ($deps as [$code, $fr, $ar, $en, $head]) {
            Department::firstOrCreate(['code' => $code], ['name_fr' => $fr, 'name_ar' => $ar, 'name_en' => $en, 'head_name' => $head]);
        }
        $d = Department::pluck('id', 'code');
        $programs = [
            ['COMPTA', 'FC', 'Comptabilité', 'المحاسبة', 'Accounting', ['L1' => 6, 'L2' => 6, 'L3' => 6, 'M1' => 2, 'M2' => 2]],
            ['FIN', 'FC', 'Finance', 'المالية', 'Finance', ['L1' => 3, 'L2' => 3, 'L3' => 2]],
            ['BANQ', 'BA', 'Banque', 'البنوك', 'Banking', ['L1' => 4, 'L2' => 3, 'L3' => 3, 'M1' => 1]],
            ['GRH', 'MG', 'Gestion des ressources humaines', 'إدارة الموارد البشرية', 'Human Resources Management', ['L1' => 2, 'L2' => 2, 'L3' => 2]],
        ];
        foreach ($programs as [$code, $dep, $fr, $ar, $en, $groups]) {
            $p = Program::firstOrCreate(['code' => $code], ['department_id' => $d[$dep], 'name_fr' => $fr, 'name_ar' => $ar, 'name_en' => $en]);
            foreach ([$y1, $y2] as $y) {
                foreach ($groups as $level => $n) {
                    for ($i = 1; $i <= $n; $i++) {
                        StudentGroup::firstOrCreate(['program_id' => $p->id, 'academic_year_id' => $y->id, 'level' => $level, 'name' => 'G'.$i], ['student_count' => rand(28, 45)]);
                    }
                }
            }
        }

        // Matières : [code, niveau, semestre, fr, ar, en, heures, suite]
        $courses = [
            'COMPTA' => [
                ['CPT101', 'L1', 1, 'Comptabilité générale I', 'المحاسبة العامة 1', 'Financial Accounting I', 45, 'CPT102'],
                ['ECO101', 'L1', 1, 'Microéconomie', 'الاقتصاد الجزئي', 'Microeconomics', 30, 'ECO102'],
                ['MAT101', 'L1', 1, 'Mathématiques financières', 'الرياضيات المالية', 'Financial Mathematics', 30, 'DRT102'],
                ['CPT102', 'L1', 2, 'Comptabilité générale II', 'المحاسبة العامة 2', 'Financial Accounting II', 45, null],
                ['ECO102', 'L1', 2, 'Macroéconomie', 'الاقتصاد الكلي', 'Macroeconomics', 30, null],
                ['DRT102', 'L1', 2, 'Droit des affaires', 'قانون الأعمال', 'Business Law', 30, null],
                ['CPT201', 'L2', 1, 'Comptabilité analytique', 'المحاسبة التحليلية', 'Cost Accounting', 45, 'CPT202'],
                ['FIS201', 'L2', 1, 'Fiscalité I', 'الجباية 1', 'Taxation I', 30, 'FIS202'],
                ['CPT202', 'L2', 2, 'Contrôle de gestion', 'مراقبة التسيير', 'Management Control', 45, null],
                ['FIS202', 'L2', 2, 'Fiscalité II', 'الجباية 2', 'Taxation II', 30, null],
                ['AUD301', 'L3', 1, 'Audit I', 'التدقيق 1', 'Auditing I', 45, 'AUD302'],
                ['CPT301', 'L3', 1, 'Consolidation des comptes', 'توحيد الحسابات', 'Consolidation', 30, 'CPT302'],
                ['AUD302', 'L3', 2, 'Audit II', 'التدقيق 2', 'Auditing II', 45, null],
                ['CPT302', 'L3', 2, 'Normes IFRS', 'المعايير الدولية IFRS', 'IFRS Standards', 30, null],
                ['FIN401', 'M1', 1, 'Finance d\'entreprise avancée', 'مالية المؤسسة المتقدمة', 'Advanced Corporate Finance', 40, 'AUD402'],
                ['AUD402', 'M1', 2, 'Audit approfondi', 'التدقيق المعمق', 'Advanced Auditing', 40, null],
                ['CPT501', 'M2', 1, 'IFRS avancées', 'معايير IFRS المتقدمة', 'Advanced IFRS', 40, 'MEM502'],
                ['MEM502', 'M2', 2, 'Méthodologie du mémoire', 'منهجية المذكرة', 'Thesis Methodology', 20, null],
            ],
            'FIN' => [
                ['FNA101', 'L1', 1, 'Introduction à la finance', 'مدخل إلى المالية', 'Introduction to Finance', 30, 'FNA102'],
                ['FNA102', 'L1', 2, 'Analyse financière', 'التحليل المالي', 'Financial Analysis', 30, null],
                ['FNA201', 'L2', 1, 'Marchés financiers', 'الأسواق المالية', 'Financial Markets', 30, 'FNA202'],
                ['FNA202', 'L2', 2, 'Gestion de portefeuille', 'إدارة المحافظ', 'Portfolio Management', 30, null],
                ['FNA301', 'L3', 1, 'Évaluation d\'entreprise', 'تقييم المؤسسات', 'Business Valuation', 30, 'FNA302'],
                ['FNA302', 'L3', 2, 'Finance internationale', 'المالية الدولية', 'International Finance', 30, null],
            ],
            'BANQ' => [
                ['BNK101', 'L1', 1, 'Introduction à la banque', 'مدخل إلى البنوك', 'Introduction to Banking', 30, 'BNK102'],
                ['BNK102', 'L1', 2, 'Opérations bancaires', 'العمليات البنكية', 'Banking Operations', 30, null],
                ['BNK201', 'L2', 1, 'Crédit bancaire', 'القروض البنكية', 'Bank Lending', 30, 'BNK202'],
                ['BNK202', 'L2', 2, 'Gestion des risques', 'إدارة المخاطر', 'Risk Management', 30, null],
                ['BNK301', 'L3', 1, 'Finance islamique', 'المالية الإسلامية', 'Islamic Finance', 30, 'BNK302'],
                ['BNK302', 'L3', 2, 'Produits bancaires islamiques', 'المنتجات المصرفية الإسلامية', 'Islamic Banking Products', 30, null],
                ['BNK401', 'M1', 1, 'Réglementation bancaire', 'التنظيم المصرفي', 'Banking Regulation', 40, 'BNK402'],
                ['BNK402', 'M1', 2, 'Banque digitale', 'البنوك الرقمية', 'Digital Banking', 40, null],
            ],
            'GRH' => [
                ['GRH101', 'L1', 1, 'Introduction au management', 'مدخل إلى الإدارة', 'Introduction to Management', 30, 'GRH102'],
                ['GRH102', 'L1', 2, 'Comportement organisationnel', 'السلوك التنظيمي', 'Organizational Behaviour', 30, null],
                ['GRH201', 'L2', 1, 'Gestion des compétences', 'تسيير الكفاءات', 'Skills Management', 30, 'GRH202'],
                ['GRH202', 'L2', 2, 'Droit du travail', 'قانون العمل', 'Labour Law', 30, null],
                ['GRH301', 'L3', 1, 'Paie et rémunération', 'الأجور والرواتب', 'Payroll & Compensation', 30, 'GRH302'],
                ['GRH302', 'L3', 2, 'Audit social', 'التدقيق الاجتماعي', 'Social Audit', 30, null],
            ],
        ];
        foreach ($courses as $pcode => $list) {
            $p = Program::where('code', $pcode)->first();
            foreach ($list as [$code, $level, $sem, $fr, $ar, $en, $hours]) {
                Course::firstOrCreate(['program_id' => $p->id, 'code' => $code], compact('level', 'hours') + ['semester_number' => $sem, 'name_fr' => $fr, 'name_ar' => $ar, 'name_en' => $en]);
            }
            foreach ($list as [$code, , , , , , , $next]) {
                if ($next) {
                    Course::where('program_id', $p->id)->where('code', $code)->update(['follow_up_course_id' => Course::where('program_id', $p->id)->where('code', $next)->value('id')]);
                }
            }
        }

        // Vacataires (noms fictifs)
        $people = [
            ['Dr', 'Abdourahman', 'Ali Waiss', 'M', 'Comptabilité', 'Doctorat', ['FC']],
            ['M.', 'Mohamed', 'Houssein Farah', 'M', 'Audit', 'Master CCA', ['FC']],
            ['Mme', 'Hodan', 'Ismaël Guelleh', 'F', 'Fiscalité', 'Master', ['FC', 'BA']],
            ['Dr', 'Omar', 'Abdillahi Bouh', 'M', 'Économie', 'Doctorat', ['FC', 'MG']],
            ['Mme', 'Amina', 'Youssouf Dabar', 'F', 'Finance', 'Master', ['FC', 'BA']],
            ['M.', 'Ahmed', 'Daher Robleh', 'M', 'Droit des affaires', 'Master', ['FC', 'MG']],
            ['Dr', 'Saada', 'Mohamed Elmi', 'F', 'Banque', 'Doctorat', ['BA']],
            ['M.', 'Idriss', 'Aden Kayad', 'M', 'Finance islamique', 'Master', ['BA']],
            ['Mme', 'Kadra', 'Hassan Dirir', 'F', 'Gestion des risques', 'Master', ['BA', 'FC']],
            ['M.', 'Yacin', 'Osman Moussa', 'M', 'Mathématiques', 'Master', ['FC']],
            ['Mme', 'Fardoussa', 'Ali Djama', 'F', 'Ressources humaines', 'Master', ['MG']],
            ['M.', 'Houmed', 'Ahmed Hamadou', 'M', 'Management', 'Doctorat', ['MG', 'BA']],
            ['Dr', 'Nima', 'Abdi Samatar', 'F', 'Comptabilité', 'Doctorat', ['FC']],
            ['M.', 'Ilyas', 'Mahamoud Barkat', 'M', 'Contrôle de gestion', 'Master', ['FC']],
            ['Mme', 'Zahra', 'Omar Bileh', 'F', 'Comptabilité', 'Master CCA', ['FC']],
            ['M.', 'Said', 'Ibrahim Guedi', 'M', 'Audit', 'Master', ['FC', 'BA']],
        ];
        foreach ($people as $i => [$title, $first, $last, $gender, $spec, $degree, $deps]) {
            $t = Teacher::firstOrCreate(['matricule' => sprintf('VAC-%04d', $i + 1)], [
                'title' => $title, 'first_name' => $first, 'last_name' => $last, 'gender' => $gender, 'speciality' => $spec,
                'highest_degree' => $degree, 'nationality' => 'Djiboutienne', 'phone' => '+253 77 '.rand(10, 99).' '.rand(10, 99).' '.rand(10, 99),
                'email' => strtolower(\Illuminate\Support\Str::ascii($first)).'.'.$i.'@exemple.dj', 'id_number' => 'CNI-'.rand(100000, 999999),
                'bank_name' => ['BCIMR', 'BOA Mer Rouge', 'Salaam African Bank', 'CAC Bank'][$i % 4], 'bank_account' => 'DJ'.rand(10, 99).' '.rand(1000, 9999).' '.rand(1000, 9999).' '.rand(1000, 9999),
                'employer' => ['Banque Centrale de Djibouti', 'Cabinet d\'audit', 'Ministère des Finances', 'Port de Djibouti', null][$i % 5],
                'status' => 'active',
            ]);
            $t->departments()->sync(Department::whereIn('code', $deps)->pluck('id'));
        }

        // Dérogation : Dr Ali Waiss peut prendre 4 groupes (manque d'enseignants en comptabilité)
        $waiss = Teacher::where('matricule', 'VAC-0001')->first();
        foreach ([$y1, $y2] as $y) {
            LimitException::firstOrCreate(['teacher_id' => $waiss->id, 'academic_year_id' => $y->id], [
                'max_groups' => 4, 'reason' => 'Aucun autre enseignant qualifié disponible pour Comptabilité générale L1.', 'approved_by' => $admin->id,
            ]);
        }

        // Attributions 2025-2026 S1 et S2, confirmées + contrats signés
        if (Assignment::doesntExist()) {
            $this->fill($s['2025-2026'][1], 0.92, $admin->id);
            $this->fill($s['2025-2026'][2], 0.92, $admin->id);
            Assignment::query()->update(['status' => 'confirmed']);

            $service = app(ContractService::class);
            foreach ([$s['2025-2026'][1], $s['2025-2026'][2]] as $sem) {
                foreach (Assignment::where('semester_id', $sem->id)->distinct()->pluck('teacher_id') as $tid) {
                    $c = $service->generate(Teacher::find($tid), $sem, 'fr', $admin->id);
                    $c->update(['status' => 'signed', 'signed_on' => $sem->start_date->copy()->addDays(10)]);
                }
            }

            // Faute bloquante l'an dernier : M. Mohamed Houssein Farah ne sera pas reconduit
            Incident::create([
                'teacher_id' => Teacher::where('matricule', 'VAC-0002')->value('id'), 'semester_id' => $s['2025-2026'][2]->id,
                'occurred_on' => '2026-06-20', 'type' => 'late_grades', 'severity' => 'major', 'blocks_renewal' => true,
                'description' => 'Notes de l\'examen final remises avec 3 semaines de retard ; jury reporté.', 'reported_by' => $admin->id,
            ]);
            Incident::create([
                'teacher_id' => Teacher::where('matricule', 'VAC-0006')->value('id'), 'semester_id' => $s['2025-2026'][1]->id,
                'occurred_on' => '2025-12-03', 'type' => 'absence', 'severity' => 'minor', 'blocks_renewal' => false,
                'description' => 'Deux séances non assurées, rattrapées ensuite.', 'reported_by' => $admin->id,
            ]);

            // 2026-2027 S1 : reconduction automatique depuis 2025-2026 S1
            $renewal = app(RenewalService::class);
            $rows = $renewal->preview($s['2025-2026'][1], $s['2026-2027'][1])->where('selected', true);
            $renewal->apply($s['2025-2026'][1], $s['2026-2027'][1], $rows->map(fn ($r) => ['source_id' => $r->assignment->id, 'course_id' => null])->values()->all(), $admin->id);
            // Une partie est confirmée, le reste reste "proposé"
            Assignment::where('semester_id', $s['2026-2027'][1]->id)->orderBy('id')->limit(40)->get()->each->update(['status' => 'confirmed']);
            $done = 0;
            foreach (Assignment::where('semester_id', $s['2026-2027'][1]->id)->where('status', 'confirmed')->distinct()->pluck('teacher_id') as $tid) {
                if ($done++ >= 6) break;
                $service->generate(Teacher::find($tid), $s['2026-2027'][1], 'fr', $admin->id);
            }
        }
    }

    /** Remplit un semestre en respectant la limite de groupes et les départements. */
    private function fill(Semester $semester, float $ratio, int $userId): void
    {
        $limits = app(GroupLimitService::class);
        $groups = StudentGroup::with('program')->where('academic_year_id', $semester->academic_year_id)->get();
        $teachers = Teacher::with('departments', 'limitExceptions')->get();
        $preferred = []; // un vacataire garde une matière sur plusieurs groupes

        foreach ($groups as $group) {
            $courses = Course::where('program_id', $group->program_id)->where('level', $group->level)->where('semester_number', $semester->number)->get();
            foreach ($courses as $course) {
                if (mt_rand() / mt_getrandmax() > $ratio) continue; // quelques cours vacants
                $candidates = $teachers->filter(fn ($t) => $t->departments->contains('id', $group->program->department_id));
                $key = $course->code;
                $ordered = collect($preferred[$key] ?? [])->map(fn ($id) => $candidates->firstWhere('id', $id))->filter()
                    ->merge($candidates->shuffle())->unique('id');
                foreach ($ordered as $t) {
                    if (! $limits->check($t, $semester, $group->id)['exceeds']) {
                        Assignment::create([
                            'teacher_id' => $t->id, 'semester_id' => $semester->id, 'student_group_id' => $group->id, 'course_id' => $course->id,
                            'hours' => $course->hours, 'hourly_rate' => $t->effectiveHourlyRate(), 'status' => 'proposed', 'created_by' => $userId,
                        ]);
                        $preferred[$key][] = $t->id;
                        break;
                    }
                }
            }
        }
    }
}
