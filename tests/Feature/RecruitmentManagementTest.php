<?php

namespace Tests\Feature;

use App\Models\RecruitmentCandidate;
use App\Models\RecruitmentCommune;
use App\Models\RecruitmentDocument;
use App\Models\RecruitmentZone;
use App\Models\User;
use App\Models\WhatsAppMessage;
use App\Models\WhatsAppWebhookEvent;
use Database\Seeders\BeninGeographySeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class RecruitmentManagementTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleSeeder::class);
        $this->seed(BeninGeographySeeder::class);
    }

    protected function makeAdmin(): User
    {
        $admin = User::factory()->create([
            'role' => 'admin',
            'email_verified_at' => now(),
        ]);
        $admin->assignRole('admin');

        return $admin;
    }

    protected function makeRegularUser(): User
    {
        $user = User::factory()->create([
            'role' => 'user',
            'email_verified_at' => now(),
        ]);
        $user->assignRole('user');

        return $user;
    }

    public function test_benin_geography_seeder_loads_12_departments_and_77_communes(): void
    {
        $this->assertSame(12, RecruitmentCommune::query()->distinct()->count('department'));
        $this->assertSame(77, RecruitmentCommune::query()->count());
        $this->assertGreaterThanOrEqual(6, RecruitmentZone::query()->count());

        // Re-running is idempotent
        $this->seed(BeninGeographySeeder::class);
        $this->assertSame(77, RecruitmentCommune::query()->count());
    }

    public function test_authorization_protects_recruitment_management_module(): void
    {
        $this->get('/recruitment-management')->assertRedirect('/login');

        $regularUser = $this->makeRegularUser();
        $this->actingAs($regularUser)
            ->get('/recruitment-management')
            ->assertForbidden();

        $this->actingAs($regularUser)
            ->get('/recruitment-management/candidates')
            ->assertForbidden();

        $admin = $this->makeAdmin();
        $this->actingAs($admin)
            ->get('/recruitment-management')
            ->assertOk();
    }

    public function test_admin_can_register_candidate_with_cv_and_detect_duplicates_and_geo_flags(): void
    {
        Storage::fake('local');
        Config::set('services.recruitment.storage_disk', 'local');

        $admin = $this->makeAdmin();
        $zone = RecruitmentZone::query()->first();

        $cv = UploadedFile::fake()->create('cv_amadou.pdf', 120, 'application/pdf');

        $response = $this->actingAs($admin)->post('/recruitment-management/candidates', [
            'full_name' => 'Amadou Bello',
            'whatsapp_phone' => '+229 01 97 12 34 56',
            'email' => 'amadou@example.org',
            'gender' => 'Homme',
            'application_date' => '2026-12-26',
            'commune_residence' => 'Abomey-Calavi',
            'department' => 'Atlantique',
            'preferred_zone_id' => $zone->id,
            'education_level' => 'BAC+3 (Licence)',
            'field_of_study' => 'Sociologie',
            'has_survey_experience' => true,
            'survey_experience' => 'Collecte KoboToolbox sur les normes sociales.',
            'languages_spoken' => ['Français', 'Fon'],
            'cv_file' => $cv,
        ]);

        $candidate = RecruitmentCandidate::query()->firstOrFail();
        $response->assertRedirect(route('recruitment-management.candidates.show', $candidate));

        $this->assertStringStartsWith('CKD-', $candidate->candidate_code);
        $this->assertSame('Abomey-Calavi', $candidate->commune_residence);
        $this->assertSame('Atlantique', $candidate->department);
        $this->assertSame($zone->id, $candidate->preferred_zone_id);
        $this->assertNull($candidate->assigned_zone_id); // Kept separate from preferred zone!
        $this->assertFalse($candidate->geo_verification_needed);
        $this->assertFalse($candidate->is_flagged_duplicate);

        $doc = RecruitmentDocument::query()->where('candidate_id', $candidate->id)->firstOrFail();
        $this->assertTrue($doc->is_original);
        Storage::disk('local')->assertExists($doc->storage_path);

        // Authorized download works with nosniff header; unauthorized user gets 403
        $this->actingAs($admin)
            ->get("/recruitment-management/documents/{$doc->id}/download")
            ->assertOk()
            ->assertHeader('X-Content-Type-Options', 'nosniff');

        $this->actingAs($this->makeRegularUser())
            ->get("/recruitment-management/documents/{$doc->id}/download")
            ->assertForbidden();

        // Register a potential duplicate with unknown commune -> flagged, NOT rejected!
        $this->actingAs($admin)->post('/recruitment-management/candidates', [
            'full_name' => 'Amadou Bello Bis',
            'whatsapp_phone' => '22997123456', // legacy Benin 8-digit equivalent
            'commune_residence' => 'Village Inconnu XYZ',
            'application_status' => 'pending_review',
        ])->assertRedirect();

        $dup = RecruitmentCandidate::query()->where('full_name', 'Amadou Bello Bis')->firstOrFail();
        $this->assertTrue($dup->is_flagged_duplicate);
        $this->assertSame($candidate->id, $dup->potential_duplicate_of_id);
        $this->assertTrue($dup->geo_verification_needed);
        $this->assertNotSame('rejected', $dup->application_status);
        $this->assertFalse((bool) $dup->latestApplication->auto_rejected);
    }

    public function test_manual_review_and_zone_assignment_create_audit_trail(): void
    {
        $admin = $this->makeAdmin();
        $zone = RecruitmentZone::query()->first();

        $candidate = RecruitmentCandidate::create([
            'candidate_code' => RecruitmentCandidate::generateCandidateCode(),
            'full_name' => 'Afiavi Mensah',
            'whatsapp_phone' => '+2290166001122',
            'normalized_phone' => '2290166001122',
            'commune_residence' => 'Cotonou',
            'department' => 'Littoral',
            'application_status' => 'pending_review',
            'validation_status' => 'pending',
            'geo_verification_needed' => true,
        ]);

        $this->actingAs($admin)->post("/recruitment-management/candidates/{$candidate->id}/assign-zone", [
            'assigned_zone_id' => $zone->id,
            'mark_geo_verified' => true,
        ])->assertRedirect();

        $candidate->refresh();
        $this->assertSame($zone->id, $candidate->assigned_zone_id);
        $this->assertFalse($candidate->geo_verification_needed);

        $this->actingAs($admin)->post("/recruitment-management/candidates/{$candidate->id}/review", [
            'application_status' => 'validated',
            'validation_status' => 'verified',
            'comment' => 'Dossier complet vérifié manuellement.',
        ])->assertRedirect();

        $candidate->refresh();
        $this->assertSame('validated', $candidate->application_status);
        $this->assertSame('verified', $candidate->validation_status);
        $this->assertSame(2, $candidate->reviews()->count());
    }

    public function test_whatsapp_webhook_verification_signature_and_idempotency(): void
    {
        Config::set('services.whatsapp.verify_token', 'test-verify-token');
        Config::set('services.whatsapp.app_secret', 'test-app-secret');
        Config::set('services.whatsapp.webhook_signature_required', true);

        // Invalid verify token -> 403
        $this->get('/api/whatsapp/webhook?hub.mode=subscribe&hub.verify_token=wrong&hub.challenge=12345')
            ->assertForbidden();

        // Valid verify token -> plain text challenge 200
        $this->get('/api/whatsapp/webhook?hub.mode=subscribe&hub.verify_token=test-verify-token&hub.challenge=987654')
            ->assertOk()
            ->assertSee('987654');

        $payload = [
            'object' => 'whatsapp_business_account',
            'entry' => [[
                'id' => '12345',
                'changes' => [[
                    'field' => 'messages',
                    'value' => [
                        'messaging_product' => 'whatsapp',
                        'metadata' => ['display_phone_number' => '2290100000000', 'phone_number_id' => '111'],
                        'contacts' => [['profile' => ['name' => 'Kossi Dossou'], 'wa_id' => '2290195001122']],
                        'messages' => [[
                            'from' => '2290195001122',
                            'id' => 'wamid.UNIQUE_TEST_001',
                            'timestamp' => (string) now()->timestamp,
                            'type' => 'text',
                            'text' => ['body' => 'Bonjour, je postule comme enquêteur à Parakou.'],
                        ]],
                    ],
                ]],
            ]],
        ];

        $raw = json_encode($payload);

        // Bad signature -> 403
        $this->call('POST', '/api/whatsapp/webhook', [], [], [], [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_X_HUB_SIGNATURE_256' => 'sha256=invalidsignature',
        ], $raw)->assertForbidden();

        $validSig = 'sha256=' . hash_hmac('sha256', $raw, 'test-app-secret');

        // Valid webhook -> 200 & queued/processed
        $this->call('POST', '/api/whatsapp/webhook', [], [], [], [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_X_HUB_SIGNATURE_256' => $validSig,
        ], $raw)->assertOk()->assertJson(['status' => 'queued']);

        // Replay duplicate webhook -> 200 duplicate, no duplicate message created
        $this->call('POST', '/api/whatsapp/webhook', [], [], [], [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_X_HUB_SIGNATURE_256' => $validSig,
        ], $raw)->assertOk()->assertJson(['status' => 'duplicate']);

        $this->assertSame(1, WhatsAppWebhookEvent::query()->count());
        $this->assertSame(1, WhatsAppMessage::query()->count());

        $message = WhatsAppMessage::query()->firstOrFail();
        $this->assertSame('2290195001122', $message->sender_phone);
        $this->assertSame('pending_link', $message->processing_status);

        // Admin creates candidate from WhatsApp message
        $admin = $this->makeAdmin();
        $this->actingAs($admin)
            ->post("/recruitment-management/whatsapp/{$message->id}/create-candidate")
            ->assertRedirect();

        $message->refresh();
        $this->assertNotNull($message->candidate_id);
        $this->assertSame('processed', $message->processing_status);
        $this->assertSame('Parakou', $message->candidate->commune_residence);
        $this->assertSame('Borgou', $message->candidate->department);
    }

    public function test_excel_exports_and_settings_never_leak_secrets(): void
    {
        Config::set('services.whatsapp.app_secret', 'TOP_SECRET_SHOULD_NEVER_LEAK');
        Config::set('services.whatsapp.access_token', 'META_TOKEN_NEVER_LEAK');

        $admin = $this->makeAdmin();

        RecruitmentCandidate::create([
            'candidate_code' => RecruitmentCandidate::generateCandidateCode(),
            'full_name' => 'Sèna Houénou',
            'whatsapp_phone' => '+2290196001122',
            'commune_residence' => 'Porto-Novo',
            'department' => 'Ouémé',
            'application_status' => 'pending_review',
            'validation_status' => 'pending',
        ]);

        $this->actingAs($admin)
            ->get('/recruitment-management/reports/export/candidates')
            ->assertOk();

        $this->actingAs($admin)
            ->get('/recruitment-management/reports/export/summary')
            ->assertOk();

        $settingsResponse = $this->actingAs($admin)
            ->get('/recruitment-management/settings')
            ->assertOk();

        $content = $settingsResponse->getContent();
        $this->assertStringNotContainsString('TOP_SECRET_SHOULD_NEVER_LEAK', $content);
        $this->assertStringNotContainsString('META_TOKEN_NEVER_LEAK', $content);
    }
}
