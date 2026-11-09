<?php

namespace Database\Seeders;

use App\Enums\ScholarshipApplicationPurpose;
use App\Models\AcademicTerm;
use App\Models\CaregroupAttendance;
use App\Models\Department;
use App\Models\DevotionNotebook;
use App\Models\FellowshipAttendance;
use App\Models\FellowshipSchedule;
use App\Models\GradeSlipSubmission;
use App\Models\GratisHour;
use App\Models\RenewalDocument;
use App\Models\RenewalRequest;
use App\Models\RenewalWindow;
use App\Models\ScholarshipCycle;
use App\Models\ScholarshipRuleSet;
use App\Models\ScholarshipVoucher;
use App\Models\StudentDutyAssignment;
use App\Models\StudentDutyBatch;
use App\Models\UpdatingApplication;
use App\Models\User;
use App\Services\StudentComplianceService;
use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Spatie\Permission\Models\Role;

class BrowserUatScholarshipSeeder extends Seeder
{
    private const PASSWORD = 'BrowserUat123!';

    private const DEPARTMENT_CODE = 'BROWSER-UAT';

    public function run(): void
    {
        if (! app()->environment(['local', 'testing'])) {
            $this->command?->warn('BrowserUatScholarshipSeeder is restricted to local and testing environments.');

            return;
        }

        if (! filter_var(env('BROWSER_UAT_SEED', false), FILTER_VALIDATE_BOOL)) {
            $this->command?->warn('Set BROWSER_UAT_SEED=true before running browser UAT seeding.');

            return;
        }

        $term = AcademicTerm::active();

        if ($term === null) {
            throw new RuntimeException('An active academic term is required before seeding browser UAT data.');
        }

        $this->assertPrerequisites();

        DB::transaction(function () use ($term): void {
            $department = Department::query()->updateOrCreate(
                ['code' => self::DEPARTMENT_CODE],
                ['name' => 'Browser UAT Department'],
            );

            $head = $this->upsertUser('head', 'admin', $department->id, $term, 'scholar_head');
            $this->upsertUser('assistant', 'admin', $department->id, $term, 'assistant');

            $students = collect([
                'complete' => $this->upsertStudent('complete', 'Complete Requirements', $department->id, $term),
                'incomplete_gratis' => $this->upsertStudent('incomplete-gratis', 'Incomplete Gratis', $department->id, $term),
                'pending_attendance' => $this->upsertStudent('pending-attendance', 'Pending Attendance', $department->id, $term),
                'missing_devotion' => $this->upsertStudent('missing-devotion', 'Missing Devotion', $department->id, $term),
                'pending_documents' => $this->upsertStudent('pending-documents', 'Pending Documents', $department->id, $term),
                'rejected_documents' => $this->upsertStudent('rejected-documents', 'Rejected Documents', $department->id, $term),
                'eligible_renewal' => $this->upsertStudent('eligible-renewal', 'Eligible Renewal', $department->id, $term),
            ]);

            foreach ($students as $student) {
                $this->resetStudentRelations($student, $term);
            }

            $this->seedAttendanceEvidence($term, $head, $students);
            $this->seedAcademicEvidence($term, $head, $students);

            $updatingRules = $this->upsertRules($term, ScholarshipApplicationPurpose::UpdatingMidterm->value, $head);
            $renewalRules = $this->upsertRules($term, ScholarshipApplicationPurpose::Renewal->value, $head);
            $updatingCycle = $this->upsertUpdatingCycle($term, $head);
            [$renewalCycle, $renewalWindow] = $this->upsertRenewalCycle($term, $head);

            foreach (['complete', 'incomplete_gratis', 'pending_attendance', 'missing_devotion'] as $key) {
                $this->upsertUpdatingApplication($students[$key], $term, $updatingCycle, $updatingRules);
            }

            $pendingDocuments = $this->upsertRenewalRequest(
                $students['pending_documents'],
                $term,
                $renewalWindow,
                $renewalCycle,
                $renewalRules,
            );
            $this->upsertRenewalDocument($pendingDocuments, $students['pending_documents'], 'old_cor', 'pending');
            $this->upsertRenewalDocument($pendingDocuments, $students['pending_documents'], 'gradeslip', 'pending');
            $this->refreshRenewalSnapshot($pendingDocuments, $students['pending_documents'], $renewalRules);

            $rejectedDocuments = $this->upsertRenewalRequest(
                $students['rejected_documents'],
                $term,
                $renewalWindow,
                $renewalCycle,
                $renewalRules,
            );
            $this->upsertRenewalDocument($rejectedDocuments, $students['rejected_documents'], 'old_cor', 'rejected', $head, 'Old COR needs a clearer enrollment stamp.');
            $this->upsertRenewalDocument($rejectedDocuments, $students['rejected_documents'], 'gradeslip', 'verified', $head);
            $this->refreshRenewalSnapshot($rejectedDocuments, $students['rejected_documents'], $renewalRules);

            $eligibleRenewal = $this->upsertRenewalRequest(
                $students['eligible_renewal'],
                $term,
                $renewalWindow,
                $renewalCycle,
                $renewalRules,
            );
            $this->upsertRenewalDocument($eligibleRenewal, $students['eligible_renewal'], 'old_cor', 'verified', $head);
            $this->upsertRenewalDocument($eligibleRenewal, $students['eligible_renewal'], 'gradeslip', 'verified', $head);
            $this->refreshRenewalSnapshot($eligibleRenewal, $students['eligible_renewal'], $renewalRules);

            $this->command?->info('Browser UAT scholarship data is ready in the isolated local schema.');
            $this->command?->line('UAT password for all created accounts: '.self::PASSWORD);
            $this->command?->line('Assistant: browser-uat.assistant@browser-uat.local');
            $this->command?->line('Head: browser-uat.head@browser-uat.local');
        });
    }

    private function assertPrerequisites(): void
    {
        foreach (['admin', 'student'] as $role) {
            if (! Role::query()->where('name', $role)->where('guard_name', 'web')->exists()) {
                throw new RuntimeException('Run RolesAndPermissionsSeeder before BrowserUatScholarshipSeeder.');
            }
        }
    }

    private function upsertUser(
        string $key,
        string $role,
        int $departmentId,
        AcademicTerm $term,
        ?string $scholarshipPosition = null,
    ): User {
        $user = User::query()->firstOrNew([
            'email' => "browser-uat.{$key}@browser-uat.local",
        ]);
        [$firstName, $lastName] = $key === 'head'
            ? ['Browser UAT', 'Head']
            : ['Browser UAT', 'Assistant'];

        $user->fill([
            'first_name' => $firstName,
            'last_name' => $lastName,
            'user_code' => 'BROWSER-UAT-'.strtoupper($key),
            'department_id' => $departmentId,
            'status' => 'active',
            'scholarship_position' => $scholarshipPosition,
        ]);

        $user->password = Hash::make(self::PASSWORD);

        $user->forceFill([
            'email_verified_at' => now(),
            'onboarding_completed_at' => now(),
            'password_decision_required' => false,
            'password_decision_made_at' => now(),
        ])->save();
        $user->syncRoles([$role]);
        $user->academicTerms()->syncWithoutDetaching([$term->id]);

        return $user->fresh();
    }

    private function upsertStudent(string $key, string $label, int $departmentId, AcademicTerm $term): User
    {
        [$firstName, $lastName] = explode(' ', $label, 2);
        $student = User::query()->firstOrNew([
            'email' => "browser-uat.{$key}@browser-uat.local",
        ]);

        $student->fill([
            'first_name' => $firstName,
            'last_name' => $lastName,
            'user_code' => 'BROWSER-UAT-STU-'.strtoupper($key),
            'department_id' => $departmentId,
            'status' => 'active',
            'year_level' => '4th Year',
            'scholarship_type' => 'Institutional',
        ]);

        $student->password = Hash::make(self::PASSWORD);

        $student->forceFill([
            'email_verified_at' => now(),
            'onboarding_completed_at' => now(),
            'password_decision_required' => false,
            'password_decision_made_at' => now(),
        ])->save();
        $student->syncRoles(['student']);
        $student->academicTerms()->syncWithoutDetaching([$term->id]);

        return $student->fresh();
    }

    private function resetStudentRelations(User $student, AcademicTerm $term): void
    {
        GratisHour::query()->where('user_id', $student->id)->where('academic_term_id', $term->id)->delete();
        FellowshipAttendance::query()->where('user_id', $student->id)->delete();
        CaregroupAttendance::query()->where('user_id', $student->id)->where('academic_term_id', $term->id)->delete();
        DevotionNotebook::query()->where('user_id', $student->id)->where('academic_term_id', $term->id)->delete();
        GradeSlipSubmission::query()->where('user_id', $student->id)->where('academic_term_id', $term->id)->delete();
        UpdatingApplication::query()->where('user_id', $student->id)->where('academic_term_id', $term->id)->delete();

        $requests = RenewalRequest::query()->where('user_id', $student->id)->where('academic_term_id', $term->id)->get();

        foreach ($requests as $request) {
            RenewalDocument::query()->where('renewal_request_id', $request->id)->delete();
            ScholarshipVoucher::query()->where('renewal_request_id', $request->id)->delete();
            $request->forceFill([
                'status' => 'pending_review',
                'rule_snapshot' => null,
                'compliance_snapshot' => null,
                'submitted_at' => null,
                'reviewed_by' => null,
                'reviewed_at' => null,
                'notes' => null,
            ])->save();
        }
    }

    private function seedAttendanceEvidence(AcademicTerm $term, User $reviewer, $students): void
    {
        $baseDate = CarbonImmutable::now('Asia/Manila')->startOfDay()->subDays(10);

        for ($index = 1; $index <= 4; $index++) {
            $schedule = FellowshipSchedule::query()->updateOrCreate(
                ['academic_term_id' => $term->id, 'title' => "Browser UAT Fellowship {$index}"],
                [
                    'scheduled_date' => $baseDate->addDays($index)->toDateString(),
                    'start_time' => '18:00:00',
                    'end_time' => '20:00:00',
                    'location' => 'Browser UAT Hall',
                ],
            );

            foreach ($students as $key => $student) {
                $verified = $key !== 'pending_attendance';
                FellowshipAttendance::query()->updateOrCreate(
                    ['user_id' => $student->id, 'fellowship_schedule_id' => $schedule->id],
                    [
                        'attended' => true,
                        'verified_by' => $verified ? $reviewer->id : null,
                        'verified_at' => $verified ? now() : null,
                    ],
                );
            }
        }

        for ($index = 1; $index <= 8; $index++) {
            $meetingDate = $baseDate->addDays($index)->toDateString();

            foreach ($students as $key => $student) {
                $verified = $key !== 'pending_attendance';
                CaregroupAttendance::query()->updateOrCreate(
                    ['user_id' => $student->id, 'meeting_date' => $meetingDate],
                    [
                        'academic_term_id' => $term->id,
                        'attended' => true,
                        'verified_by' => $verified ? $reviewer->id : null,
                        'verified_at' => $verified ? now() : null,
                    ],
                );
            }
        }
    }

    private function seedAcademicEvidence(AcademicTerm $term, User $reviewer, $students): void
    {
        $batch = StudentDutyBatch::query()->updateOrCreate(
            ['academic_term_id' => $term->id, 'batch_number' => 1],
            [
                'starts_on' => $term->starts_on ?? now('Asia/Manila')->subMonth()->toDateString(),
                'ends_on' => $term->ends_on ?? now('Asia/Manila')->addMonth()->toDateString(),
                'created_by' => $reviewer->id,
            ],
        );

        foreach ($students as $key => $student) {
            $hours = $key === 'incomplete_gratis' ? 20 : 60;
            $assignment = StudentDutyAssignment::query()->updateOrCreate(
                ['student_id' => $student->id, 'academic_term_id' => $term->id],
                [
                    'duty_type' => 'regular_duty',
                    'student_duty_batch_id' => $batch->id,
                    'starts_on' => $batch->starts_on,
                    'ends_on' => $batch->ends_on,
                    'assigned_by' => $reviewer->id,
                ],
            );

            GratisHour::query()->create([
                'user_id' => $student->id,
                'academic_term_id' => $term->id,
                'student_duty_assignment_id' => $assignment->id,
                'hours' => $hours,
                'description' => "Browser UAT {$key} verified duty",
                'verified_by' => $reviewer->id,
                'verified_at' => now(),
                'duty_type' => 'regular_duty',
            ]);

            if ($key !== 'missing_devotion') {
                for ($month = 1; $month <= 4; $month++) {
                    DevotionNotebook::query()->create([
                        'user_id' => $student->id,
                        'academic_term_id' => $term->id,
                        'month_number' => $month,
                        'submission_date' => now()->subDays($month)->toDateString(),
                        'file_path' => null,
                        'status' => 'approved',
                        'rejection_reason' => null,
                        'verified_by' => $reviewer->id,
                        'verified_at' => now(),
                    ]);
                }
            } else {
                DevotionNotebook::query()->create([
                    'user_id' => $student->id,
                    'academic_term_id' => $term->id,
                    'month_number' => 1,
                    'submission_date' => now()->toDateString(),
                    'file_path' => null,
                    'status' => 'pending',
                ]);
            }

            GradeSlipSubmission::query()->create([
                'user_id' => $student->id,
                'academic_term_id' => $term->id,
                'submission_date' => now()->toDateString(),
                'file_path' => null,
                'status' => $key === 'pending_documents' ? 'pending' : 'verified',
                'verified_by' => $key === 'pending_documents' ? null : $reviewer->id,
                'verified_at' => $key === 'pending_documents' ? null : now(),
                'gwa' => 2.00,
                'notes' => 'Browser UAT synthetic grade slip record',
            ]);
        }
    }

    private function upsertRules(AcademicTerm $term, string $purpose, User $publisher): ScholarshipRuleSet
    {
        return ScholarshipRuleSet::createPublished(
            $term->id,
            $purpose,
            [
                'gratis_required_hours' => 60,
                'fellowship_required_count' => 4,
                'caregroup_required_count' => 8,
                'devotion_required_months' => 4,
                'maximum_gwa' => 2.50,
                'configuration' => ['approval_policy' => 'browser_uat'],
            ],
            $publisher->id,
        );
    }

    private function upsertUpdatingCycle(AcademicTerm $term, User $creator): ScholarshipCycle
    {
        $opensAt = CarbonImmutable::now('Asia/Manila')->startOfDay()->subDay()->setTime(8, 0);

        return ScholarshipCycle::query()->updateOrCreate(
            [
                'academic_term_id' => $term->id,
                'purpose' => ScholarshipApplicationPurpose::UpdatingMidterm->value,
                'created_by' => $creator->id,
            ],
            [
                'opens_at' => $opensAt->utc(),
                'closes_at' => $opensAt->addDays(6)->setTime(17, 0)->utc(),
                'is_active' => true,
            ],
        );
    }

    /**
     * @return array{0: ScholarshipCycle, 1: RenewalWindow}
     */
    private function upsertRenewalCycle(AcademicTerm $term, User $creator): array
    {
        $opensAt = CarbonImmutable::now('Asia/Manila')->startOfDay()->subDay()->setTime(8, 0);
        $closesAt = $opensAt->addDays(30)->setTime(17, 0);
        $window = RenewalWindow::query()->updateOrCreate(
            [
                'academic_term_id' => $term->id,
                'opens_at' => $opensAt->utc(),
                'closes_at' => $closesAt->utc(),
            ],
            ['is_active' => true],
        );
        $cycle = ScholarshipCycle::query()->updateOrCreate(
            [
                'academic_term_id' => $term->id,
                'purpose' => ScholarshipApplicationPurpose::Renewal->value,
                'created_by' => $creator->id,
            ],
            [
                'renewal_window_id' => $window->id,
                'opens_at' => $opensAt->utc(),
                'closes_at' => $closesAt->utc(),
                'is_active' => true,
            ],
        );

        return [$cycle, $window];
    }

    private function upsertUpdatingApplication(User $student, AcademicTerm $term, ScholarshipCycle $cycle, ScholarshipRuleSet $rules): void
    {
        $snapshot = app(StudentComplianceService::class)->evaluationSnapshot(
            $student,
            $term->id,
            $cycle->purpose,
            $rules,
        );

        UpdatingApplication::query()->updateOrCreate(
            ['user_id' => $student->id, 'scholarship_cycle_id' => $cycle->id],
            [
                'academic_term_id' => $term->id,
                'scholarship_rule_set_id' => $rules->id,
                'status' => 'pending_review',
                'rule_snapshot' => $rules->snapshot(),
                'evaluation_snapshot' => $snapshot,
                'submitted_at' => now(),
                'reviewed_by' => null,
                'reviewed_at' => null,
                'review_notes' => null,
            ],
        );
    }

    private function upsertRenewalRequest(User $student, AcademicTerm $term, RenewalWindow $window, ScholarshipCycle $cycle, ScholarshipRuleSet $rules): RenewalRequest
    {
        return RenewalRequest::query()->updateOrCreate(
            ['user_id' => $student->id, 'academic_term_id' => $term->id],
            [
                'renewal_window_id' => $window->id,
                'scholarship_cycle_id' => $cycle->id,
                'scholarship_rule_set_id' => $rules->id,
                'status' => 'pending_review',
                'rule_snapshot' => $rules->snapshot(),
                'compliance_snapshot' => null,
                'submitted_at' => now(),
                'selected_renewal_date' => $term->ends_on ?? now()->addDays(14)->toDateString(),
                'reviewed_by' => null,
                'reviewed_at' => null,
                'notes' => null,
            ],
        );
    }

    private function upsertRenewalDocument(
        RenewalRequest $request,
        User $student,
        string $type,
        string $status,
        ?User $reviewer = null,
        ?string $reviewNotes = null,
    ): void {
        $providerKey = "browser-uat/{$request->id}/{$type}.pdf";
        $content = $this->samplePdf("Browser UAT {$type}");

        if ($status === 'verified') {
            Storage::disk('local')->put($providerKey, $content);
        } else {
            Storage::disk('local')->delete($providerKey);
        }

        RenewalDocument::query()->updateOrCreate(
            ['renewal_request_id' => $request->id, 'type' => $type],
            [
                'original_name' => "browser-uat-{$type}.pdf",
                'mime_type' => 'application/pdf',
                'size_bytes' => strlen($content),
                'checksum' => hash('sha256', $content),
                'provider' => 'filesystem',
                'provider_key' => $providerKey,
                'provider_metadata' => ['source' => 'browser_uat'],
                'status' => $status,
                'submitted_by' => $student->id,
                'reviewed_by' => $status === 'pending' ? null : $reviewer?->id,
                'reviewed_at' => $status === 'pending' ? null : now(),
                'review_notes' => $reviewNotes,
            ],
        );
    }

    private function refreshRenewalSnapshot(RenewalRequest $request, User $student, ScholarshipRuleSet $rules): void
    {
        $request->forceFill([
            'rule_snapshot' => $rules->snapshot(),
            'compliance_snapshot' => app(StudentComplianceService::class)->evaluationSnapshot(
                $student,
                $request->academic_term_id,
                ScholarshipApplicationPurpose::Renewal->value,
                $rules,
                $request->fresh(),
            ),
            'submitted_at' => now(),
            'status' => 'pending_review',
            'reviewed_by' => null,
            'reviewed_at' => null,
            'notes' => null,
        ])->save();
    }

    private function samplePdf(string $title): string
    {
        return "%PDF-1.4\n1 0 obj\n<< /Type /Catalog /Pages 2 0 R >>\nendobj\n2 0 obj\n<< /Type /Pages /Count 0 >>\nendobj\n%% {$title}\n%%EOF\n";
    }
}
