<?php

namespace Tests\Unit\Services;

use App\Models\AnalysisCache;
use App\Models\User;
use App\Services\CacheService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class CacheServiceTest extends TestCase
{
    use RefreshDatabase;

    private CacheService $service;

    protected function setUp(): void
    {
        parent::setUp();

        $this->createAnalysisCacheTable();
        $this->service = new CacheService();
    }

    /**
     * Create the analysis_cache table for the SQLite in-memory test DB.
     */
    private function createAnalysisCacheTable(): void
    {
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
     * Test computeInputHash returns a consistent SHA256 hash for the same inputs.
     */
    public function test_compute_input_hash_returns_consistent_sha256(): void
    {
        $hash1 = $this->service->computeInputHash(
            'My CV text content',
            'abc123sha256',
            'PRODUCT_MANAGEMENT',
            'Senior Product Manager',
            'India'
        );

        $hash2 = $this->service->computeInputHash(
            'My CV text content',
            'abc123sha256',
            'PRODUCT_MANAGEMENT',
            'Senior Product Manager',
            'India'
        );

        // Same inputs produce same hash
        $this->assertEquals($hash1, $hash2);

        // Hash is 64 characters (SHA256 hex)
        $this->assertEquals(64, strlen($hash1));

        // Verify it matches the expected SHA256 computation (includes empty promptVersion)
        $expected = hash('sha256', implode('|', [
            'My CV text content',
            'abc123sha256',
            'PRODUCT_MANAGEMENT',
            'Senior Product Manager',
            'India',
            '',
        ]));
        $this->assertEquals($expected, $hash1);
    }

    /**
     * Test computeInputHash returns different hash for different inputs.
     */
    public function test_compute_input_hash_returns_different_hash_for_different_inputs(): void
    {
        $hash1 = $this->service->computeInputHash(
            'CV text A',
            'sha_a',
            'PRODUCT_MANAGEMENT',
            'PM',
            'India'
        );

        $hash2 = $this->service->computeInputHash(
            'CV text B',
            'sha_b',
            'PRODUCT_MANAGEMENT',
            'PM',
            'India'
        );

        $this->assertNotEquals($hash1, $hash2);
    }

    /**
     * Test get returns null on cache miss.
     */
    public function test_get_returns_null_on_cache_miss(): void
    {
        $user = User::factory()->create();

        $result = $this->service->get($user->id, 'nonexistent_hash_value');

        $this->assertNull($result);
    }

    /**
     * Test put stores data and get retrieves it.
     */
    public function test_put_stores_and_get_retrieves_cached_data(): void
    {
        // Arrange
        $user = User::factory()->create();
        $inputHash = hash('sha256', 'test-input');

        $data = [
            'input_hash' => $inputHash,
            'linkedin_url' => 'https://linkedin.com/in/testuser',
            'focus_area_code' => 'PRODUCT_MANAGEMENT',
            'target_role' => 'Senior PM',
            'target_country' => 'India',
            'role_readiness_index' => 72.50,
            'seniority_level' => 'Senior',
            'skill_gap_report' => ['title' => 'Gap Report', 'scores' => ['rri' => 72.5]],
            'improved_cv' => 'Improved CV content here',
            'improved_linkedin' => 'Improved LinkedIn content here',
            'tokens_used' => 3500,
            'model_version' => 'gpt-4o',
        ];

        // Act
        $cached = $this->service->put($user->id, $data);

        // Assert - put returns the cache model
        $this->assertInstanceOf(AnalysisCache::class, $cached);
        $this->assertEquals($user->id, $cached->user_id);
        $this->assertEquals($inputHash, $cached->input_hash);
        $this->assertEquals('PRODUCT_MANAGEMENT', $cached->focus_area_code);

        // Assert - get retrieves the same data
        $retrieved = $this->service->get($user->id, $inputHash);
        $this->assertNotNull($retrieved);
        $this->assertInstanceOf(AnalysisCache::class, $retrieved);
        $this->assertEquals($inputHash, $retrieved->input_hash);
        $this->assertEquals('Senior PM', $retrieved->target_role);
        $this->assertEquals('India', $retrieved->target_country);
        $this->assertEquals(3500, $retrieved->tokens_used);
        $this->assertEquals('gpt-4o', $retrieved->model_version);

        // JSON field is cast correctly
        $this->assertIsArray($retrieved->skill_gap_report);
        $this->assertEquals('Gap Report', $retrieved->skill_gap_report['title']);
    }

    /**
     * Test put uses updateOrCreate to update existing entries.
     */
    public function test_put_updates_existing_cache_entry(): void
    {
        // Arrange
        $user = User::factory()->create();
        $inputHash = hash('sha256', 'test-input');

        $initialData = [
            'input_hash' => $inputHash,
            'focus_area_code' => 'PRODUCT_MANAGEMENT',
            'target_role' => 'PM',
            'target_country' => 'India',
            'role_readiness_index' => 50.00,
            'tokens_used' => 2000,
        ];

        $updatedData = [
            'input_hash' => $inputHash,
            'focus_area_code' => 'PRODUCT_MANAGEMENT',
            'target_role' => 'PM',
            'target_country' => 'India',
            'role_readiness_index' => 75.00,
            'tokens_used' => 4000,
        ];

        // Act
        $this->service->put($user->id, $initialData);
        $this->service->put($user->id, $updatedData);

        // Assert - only one entry exists (updated, not duplicated)
        $count = AnalysisCache::where('user_id', $user->id)
            ->where('input_hash', $inputHash)
            ->count();
        $this->assertEquals(1, $count);

        $cached = $this->service->get($user->id, $inputHash);
        $this->assertEquals(4000, $cached->tokens_used);
    }

    /**
     * Test invalidate removes all cache entries for a user.
     */
    public function test_invalidate_removes_all_user_cache_entries(): void
    {
        // Arrange
        $user = User::factory()->create();
        $hash1 = hash('sha256', 'input-1');
        $hash2 = hash('sha256', 'input-2');

        $this->service->put($user->id, [
            'input_hash' => $hash1,
            'focus_area_code' => 'PRODUCT_MANAGEMENT',
            'target_role' => 'PM',
            'target_country' => 'India',
        ]);

        $this->service->put($user->id, [
            'input_hash' => $hash2,
            'focus_area_code' => 'AGILE_COACHING',
            'target_role' => 'Coach',
            'target_country' => 'US',
        ]);

        // Verify entries exist
        $this->assertNotNull($this->service->get($user->id, $hash1));
        $this->assertNotNull($this->service->get($user->id, $hash2));

        // Act
        $deletedCount = $this->service->invalidate($user->id);

        // Assert
        $this->assertEquals(2, $deletedCount);
        $this->assertNull($this->service->get($user->id, $hash1));
        $this->assertNull($this->service->get($user->id, $hash2));
    }

    /**
     * Test invalidate does not affect other users' cache entries.
     */
    public function test_invalidate_does_not_affect_other_users(): void
    {
        // Arrange
        $user1 = User::factory()->create();
        $user2 = User::factory()->create();

        $hash = hash('sha256', 'shared-input');

        $this->service->put($user1->id, [
            'input_hash' => $hash,
            'focus_area_code' => 'PRODUCT_MANAGEMENT',
            'target_role' => 'PM',
            'target_country' => 'India',
        ]);

        $this->service->put($user2->id, [
            'input_hash' => $hash,
            'focus_area_code' => 'PRODUCT_MANAGEMENT',
            'target_role' => 'PM',
            'target_country' => 'India',
        ]);

        // Act - invalidate only user1
        $this->service->invalidate($user1->id);

        // Assert
        $this->assertNull($this->service->get($user1->id, $hash));
        $this->assertNotNull($this->service->get($user2->id, $hash));
    }

    /**
     * Test invalidate returns zero when user has no cache entries.
     */
    public function test_invalidate_returns_zero_for_user_with_no_cache(): void
    {
        $user = User::factory()->create();

        $deletedCount = $this->service->invalidate($user->id);

        $this->assertEquals(0, $deletedCount);
    }
}
