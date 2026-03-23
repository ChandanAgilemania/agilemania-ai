<?php

namespace Tests\Unit\Services;

use App\Models\Dimension;
use App\Models\EvidenceRubric;
use App\Models\FocusArea;
use App\Models\FocusAreaDimension;
use App\Models\JdCluster;
use App\Models\JdDimensionWeight;
use App\Models\RiskLayerRule;
use App\Services\IntelligenceLoaderService;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class IntelligenceLoaderServiceTest extends TestCase
{
    use RefreshDatabase;

    private IntelligenceLoaderService $service;

    protected function setUp(): void
    {
        parent::setUp();

        $this->createEvaluationTables();
        $this->service = new IntelligenceLoaderService();
    }

    /**
     * Create the evaluation engine tables required for testing.
     * These tables do not have migrations yet, so we define them here for the SQLite in-memory DB.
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

        if (!Schema::hasTable('focus_area_dimensions')) {
            Schema::create('focus_area_dimensions', function ($table) {
                $table->id();
                $table->foreignId('focus_area_id')->constrained('focus_areas')->onDelete('cascade');
                $table->foreignId('dimension_id')->constrained('dimensions')->onDelete('cascade');
                $table->string('ats_skills_area')->nullable();
                $table->text('value_text')->nullable();
                $table->text('evidence_expected')->nullable();
                $table->text('frameworks')->nullable();
                $table->integer('ats_weight')->default(0);
                $table->integer('capability_weight')->default(0);
                $table->integer('ai_relevance_weight')->default(0);
                $table->string('seniority_signal')->nullable();
                $table->boolean('must_have')->default(false);
                $table->string('industry_sensitivity')->nullable();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('evidence_rubric')) {
            Schema::create('evidence_rubric', function ($table) {
                $table->id();
                $table->foreignId('focus_area_id')->constrained('focus_areas')->onDelete('cascade');
                $table->unsignedBigInteger('dimension_id');
                $table->text('level0_absent')->nullable();
                $table->text('level1_keyword_only')->nullable();
                $table->text('level2_responsibility')->nullable();
                $table->text('level3_outcome_metric')->nullable();
                $table->text('level4_ownership_tradeoff_metric')->nullable();
                $table->string('seniority_band_hint')->nullable();
                $table->text('scoring_notes')->nullable();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('risk_layer_rules')) {
            Schema::create('risk_layer_rules', function ($table) {
                $table->id();
                $table->string('risk_type');
                $table->text('trigger_condition');
                $table->integer('severity')->default(1);
                $table->text('detection_hint')->nullable();
                $table->string('recommendation_type')->nullable();
                $table->text('notes')->nullable();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('jd_clusters')) {
            Schema::create('jd_clusters', function ($table) {
                $table->id();
                $table->date('run_week');
                $table->foreignId('focus_area_id')->constrained('focus_areas')->onDelete('cascade');
                $table->string('country');
                $table->integer('job_count')->default(0);
                $table->json('top_keywords')->nullable();
                $table->json('industries')->nullable();
                $table->json('company_type_mix')->nullable();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('jd_dimension_weights')) {
            Schema::create('jd_dimension_weights', function ($table) {
                $table->id();
                $table->foreignId('jd_cluster_id')->constrained('jd_clusters')->onDelete('cascade');
                $table->foreignId('dimension_id')->constrained('dimensions')->onDelete('cascade');
                $table->integer('jd_weight')->default(0);
                $table->string('required_level')->nullable();
                $table->boolean('must_have')->default(false);
                $table->decimal('frequency_score', 5, 2)->default(0);
                $table->timestamps();
            });
        }
    }

    /**
     * Test loadForFocusArea returns correct data structure for a valid focus area code.
     */
    public function test_load_for_focus_area_returns_correct_data_for_valid_code(): void
    {
        // Arrange
        $focusArea = FocusArea::create([
            'code' => 'PRODUCT_MANAGEMENT',
            'name' => 'Product Management',
            'is_active' => true,
        ]);

        $dimension = Dimension::create([
            'code' => 'PRO-D01',
            'name' => 'Product Strategy',
        ]);

        FocusAreaDimension::create([
            'focus_area_id' => $focusArea->id,
            'dimension_id' => $dimension->id,
            'ats_skills_area' => 'Product Strategy',
            'value_text' => 'Strategic product thinking',
            'evidence_expected' => 'Product roadmap ownership',
            'frameworks' => 'Lean, Design Thinking',
            'ats_weight' => 8,
            'capability_weight' => 9,
            'ai_relevance_weight' => 7,
            'seniority_signal' => 'Senior',
            'must_have' => true,
            'industry_sensitivity' => 'LOW',
        ]);

        EvidenceRubric::create([
            'focus_area_id' => $focusArea->id,
            'dimension_id' => $dimension->id,
            'level0_absent' => 'No mention of product strategy',
            'level1_keyword_only' => 'Mentions product strategy keyword',
            'level2_responsibility' => 'Owned product roadmap',
            'level3_outcome_metric' => 'Improved product KPIs by X%',
            'level4_ownership_tradeoff_metric' => 'Led strategic pivots with tradeoff analysis',
            'seniority_band_hint' => 'Senior+',
            'scoring_notes' => 'Look for outcome metrics',
        ]);

        RiskLayerRule::create([
            'risk_type' => 'career_gap',
            'trigger_condition' => 'Gap > 12 months with no explanation',
            'severity' => 3,
            'detection_hint' => 'Look for unexplained timeline gaps',
            'recommendation_type' => 'COACHING',
        ]);

        // Act
        $result = $this->service->loadForFocusArea('PRODUCT_MANAGEMENT');

        // Assert
        $this->assertIsArray($result);
        $this->assertArrayHasKey('focus_area', $result);
        $this->assertArrayHasKey('dimension_matrix', $result);
        $this->assertArrayHasKey('evidence_rubric', $result);
        $this->assertArrayHasKey('risk_rules', $result);
        $this->assertArrayHasKey('jd_weights', $result);
        $this->assertArrayHasKey('jd_cluster', $result);

        $this->assertInstanceOf(FocusArea::class, $result['focus_area']);
        $this->assertEquals('PRODUCT_MANAGEMENT', $result['focus_area']->code);

        $this->assertInstanceOf(Collection::class, $result['dimension_matrix']);
        $this->assertCount(1, $result['dimension_matrix']);

        $this->assertInstanceOf(Collection::class, $result['evidence_rubric']);
        $this->assertCount(1, $result['evidence_rubric']);

        $this->assertInstanceOf(Collection::class, $result['risk_rules']);
        $this->assertCount(1, $result['risk_rules']);

        // No country provided, so jd_weights should be empty
        $this->assertInstanceOf(Collection::class, $result['jd_weights']);
        $this->assertCount(0, $result['jd_weights']);
        $this->assertNull($result['jd_cluster']);
    }

    /**
     * Test loadForFocusArea throws ModelNotFoundException for invalid focus area code.
     */
    public function test_load_for_focus_area_throws_exception_for_invalid_code(): void
    {
        $this->expectException(ModelNotFoundException::class);

        $this->service->loadForFocusArea('NONEXISTENT_FOCUS_AREA');
    }

    /**
     * Test getDimensionMatrix returns correct structure with mapped fields.
     */
    public function test_get_dimension_matrix_returns_correct_structure(): void
    {
        // Arrange
        $focusArea = FocusArea::create([
            'code' => 'AGILE_COACHING',
            'name' => 'Agile Coaching',
            'is_active' => true,
        ]);

        $dimension1 = Dimension::create([
            'code' => 'AGI-D01',
            'name' => 'Agile Fundamentals',
        ]);

        $dimension2 = Dimension::create([
            'code' => 'AGI-D02',
            'name' => 'Facilitation Skills',
        ]);

        FocusAreaDimension::create([
            'focus_area_id' => $focusArea->id,
            'dimension_id' => $dimension1->id,
            'ats_skills_area' => 'Agile Fundamentals',
            'value_text' => 'Deep agile knowledge',
            'evidence_expected' => 'Scrum certifications',
            'frameworks' => 'Scrum, Kanban',
            'ats_weight' => 9,
            'capability_weight' => 10,
            'ai_relevance_weight' => 5,
            'seniority_signal' => 'Mid',
            'must_have' => true,
            'industry_sensitivity' => 'MEDIUM',
        ]);

        FocusAreaDimension::create([
            'focus_area_id' => $focusArea->id,
            'dimension_id' => $dimension2->id,
            'ats_skills_area' => 'Facilitation',
            'value_text' => 'Workshop facilitation',
            'evidence_expected' => 'Led retrospectives',
            'frameworks' => 'SAFe, LeSS',
            'ats_weight' => 7,
            'capability_weight' => 8,
            'ai_relevance_weight' => 3,
            'seniority_signal' => 'Senior',
            'must_have' => false,
            'industry_sensitivity' => 'LOW',
        ]);

        // Act
        $matrix = $this->service->getDimensionMatrix($focusArea->id);

        // Assert
        $this->assertInstanceOf(Collection::class, $matrix);
        $this->assertCount(2, $matrix);

        $firstRow = $matrix->first();
        $this->assertArrayHasKey('dimension_id', $firstRow);
        $this->assertArrayHasKey('dimension_code', $firstRow);
        $this->assertArrayHasKey('dimension_name', $firstRow);
        $this->assertArrayHasKey('ats_skills_area', $firstRow);
        $this->assertArrayHasKey('value_text', $firstRow);
        $this->assertArrayHasKey('evidence_expected', $firstRow);
        $this->assertArrayHasKey('frameworks', $firstRow);
        $this->assertArrayHasKey('ats_weight', $firstRow);
        $this->assertArrayHasKey('capability_weight', $firstRow);
        $this->assertArrayHasKey('ai_relevance_weight', $firstRow);
        $this->assertArrayHasKey('seniority_signal', $firstRow);
        $this->assertArrayHasKey('must_have', $firstRow);
        $this->assertArrayHasKey('industry_sensitivity', $firstRow);

        $this->assertEquals('AGI-D01', $firstRow['dimension_code']);
        $this->assertEquals('Agile Fundamentals', $firstRow['dimension_name']);
        $this->assertEquals(9, $firstRow['ats_weight']);
        $this->assertTrue($firstRow['must_have']);
    }

    /**
     * Test getDimensionMatrix returns empty collection when no dimensions exist for focus area.
     */
    public function test_get_dimension_matrix_returns_empty_for_focus_area_with_no_dimensions(): void
    {
        $focusArea = FocusArea::create([
            'code' => 'EMPTY_AREA',
            'name' => 'Empty Area',
            'is_active' => true,
        ]);

        $matrix = $this->service->getDimensionMatrix($focusArea->id);

        $this->assertInstanceOf(Collection::class, $matrix);
        $this->assertCount(0, $matrix);
    }

    /**
     * Test getRiskRules returns a collection with correct structure.
     */
    public function test_get_risk_rules_returns_collection(): void
    {
        // Arrange
        RiskLayerRule::create([
            'risk_type' => 'career_gap',
            'trigger_condition' => 'Gap > 12 months',
            'severity' => 3,
            'detection_hint' => 'Check timeline',
            'recommendation_type' => 'COACHING',
        ]);

        RiskLayerRule::create([
            'risk_type' => 'skill_mismatch',
            'trigger_condition' => 'No core skills detected',
            'severity' => 5,
            'detection_hint' => 'Check skill keywords',
            'recommendation_type' => 'TRAINING',
        ]);

        // Act
        $rules = $this->service->getRiskRules();

        // Assert
        $this->assertInstanceOf(Collection::class, $rules);
        $this->assertCount(2, $rules);

        $firstRule = $rules->first();
        $this->assertArrayHasKey('risk_type', $firstRule);
        $this->assertArrayHasKey('trigger_condition', $firstRule);
        $this->assertArrayHasKey('severity', $firstRule);
        $this->assertArrayHasKey('detection_hint', $firstRule);
        $this->assertArrayHasKey('recommendation_type', $firstRule);

        $this->assertEquals('career_gap', $firstRule['risk_type']);
        $this->assertEquals(3, $firstRule['severity']);
    }

    /**
     * Test getRiskRules returns empty collection when no rules exist.
     */
    public function test_get_risk_rules_returns_empty_when_no_rules_exist(): void
    {
        $rules = $this->service->getRiskRules();

        $this->assertInstanceOf(Collection::class, $rules);
        $this->assertCount(0, $rules);
    }

    /**
     * Test getJdWeights returns empty collection when no country is provided.
     */
    public function test_get_jd_weights_returns_empty_when_no_country_provided(): void
    {
        $focusArea = FocusArea::create([
            'code' => 'PRODUCT_MANAGEMENT',
            'name' => 'Product Management',
            'is_active' => true,
        ]);

        [$weights, $cluster] = $this->service->getJdWeights($focusArea->id, null);

        $this->assertInstanceOf(Collection::class, $weights);
        $this->assertCount(0, $weights);
        $this->assertNull($cluster);
    }

    /**
     * Test getJdWeights returns empty collection when no cluster found for focus area and country.
     */
    public function test_get_jd_weights_returns_empty_when_no_cluster_found(): void
    {
        $focusArea = FocusArea::create([
            'code' => 'SCRUM_MASTER',
            'name' => 'Scrum Master',
            'is_active' => true,
        ]);

        [$weights, $cluster] = $this->service->getJdWeights($focusArea->id, 'India');

        $this->assertInstanceOf(Collection::class, $weights);
        $this->assertCount(0, $weights);
        $this->assertNull($cluster);
    }

    /**
     * Test getJdWeights returns weights when a matching cluster exists.
     */
    public function test_get_jd_weights_returns_weights_for_matching_cluster(): void
    {
        // Arrange
        $focusArea = FocusArea::create([
            'code' => 'PRODUCT_MANAGEMENT',
            'name' => 'Product Management',
            'is_active' => true,
        ]);

        $dimension = Dimension::create([
            'code' => 'PRO-D01',
            'name' => 'Product Strategy',
        ]);

        $jdCluster = JdCluster::create([
            'run_week' => '2026-02-17',
            'focus_area_id' => $focusArea->id,
            'country' => 'India',
            'job_count' => 150,
            'top_keywords' => ['product', 'strategy'],
            'industries' => ['Technology'],
            'company_type_mix' => ['Startup' => 60, 'Enterprise' => 40],
        ]);

        JdDimensionWeight::create([
            'jd_cluster_id' => $jdCluster->id,
            'dimension_id' => $dimension->id,
            'jd_weight' => 8,
            'required_level' => 'L3',
            'must_have' => true,
            'frequency_score' => 0.85,
        ]);

        // Act
        [$weights, $returnedCluster] = $this->service->getJdWeights($focusArea->id, 'India');

        // Assert
        $this->assertInstanceOf(Collection::class, $weights);
        $this->assertCount(1, $weights);
        $this->assertNotNull($returnedCluster);
        $this->assertEquals($jdCluster->id, $returnedCluster->id);

        $firstWeight = $weights->first();
        $this->assertArrayHasKey('dimension_id', $firstWeight);
        $this->assertArrayHasKey('dimension_code', $firstWeight);
        $this->assertArrayHasKey('jd_weight', $firstWeight);
        $this->assertArrayHasKey('required_level', $firstWeight);
        $this->assertArrayHasKey('must_have', $firstWeight);
        $this->assertArrayHasKey('frequency_score', $firstWeight);

        $this->assertEquals('PRO-D01', $firstWeight['dimension_code']);
        $this->assertEquals(8, $firstWeight['jd_weight']);
        $this->assertTrue($firstWeight['must_have']);
    }

    /**
     * Test getJdWeights uses the latest cluster by run_week when multiple clusters exist.
     */
    public function test_get_jd_weights_uses_latest_cluster_by_run_week(): void
    {
        // Arrange
        $focusArea = FocusArea::create([
            'code' => 'PRODUCT_MANAGEMENT',
            'name' => 'Product Management',
            'is_active' => true,
        ]);

        $dimension = Dimension::create([
            'code' => 'PRO-D01',
            'name' => 'Product Strategy',
        ]);

        $olderCluster = JdCluster::create([
            'run_week' => '2026-01-06',
            'focus_area_id' => $focusArea->id,
            'country' => 'India',
            'job_count' => 100,
        ]);

        $newerCluster = JdCluster::create([
            'run_week' => '2026-02-17',
            'focus_area_id' => $focusArea->id,
            'country' => 'India',
            'job_count' => 200,
        ]);

        JdDimensionWeight::create([
            'jd_cluster_id' => $olderCluster->id,
            'dimension_id' => $dimension->id,
            'jd_weight' => 5,
            'required_level' => 'L2',
            'must_have' => false,
            'frequency_score' => 0.50,
        ]);

        JdDimensionWeight::create([
            'jd_cluster_id' => $newerCluster->id,
            'dimension_id' => $dimension->id,
            'jd_weight' => 9,
            'required_level' => 'L4',
            'must_have' => true,
            'frequency_score' => 0.95,
        ]);

        // Act
        [$weights, $returnedCluster] = $this->service->getJdWeights($focusArea->id, 'India');

        // Assert - should pick the newer cluster
        $this->assertEquals($newerCluster->id, $returnedCluster->id);
        $this->assertEquals(9, $weights->first()['jd_weight']);
    }

    /**
     * Test loadForFocusArea with country returns JD weights and cluster.
     */
    public function test_load_for_focus_area_with_country_returns_jd_data(): void
    {
        // Arrange
        $focusArea = FocusArea::create([
            'code' => 'PRODUCT_MANAGEMENT',
            'name' => 'Product Management',
            'is_active' => true,
        ]);

        $dimension = Dimension::create([
            'code' => 'PRO-D01',
            'name' => 'Product Strategy',
        ]);

        FocusAreaDimension::create([
            'focus_area_id' => $focusArea->id,
            'dimension_id' => $dimension->id,
            'ats_skills_area' => 'Product Strategy',
            'ats_weight' => 8,
            'capability_weight' => 9,
            'ai_relevance_weight' => 7,
            'must_have' => true,
        ]);

        $jdCluster = JdCluster::create([
            'run_week' => '2026-02-17',
            'focus_area_id' => $focusArea->id,
            'country' => 'United States',
            'job_count' => 500,
        ]);

        JdDimensionWeight::create([
            'jd_cluster_id' => $jdCluster->id,
            'dimension_id' => $dimension->id,
            'jd_weight' => 10,
            'required_level' => 'L4',
            'must_have' => true,
            'frequency_score' => 0.92,
        ]);

        // Act
        $result = $this->service->loadForFocusArea('PRODUCT_MANAGEMENT', 'United States');

        // Assert
        $this->assertNotNull($result['jd_cluster']);
        $this->assertEquals($jdCluster->id, $result['jd_cluster']->id);
        $this->assertCount(1, $result['jd_weights']);
        $this->assertEquals(10, $result['jd_weights']->first()['jd_weight']);
    }
}
