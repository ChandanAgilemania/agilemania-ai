<?php

namespace Tests\Feature;

use App\Models\Evaluation;
use App\Models\User;
use App\Models\UserProfile;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Schema;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class EvaluationControllerTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->createEvaluationTables();
    }

    /**
     * Create evaluation-related tables that do not have migrations.
     * These are required for endpoint tests to run without schema errors.
     */
    private function createEvaluationTables(): void
    {
        if (!Schema::hasTable('focus_areas')) {
            Schema::create('focus_areas', function ($table) {
                $table->id();
                $table->string('code')->unique();
                $table->string('name');
                $table->boolean('is_active')->default(true);
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('dimensions')) {
            Schema::create('dimensions', function ($table) {
                $table->id();
                $table->foreignId('focus_area_id')->nullable()->constrained('focus_areas')->nullOnDelete();
                $table->string('code')->unique();
                $table->string('name');
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('documents')) {
            Schema::create('documents', function ($table) {
                $table->id();
                $table->foreignId('user_id')->constrained('users')->onDelete('cascade');
                $table->string('doc_type');
                $table->string('file_name');
                $table->string('storage_uri');
                $table->string('mime_type')->nullable();
                $table->string('sha256');
                $table->longText('text_extracted')->nullable();
                $table->timestamp('extracted_at')->nullable();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('linkedin_snapshots')) {
            Schema::create('linkedin_snapshots', function ($table) {
                $table->id();
                $table->foreignId('user_id')->constrained('users')->onDelete('cascade');
                $table->string('source')->default('MANUAL');
                $table->string('sha256');
                $table->string('headline')->nullable();
                $table->text('about')->nullable();
                $table->text('experience')->nullable();
                $table->text('skills')->nullable();
                $table->json('raw_json')->nullable();
                $table->timestamp('captured_at')->nullable();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('evaluations')) {
            Schema::create('evaluations', function ($table) {
                $table->id();
                $table->foreignId('user_id')->constrained('users')->onDelete('cascade');
                $table->string('status', 20)->default('completed');
                $table->timestamp('started_at')->nullable();
                $table->timestamp('completed_at')->nullable();
                $table->unsignedBigInteger('focus_area_id');
                $table->string('target_role')->nullable();
                $table->string('target_country')->nullable();
                $table->unsignedBigInteger('jd_cluster_id')->nullable();
                $table->unsignedBigInteger('cv_document_id')->nullable();
                $table->string('cv_sha256')->nullable();
                $table->unsignedBigInteger('linkedin_snapshot_id')->nullable();
                $table->string('linkedin_sha256')->nullable();
                $table->string('detected_level')->nullable();
                $table->string('target_level')->nullable();
                $table->decimal('rri', 5, 2)->default(0);
                $table->decimal('rri_adjusted', 5, 2)->default(0);
                $table->decimal('ats_score', 5, 2)->default(0);
                $table->decimal('evidence_score', 5, 2)->default(0);
                $table->decimal('framework_score', 5, 2)->default(0);
                $table->decimal('ai_index', 5, 2)->default(0);
                $table->decimal('market_fit', 5, 2)->default(0);
                $table->string('confidence')->default('MEDIUM');
                $table->json('candidate_fact_pack')->nullable();
                $table->json('market_benchmark')->nullable();
                $table->json('risk_flags')->nullable();
                $table->string('progress_step', 30)->nullable();
                $table->text('error_message')->nullable();
                $table->timestamps();
                $table->index('status');
            });
        }

        if (!Schema::hasTable('queue_jobs')) {
            Schema::create('queue_jobs', function ($table) {
                $table->bigIncrements('id');
                $table->string('queue')->index();
                $table->longText('payload');
                $table->unsignedTinyInteger('attempts');
                $table->unsignedInteger('reserved_at')->nullable();
                $table->unsignedInteger('available_at');
                $table->unsignedInteger('created_at');
            });
        }

        if (!Schema::hasTable('evaluation_dimensions')) {
            Schema::create('evaluation_dimensions', function ($table) {
                $table->id();
                $table->foreignId('evaluation_id')->constrained('evaluations')->onDelete('cascade');
                $table->unsignedBigInteger('dimension_id');
                $table->integer('ats_match_cv')->default(0);
                $table->integer('ats_match_li')->default(0);
                $table->integer('evidence_cv')->default(0);
                $table->integer('evidence_li')->default(0);
                $table->integer('fw_listed')->default(0);
                $table->integer('fw_applied')->default(0);
                $table->string('value_signal')->default('MEDIUM');
                $table->integer('jd_weight')->default(3);
                $table->string('required_level')->default('L3');
                $table->boolean('must_have')->default(false);
                $table->decimal('final_dimension_score', 3, 1)->default(0);
                $table->string('gap_type')->nullable();
                $table->text('rec_short')->nullable();
                $table->text('rec_near')->nullable();
                $table->text('rec_long')->nullable();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('reports')) {
            Schema::create('reports', function ($table) {
                $table->id();
                $table->foreignId('evaluation_id')->constrained('evaluations')->onDelete('cascade');
                $table->string('report_type');
                $table->json('content_json')->nullable();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('cv_variants')) {
            Schema::create('cv_variants', function ($table) {
                $table->id();
                $table->foreignId('evaluation_id')->constrained('evaluations')->onDelete('cascade');
                $table->string('variant_type');
                $table->longText('content')->nullable();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('analysis_cache')) {
            Schema::create('analysis_cache', function ($table) {
                $table->id();
                $table->foreignId('user_id')->constrained('users')->onDelete('cascade');
                $table->string('linkedin_url')->default('');
                $table->string('focus_area_code');
                $table->string('target_role');
                $table->string('target_country');
                $table->string('input_hash');
                $table->decimal('role_readiness_index', 5, 2)->nullable();
                $table->string('seniority_level')->nullable();
                $table->json('skill_gap_report')->nullable();
                $table->text('improved_cv')->nullable();
                $table->text('improved_linkedin')->nullable();
                $table->integer('tokens_used')->nullable();
                $table->string('model_version')->nullable();
                $table->timestamps();

                $table->unique(['user_id', 'input_hash']);
            });
        }
    }

    /**
     * Test POST /api/v1/evaluate requires authentication.
     */
    public function test_evaluate_requires_authentication(): void
    {
        $response = $this->postJson('/api/v1/evaluate');

        $response->assertStatus(401);
    }

    /**
     * Test POST /api/v1/evaluate returns 422 when user profile is not confirmed.
     */
    public function test_evaluate_returns_422_when_profile_not_confirmed(): void
    {
        // Arrange - user with unconfirmed profile
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        // Create a profile with 'parsed' status (not 'confirmed')
        UserProfile::create([
            'user_id' => $user->id,
            'focus_area' => 'PRODUCT_MANAGEMENT',
            'target_role' => 'Senior PM',
            'location' => 'India',
            'status' => 'parsed',
        ]);

        // Act
        $response = $this->postJson('/api/v1/evaluate');

        // Assert
        $response->assertStatus(422)
            ->assertJson([
                'message' => 'Please complete and confirm your profile before running an evaluation.',
            ]);
    }

    /**
     * Test POST /api/v1/evaluate returns 422 when user has no profile at all.
     */
    public function test_evaluate_returns_422_when_no_profile_exists(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $response = $this->postJson('/api/v1/evaluate');

        $response->assertStatus(422)
            ->assertJson([
                'message' => 'Please complete and confirm your profile before running an evaluation.',
            ]);
    }

    /**
     * Test GET /api/v1/evaluation/status returns has_evaluation: false for new user.
     */
    public function test_evaluation_status_returns_false_for_new_user(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $response = $this->getJson('/api/v1/evaluation/status');

        $response->assertStatus(200)
            ->assertJson([
                'has_evaluation' => false,
                'evaluation_id' => null,
                'summary' => null,
                'created_at' => null,
            ]);
    }

    /**
     * Test GET /api/v1/evaluation/status requires authentication.
     */
    public function test_evaluation_status_requires_authentication(): void
    {
        $response = $this->getJson('/api/v1/evaluation/status');

        $response->assertStatus(401);
    }

    /**
     * Test POST /api/v1/report/download requires authentication.
     */
    public function test_report_download_requires_authentication(): void
    {
        $response = $this->postJson('/api/v1/report/download');

        $response->assertStatus(401);
    }

    /**
     * Test POST /api/v1/report/download returns 403 when missing evaluation_id.
     *
     * The DownloadReportRequest::authorize() returns false when no evaluation_id is provided,
     * resulting in a 403 Forbidden before validation rules are checked.
     */
    public function test_report_download_returns_403_when_missing_evaluation_id(): void
    {
        $user = User::factory()->create(['credits' => 5]);
        Sanctum::actingAs($user);

        $response = $this->postJson('/api/v1/report/download', []);

        $response->assertStatus(403);
    }

    /**
     * Test POST /api/v1/report/download validates report_type enum when evaluation exists.
     *
     * An evaluation owned by the user must exist so authorize() passes, allowing
     * validation rules to run and reject the invalid report_type.
     */
    public function test_report_download_validates_report_type_enum(): void
    {
        $user = User::factory()->create(['credits' => 5]);
        Sanctum::actingAs($user);

        // Create a focus area and evaluation owned by this user so authorize() passes
        $focusArea = \App\Models\FocusArea::create([
            'code' => 'PRODUCT_MANAGEMENT',
            'name' => 'Product Management',
            'is_active' => true,
        ]);

        $evaluation = \App\Models\Evaluation::create([
            'user_id' => $user->id,
            'focus_area_id' => $focusArea->id,
            'target_role' => 'Senior PM',
            'target_country' => 'India',
            'rri' => 72.50,
        ]);

        $response = $this->postJson('/api/v1/report/download', [
            'evaluation_id' => $evaluation->id,
            'report_type' => 'INVALID_TYPE',
        ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['report_type']);
    }

    /**
     * Test POST /api/v1/report/download returns 403 for non-existent evaluation_id.
     *
     * When the evaluation_id refers to a non-existent evaluation, authorize() returns false
     * resulting in 403 Forbidden before validation rules are checked.
     */
    public function test_report_download_returns_403_for_nonexistent_evaluation(): void
    {
        $user = User::factory()->create(['credits' => 5]);
        Sanctum::actingAs($user);

        $response = $this->postJson('/api/v1/report/download', [
            'evaluation_id' => 99999,
            'report_type' => 'SKILL_GAP',
        ]);

        $response->assertStatus(403);
    }

    /**
     * Test POST /api/v1/report/download returns 403 when user has no credits.
     */
    public function test_report_download_returns_403_when_no_credits(): void
    {
        $user = User::factory()->create(['credits' => 0]);
        Sanctum::actingAs($user);

        $response = $this->postJson('/api/v1/report/download', [
            'evaluation_id' => 1,
            'report_type' => 'SKILL_GAP',
        ]);

        // The credits middleware returns 403 before validation
        $response->assertStatus(403)
            ->assertJson([
                'message' => 'Insufficient credits.',
            ]);
    }

    /**
     * Test POST /api/v1/evaluate with pending profile status is rejected.
     */
    public function test_evaluate_returns_422_when_profile_status_is_pending(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        UserProfile::create([
            'user_id' => $user->id,
            'focus_area' => 'SCRUM_MASTER',
            'target_role' => 'Scrum Master',
            'location' => 'US',
            'status' => 'pending',
        ]);

        $response = $this->postJson('/api/v1/evaluate');

        $response->assertStatus(422)
            ->assertJson([
                'message' => 'Please complete and confirm your profile before running an evaluation.',
            ]);
    }

    /**
     * Test POST /api/v1/evaluate returns 409 when evaluation is already running.
     */
    public function test_evaluate_returns_409_when_evaluation_already_running(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        UserProfile::create([
            'user_id' => $user->id,
            'focus_area' => 'PRODUCT_MANAGEMENT',
            'target_role' => 'Senior PM',
            'location' => 'India',
            'status' => 'confirmed',
        ]);

        $focusArea = \App\Models\FocusArea::create([
            'code' => 'PRODUCT_MANAGEMENT',
            'name' => 'Product Management',
            'is_active' => true,
        ]);

        // Create a running evaluation
        $evaluation = Evaluation::create([
            'user_id' => $user->id,
            'focus_area_id' => $focusArea->id,
            'status' => Evaluation::STATUS_RUNNING,
            'progress_step' => 'ai_evaluation',
            'started_at' => now(),
            'cv_sha256' => hash('sha256', ''),
            'linkedin_sha256' => hash('sha256', ''),
        ]);

        $response = $this->postJson('/api/v1/evaluate');

        $response->assertStatus(409)
            ->assertJson([
                'message' => 'Evaluation already in progress.',
                'evaluation_id' => $evaluation->id,
                'status' => 'running',
                'progress_step' => 'ai_evaluation',
            ]);
    }

    /**
     * Test GET /api/v1/evaluation/status returns progress for running evaluation.
     */
    public function test_evaluation_status_returns_progress_for_running_evaluation(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $focusArea = \App\Models\FocusArea::create([
            'code' => 'PRODUCT_MANAGEMENT',
            'name' => 'Product Management',
            'is_active' => true,
        ]);

        Evaluation::create([
            'user_id' => $user->id,
            'focus_area_id' => $focusArea->id,
            'status' => Evaluation::STATUS_RUNNING,
            'progress_step' => 'generating_report',
            'started_at' => now(),
            'cv_sha256' => hash('sha256', ''),
            'linkedin_sha256' => hash('sha256', ''),
        ]);

        $response = $this->getJson('/api/v1/evaluation/status');

        $response->assertStatus(200)
            ->assertJson([
                'has_evaluation' => true,
                'status' => 'running',
                'progress_step' => 'generating_report',
                'summary' => null,
            ]);
    }

    /**
     * Test GET /api/v1/evaluation/status returns full summary for completed evaluation.
     */
    public function test_evaluation_status_returns_summary_for_completed_evaluation(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $focusArea = \App\Models\FocusArea::create([
            'code' => 'PRODUCT_MANAGEMENT',
            'name' => 'Product Management',
            'is_active' => true,
        ]);

        Evaluation::create([
            'user_id' => $user->id,
            'focus_area_id' => $focusArea->id,
            'status' => Evaluation::STATUS_COMPLETED,
            'progress_step' => 'completed',
            'started_at' => now(),
            'completed_at' => now(),
            'rri' => 72.50,
            'ats_score' => 68.00,
            'ai_index' => 55.00,
            'market_fit' => 62.00,
            'confidence' => 'MEDIUM',
            'cv_sha256' => hash('sha256', ''),
            'linkedin_sha256' => hash('sha256', ''),
        ]);

        $response = $this->getJson('/api/v1/evaluation/status');

        $response->assertStatus(200)
            ->assertJson([
                'has_evaluation' => true,
                'status' => 'completed',
                'progress_step' => 'completed',
            ])
            ->assertJsonStructure([
                'summary' => ['rri', 'ats_score', 'ai_index', 'market_fit', 'confidence'],
            ]);
    }

    /**
     * Test GET /api/v1/evaluation/{id}/results returns 404 for non-existent evaluation.
     */
    public function test_evaluation_results_returns_404_for_nonexistent(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $response = $this->getJson('/api/v1/evaluation/99999/results');

        $response->assertStatus(404)
            ->assertJson([
                'message' => 'Evaluation not found or not completed.',
            ]);
    }

    /**
     * Test GET /api/v1/evaluation/{id}/results requires authentication.
     */
    public function test_evaluation_results_requires_authentication(): void
    {
        $response = $this->getJson('/api/v1/evaluation/1/results');

        $response->assertStatus(401);
    }
}
