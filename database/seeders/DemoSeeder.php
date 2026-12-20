<?php

namespace Database\Seeders;

use App\Enums\UserRoles;
use App\Models\CalendarEvent;
use App\Models\ExternalLink;
use App\Models\Organization;
use App\Models\Participant;
use App\Models\Training;
use App\Models\TrainingEvidence;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DemoSeeder extends Seeder
{
    public function run(): void
    {
        /*
         * ============================================================
         * USERS
         * ============================================================
         */

        $superAdmin = User::updateOrCreate(
            ['email' => 'superadmin@example.com'],
            [
                'name' => 'Super Admin',
                'password' => Hash::make('password'),
                'role' => UserRoles::SUPER_ADMIN,
            ]
        );

        $organizationAdmin = User::updateOrCreate(
            ['email' => 'orgadmin@example.com'],
            [
                'name' => 'Organization Admin',
                'password' => Hash::make('password'),
                'role' => UserRoles::ORGANIZATION_ADMIN,
            ]
        );

        $trainingCoordinator = User::updateOrCreate(
            ['email' => 'coordinator@example.com'],
            [
                'name' => 'Training Coordinator',
                'password' => Hash::make('password'),
                'role' => UserRoles::TRAINING_COORDINATOR,
            ]
        );

        $auditor = User::updateOrCreate(
            ['email' => 'auditor@example.com'],
            [
                'name' => 'Auditor',
                'password' => Hash::make('password'),
                'role' => UserRoles::AUDITOR,
            ]
        );

        $user = User::updateOrCreate(
            ['email' => 'user@example.com'],
            [
                'name' => 'User',
                'password' => Hash::make('password'),
                'role' => UserRoles::USER,
            ]
        );

        /*
         * A coordinator account that does not belong to an organization.
         * It proves the "personal workspace" path: the account can own
         * training records while staying invisible to every tenant.
         */
        $individual = User::updateOrCreate(
            ['email' => 'individual@example.com'],
            [
                'name' => 'Individual Professional',
                'password' => Hash::make('password'),
                'role' => UserRoles::TRAINING_COORDINATOR,
            ]
        );

        $individual->forceFill(['organization_id' => null])->save();

        /*
         * ============================================================
         * ORGANIZATION
         * ============================================================
         */

        $organization = Organization::updateOrCreate(
            ['name' => 'Training Check Demo Organization'],
            [
                'registration_no' => 'TC-DEMO-001',
                'email' => 'admin@trainingcheck.test',
                'phone' => '+603-1234-5678',
                'address' => 'Kuala Lumpur, Malaysia',
                'created_by' => $organizationAdmin->id,
            ]
        );

        /*
         * Staff accounts are pinned to their organization. Without this
         * every non-global role would correctly see an empty system.
         */

        $organizationAdmin->forceFill(['organization_id' => $organization->id])->save();
        $trainingCoordinator->forceFill(['organization_id' => $organization->id])->save();

        // The self-service learner needs an organization to see the catalogue.
        $user->forceFill(['organization_id' => $organization->id])->save();

        /*
         * ============================================================
         * TRAINING
         * ============================================================
         */

        $training = Training::updateOrCreate(
            [
                'title' => 'Cybersecurity Awareness Training',
                'organization_id' => $organization->id,
            ],
            [
                'training_date' => now()->addWeeks(3)->toDateString(),
                'organization_id' => $organization->id,
                'description' => 'Annual cybersecurity awareness training for employees.',
                'start_time' => '09:00',
                'end_time' => '12:00',
                'location' => 'Training Room A',
                'trainer' => 'Security Awareness Team',
                'department' => 'Information Technology',
                'status' => 'planned',
                'capacity' => 20,
                'created_by' => $trainingCoordinator->id,
            ]
        );

        /*
         * ============================================================
         * PARTICIPANTS
         * ============================================================
         */

        $participants = [
            [
                'name' => 'Ahmad Ali',
                'email' => 'ahmad@example.com',
                'phone' => '+6012-1111111',
                'employee_id' => 'EMP001',
                'department' => 'IT',
                'position' => 'Software Engineer',
                'attendance_status' => 'present',
                'certificate_status' => 'issued',
            ],
            [
                'name' => 'Siti Aminah',
                'email' => 'siti@example.com',
                'phone' => '+6012-2222222',
                'employee_id' => 'EMP002',
                'department' => 'Finance',
                'position' => 'Finance Executive',
                'attendance_status' => 'late',
                'certificate_status' => 'issued',
            ],
            [
                'name' => 'David Tan',
                'email' => 'david@example.com',
                'phone' => '+6012-3333333',
                'employee_id' => 'EMP003',
                'department' => 'Human Resources',
                'position' => 'HR Executive',
                'attendance_status' => 'absent',
                'certificate_status' => 'pending',
            ],
            [
                'name' => 'Demo Learner',
                'email' => 'user@example.com',
                'phone' => '+6012-4444444',
                'employee_id' => 'EMP004',
                'department' => 'Operations',
                'position' => 'Operations Analyst',
                'attendance_status' => 'present',
                'certificate_status' => 'issued',
                'user_id' => $user->id,
            ],
        ];

        foreach ($participants as $participantData) {
            $pivot = [
                'attendance_status' => $participantData['attendance_status'] ?? 'registered',
                'certificate_status' => $participantData['certificate_status'] ?? 'pending',
            ];

            unset($participantData['attendance_status'], $participantData['certificate_status']);

            $participantData['organization_id'] = $organization->id;

            $participant = Participant::updateOrCreate(
                ['employee_id' => $participantData['employee_id']],
                $participantData
            );

            $training->participants()->syncWithoutDetaching([
                $participant->id => $pivot,
            ]);
        }

        /*
         * ============================================================
         * SECOND ORGANIZATION
         * ============================================================
         *
         * A second tenant proves the isolation rules: organization admins
         * and coordinators must never see these records, while super
         * admins and auditors see everything for compliance review.
         */

        $secondOrganization = Organization::updateOrCreate(
            ['name' => 'Northern Region Training Centre'],
            [
                'registration_no' => 'TC-DEMO-002',
                'email' => 'admin@northern.test',
                'phone' => '+604-9876-5432',
                'address' => 'Penang, Malaysia',
                'created_by' => $superAdmin->id,
            ]
        );

        $secondTraining = Training::updateOrCreate(
            [
                'title' => 'Emergency Response Drill',
                'organization_id' => $secondOrganization->id,
            ],
            [
                'training_date' => now()->addWeeks(6)->toDateString(),
                'description' => 'Fire drill and evacuation exercise for the northern region.',
                'start_time' => '14:00',
                'end_time' => '16:00',
                'location' => 'Penang Site - Block B',
                'trainer' => 'Safety Office',
                'department' => 'Safety',
                'status' => 'planned',
                'capacity' => 12,
                'created_by' => $superAdmin->id,
            ]
        );

        $secondParticipant = Participant::updateOrCreate(
            ['employee_id' => 'NR-001'],
            [
                'organization_id' => $secondOrganization->id,
                'name' => 'Lim Wei Ming',
                'email' => 'lim.weiming@northern.test',
                'phone' => '+6012-5555555',
                'department' => 'Safety',
                'position' => 'Safety Officer',
            ]
        );

        $secondTraining->participants()->syncWithoutDetaching([
            $secondParticipant->id => [
                'attendance_status' => 'present',
                'certificate_status' => 'not_required',
            ],
        ]);

        /*
         * ============================================================
         * OPEN SESSION FOR SELF-ENROLMENT
         * ============================================================
         *
         * A future session with no participants, so the learner account
         * can demonstrate the catalogue flow end to end.
         */

        Training::updateOrCreate(
            [
                'title' => 'Data Protection Essentials',
                'organization_id' => $organization->id,
            ],
            [
                'training_date' => now()->addWeeks(2)->toDateString(),
                'description' => 'Practical workshop on handling personal data correctly.',
                'start_time' => '10:00',
                'end_time' => '13:00',
                'location' => 'Training Room B',
                'trainer' => 'Compliance Office',
                'department' => 'Legal & Compliance',
                'status' => 'planned',
                'open_for_enrolment' => true,
                'capacity' => 3,
                'created_by' => $trainingCoordinator->id,
            ]
        );

        /*
         * ============================================================
         * PERSONAL (NO-ORGANIZATION) PROGRAMME
         * ============================================================
         *
         * Owned by the individual coordinator above. organization_id is
         * deliberately null: only the owner may see or edit this record.
         */

        $personalTraining = Training::updateOrCreate(
            [
                'title' => 'Freelance Data Protection Workshop',
                'organization_id' => null,
                'created_by' => $individual->id,
            ],
            [
                'training_date' => now()->addWeeks(4)->toDateString(),
                'description' => 'Private workshop run outside any organization account.',
                'start_time' => '09:30',
                'end_time' => '12:30',
                'location' => 'Online (Zoom)',
                'trainer' => 'Individual Professional',
                'department' => 'Data Protection',
                'status' => 'planned',
                'open_for_enrolment' => false,
                'capacity' => 8,
                'created_by' => $individual->id,
            ]
        );

        $personalParticipant = Participant::updateOrCreate(
            ['employee_id' => 'IND-001'],
            [
                'organization_id' => null,
                'name' => 'Freelance Client',
                'email' => 'client@example.com',
                'phone' => '+6012-7777777',
                'department' => 'External',
                'position' => 'Client',
            ]
        );

        $personalTraining->participants()->syncWithoutDetaching([
            $personalParticipant->id => [
                'attendance_status' => 'registered',
                'certificate_status' => 'pending',
            ],
        ]);

        /*
         * ============================================================
         * EVIDENCE
         * ============================================================
         *
         * We create a database record only if a demo evidence file
         * already exists. This prevents the seeder from depending on
         * the old LMS lesson attachment files.
         */

        $demoEvidencePath = storage_path(
            'app/private/training-evidence/demo-attendance.txt'
        );

        if (! file_exists($demoEvidencePath)) {
            if (! is_dir(dirname($demoEvidencePath))) {
                mkdir(dirname($demoEvidencePath), 0755, true);
            }

            file_put_contents(
                $demoEvidencePath,
                "Training Check Demo Attendance Evidence\n" .
                "Training: Cybersecurity Awareness Training\n" .
                "Generated by DemoSeeder\n"
            );
        }

        TrainingEvidence::updateOrCreate(
            [
                'training_id' => $training->id,
                'file_name' => 'demo-attendance.txt',
            ],
            [
                'title' => 'Training Attendance Evidence',
                'evidence_type' => 'Attendance Sheet',
                'file_path' => 'training-evidence/demo-attendance.txt',
                'file_name' => 'demo-attendance.txt',
                'file_type' => 'text/plain',
                'file_size' => filesize($demoEvidencePath),
                'uploaded_by' => $trainingCoordinator->id,
            ]
        );

        /*
         * ============================================================
         * EXTERNAL LINK
         * ============================================================
         */

        /*
         * firstOrCreate() rather than updateOrCreate(): re-running the demo
         * seeder must not reset the health status and last check of a link
         * that has already been monitored.
         */
        $externalLink = $training->externalLinks()->firstOrCreate(
            [
                'url' => 'https://laravel.com',
            ],
            [
                'title' => 'Laravel Documentation',
                'link_type' => 'Website',
                'status' => 'unknown',
                'first_seen_at' => now(),
                'created_by' => $trainingCoordinator->id,
            ]
        );

        /*
         * ============================================================
         * CALENDAR EVENT
         * ============================================================
         */

        CalendarEvent::updateOrCreate(
            [
                'training_id' => $training->id,
                'provider' => 'internal',
            ],
            [
                'calendar_integration_id' => null,
                'external_event_id' => null,
                'title' => $training->title,
                'description' => $training->description,
                'event_date' => $training->training_date,
                'start_time' => $training->start_time,
                'end_time' => $training->end_time,
                'location' => $training->location,
                'status' => 'pending',
                'synced_at' => null,
                'sync_error' => null,
            ]
        );

        /*
         * ============================================================
         * OUTPUT
         * ============================================================
         */

        $this->command?->info(
            'Training Check demo data seeded successfully.'
        );

        $this->command?->info(
            'Scoped demo: 2 organizations, 4 trainings, 5 participants '
            . '(user@example.com is linked to Demo Learner / EMP004 '
            . 'and can self-enrol in Data Protection Essentials).'
        );

        $this->command?->info(
            'Individual account: individual@example.com owns the personal '
            . 'workshop Freelance Data Protection Workshop (no organization).'
        );

        $this->command?->info(
            'Roles: Super Admin, Organization Admin, Training Coordinator, Auditor, User'
        );

        $this->command?->info(
            'All demo accounts use password: password'
        );
    }
}
