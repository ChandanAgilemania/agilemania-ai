<?php

namespace Tests\Unit\Services;

use App\Models\FocusAreaDimensionAliasMap;
use App\Models\RecommendationCatalog;
use App\Services\RecommendationResolverService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class RecommendationResolverServiceTest extends TestCase
{
    use RefreshDatabase;

    private RecommendationResolverService $service;

    protected function setUp(): void
    {
        parent::setUp();

        $this->createRequiredTables();
        $this->service = new RecommendationResolverService();
    }

    /**
     * Create the tables required for recommendation resolution testing.
     */
    private function createRequiredTables(): void
    {
        if (!Schema::hasTable('focus_area_dimension_alias_map')) {
            Schema::create('focus_area_dimension_alias_map', function ($table) {
                $table->id();
                $table->string('focus_area_code');
                $table->string('dimension_alias');
                $table->string('dimension_code');
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('recommendation_catalog')) {
            Schema::create('recommendation_catalog', function ($table) {
                $table->id();
                $table->string('focus_area_code');
                $table->string('dimension_alias');
                $table->string('gap_type');
                $table->text('short_term_fix')->nullable();
                $table->text('near_term_plan')->nullable();
                $table->text('long_term_proof_builder')->nullable();
                $table->text('suggested_certifications')->nullable();
                $table->text('agilemania_mapping')->nullable();
                $table->text('mentoring_option')->nullable();
                $table->text('content_portfolio_idea')->nullable();
                $table->text('notes')->nullable();
                $table->timestamps();
            });
        }
    }

    /**
     * Insert standard alias map entries for PRODUCT_MANAGEMENT focus area.
     */
    private function seedAliasMap(): void
    {
        FocusAreaDimensionAliasMap::create([
            'focus_area_code' => 'PRODUCT_MANAGEMENT',
            'dimension_alias' => 'PM-D01',
            'dimension_code' => 'PRO-D01',
        ]);

        FocusAreaDimensionAliasMap::create([
            'focus_area_code' => 'PRODUCT_MANAGEMENT',
            'dimension_alias' => 'PM-D06',
            'dimension_code' => 'PRO-D06',
        ]);

        FocusAreaDimensionAliasMap::create([
            'focus_area_code' => 'PRODUCT_MANAGEMENT',
            'dimension_alias' => 'PM-D12',
            'dimension_code' => 'PRO-D12',
        ]);
    }

    /**
     * Test suffix-based alias mapping correctly maps PRO-D06 to PM-D06.
     */
    public function test_suffix_based_alias_mapping_maps_correctly(): void
    {
        // Arrange
        $this->seedAliasMap();

        RecommendationCatalog::create([
            'focus_area_code' => 'PRODUCT_MANAGEMENT',
            'dimension_alias' => 'PM-D06',
            'gap_type' => 'Missing',
            'short_term_fix' => 'Take an introductory course on data analytics',
            'near_term_plan' => 'Build a portfolio project using data tools',
            'long_term_proof_builder' => 'Lead data-driven product decisions',
            'suggested_certifications' => 'Google Data Analytics Certificate',
            'agilemania_mapping' => 'Product Analytics Workshop',
            'mentoring_option' => '1:1 coaching with data product manager',
            'content_portfolio_idea' => 'Write a case study on data-driven feature prioritization',
        ]);

        // Act - PRO-D06 should map to PM-D06 via suffix extraction
        $result = $this->service->resolve('PRODUCT_MANAGEMENT', [
            ['dimension_code' => 'PRO-D06', 'gap_type' => 'Missing'],
        ]);

        // Assert
        $this->assertCount(1, $result);
        $this->assertEquals('PRO-D06', $result[0]['dimension_code']);
        $this->assertEquals('PM-D06', $result[0]['dimension_alias']);
        $this->assertEquals('Missing', $result[0]['gap_type']);
        $this->assertEquals('Take an introductory course on data analytics', $result[0]['short_term_fix']);
    }

    /**
     * Test resolving recommendations for multiple gaps.
     */
    public function test_resolve_returns_recommendations_for_multiple_gaps(): void
    {
        // Arrange
        $this->seedAliasMap();

        RecommendationCatalog::create([
            'focus_area_code' => 'PRODUCT_MANAGEMENT',
            'dimension_alias' => 'PM-D01',
            'gap_type' => 'Weak evidence',
            'short_term_fix' => 'Add quantifiable metrics to resume',
            'near_term_plan' => 'Lead a strategy workshop',
            'long_term_proof_builder' => 'Publish strategy case studies',
            'suggested_certifications' => 'PSPO',
            'agilemania_mapping' => 'Strategy Bootcamp',
            'mentoring_option' => 'Strategy mentoring sessions',
            'content_portfolio_idea' => 'Strategy blog series',
        ]);

        RecommendationCatalog::create([
            'focus_area_code' => 'PRODUCT_MANAGEMENT',
            'dimension_alias' => 'PM-D06',
            'gap_type' => 'Missing',
            'short_term_fix' => 'Start with data fundamentals',
            'near_term_plan' => 'Apply data skills at work',
            'long_term_proof_builder' => 'Own data product initiatives',
            'suggested_certifications' => 'Data Analytics Cert',
            'agilemania_mapping' => 'Data Workshop',
            'mentoring_option' => 'Data mentoring',
            'content_portfolio_idea' => 'Data case study',
        ]);

        // Act
        $result = $this->service->resolve('PRODUCT_MANAGEMENT', [
            ['dimension_code' => 'PRO-D01', 'gap_type' => 'Weak evidence'],
            ['dimension_code' => 'PRO-D06', 'gap_type' => 'Missing'],
        ]);

        // Assert
        $this->assertCount(2, $result);
        $this->assertEquals('PM-D01', $result[0]['dimension_alias']);
        $this->assertEquals('PM-D06', $result[1]['dimension_alias']);
    }

    /**
     * Test empty gaps array returns empty result.
     */
    public function test_empty_gaps_returns_empty_array(): void
    {
        $result = $this->service->resolve('PRODUCT_MANAGEMENT', []);

        $this->assertIsArray($result);
        $this->assertCount(0, $result);
    }

    /**
     * Test missing recommendation for a gap returns gracefully without that entry.
     */
    public function test_missing_recommendation_returns_gracefully(): void
    {
        // Arrange
        $this->seedAliasMap();

        // Only create recommendation for PM-D01, not for PM-D06
        RecommendationCatalog::create([
            'focus_area_code' => 'PRODUCT_MANAGEMENT',
            'dimension_alias' => 'PM-D01',
            'gap_type' => 'Missing',
            'short_term_fix' => 'Quick fix for D01',
            'near_term_plan' => 'Near term for D01',
            'long_term_proof_builder' => 'Long term for D01',
        ]);

        // Act - request both, but PM-D06 has no recommendation
        $result = $this->service->resolve('PRODUCT_MANAGEMENT', [
            ['dimension_code' => 'PRO-D01', 'gap_type' => 'Missing'],
            ['dimension_code' => 'PRO-D06', 'gap_type' => 'Missing'],
        ]);

        // Assert - only one recommendation found (PM-D01), PM-D06 is skipped gracefully
        $this->assertCount(1, $result);
        $this->assertEquals('PM-D01', $result[0]['dimension_alias']);
    }

    /**
     * Test resolve returns empty when no alias prefix exists for focus area.
     */
    public function test_resolve_returns_empty_when_no_alias_prefix_found(): void
    {
        // No alias map entries for UNKNOWN_FOCUS_AREA
        $result = $this->service->resolve('UNKNOWN_FOCUS_AREA', [
            ['dimension_code' => 'UNK-D01', 'gap_type' => 'Missing'],
        ]);

        $this->assertIsArray($result);
        $this->assertCount(0, $result);
    }

    /**
     * Test gaps with missing dimension_code or gap_type are skipped.
     */
    public function test_gaps_with_missing_fields_are_skipped(): void
    {
        // Arrange
        $this->seedAliasMap();

        RecommendationCatalog::create([
            'focus_area_code' => 'PRODUCT_MANAGEMENT',
            'dimension_alias' => 'PM-D01',
            'gap_type' => 'Missing',
            'short_term_fix' => 'Quick fix',
        ]);

        // Act - gaps with missing fields
        $result = $this->service->resolve('PRODUCT_MANAGEMENT', [
            ['dimension_code' => null, 'gap_type' => 'Missing'],
            ['dimension_code' => 'PRO-D01', 'gap_type' => null],
            ['gap_type' => 'Missing'],
            ['dimension_code' => 'PRO-D01'],
        ]);

        // Assert - all gaps are skipped due to missing required fields
        $this->assertCount(0, $result);
    }

    /**
     * Test suffix extraction handles different dimension code formats.
     */
    public function test_suffix_extraction_handles_various_dimension_code_formats(): void
    {
        // Arrange
        FocusAreaDimensionAliasMap::create([
            'focus_area_code' => 'AGILE_COACHING',
            'dimension_alias' => 'AC-D01',
            'dimension_code' => 'AGI-D01',
        ]);

        RecommendationCatalog::create([
            'focus_area_code' => 'AGILE_COACHING',
            'dimension_alias' => 'AC-D12',
            'gap_type' => 'Weak evidence',
            'short_term_fix' => 'Coaching practice',
        ]);

        // Act - AGI-D12 should extract suffix 12, then construct AC-D12
        $result = $this->service->resolve('AGILE_COACHING', [
            ['dimension_code' => 'AGI-D12', 'gap_type' => 'Weak evidence'],
        ]);

        // Assert
        $this->assertCount(1, $result);
        $this->assertEquals('AC-D12', $result[0]['dimension_alias']);
        $this->assertEquals('Coaching practice', $result[0]['short_term_fix']);
    }

    /**
     * Test all recommendation fields are returned in the result.
     */
    public function test_all_recommendation_fields_are_returned(): void
    {
        // Arrange
        $this->seedAliasMap();

        RecommendationCatalog::create([
            'focus_area_code' => 'PRODUCT_MANAGEMENT',
            'dimension_alias' => 'PM-D01',
            'gap_type' => 'Missing',
            'short_term_fix' => 'Short fix',
            'near_term_plan' => 'Near plan',
            'long_term_proof_builder' => 'Long proof',
            'suggested_certifications' => 'CSPO, PSPO',
            'agilemania_mapping' => 'PM Bootcamp',
            'mentoring_option' => '1:1 mentoring',
            'content_portfolio_idea' => 'Write a blog',
        ]);

        // Act
        $result = $this->service->resolve('PRODUCT_MANAGEMENT', [
            ['dimension_code' => 'PRO-D01', 'gap_type' => 'Missing'],
        ]);

        // Assert all fields
        $this->assertCount(1, $result);
        $rec = $result[0];
        $this->assertEquals('PRO-D01', $rec['dimension_code']);
        $this->assertEquals('PM-D01', $rec['dimension_alias']);
        $this->assertEquals('Missing', $rec['gap_type']);
        $this->assertEquals('Short fix', $rec['short_term_fix']);
        $this->assertEquals('Near plan', $rec['near_term_plan']);
        $this->assertEquals('Long proof', $rec['long_term_proof_builder']);
        $this->assertEquals('CSPO, PSPO', $rec['suggested_certifications']);
        $this->assertEquals('PM Bootcamp', $rec['agilemania_mapping']);
        $this->assertEquals('1:1 mentoring', $rec['mentoring_option']);
        $this->assertEquals('Write a blog', $rec['content_portfolio_idea']);
    }
}
