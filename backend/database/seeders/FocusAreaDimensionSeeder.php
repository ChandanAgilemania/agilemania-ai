<?php

namespace Database\Seeders;

use App\Models\FocusAreaDimension;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class FocusAreaDimensionSeeder extends Seeder
{
    /**
     * Seed the focus_area_dimensions table from the JSON data file.
     *
     * Data source: Updated-Matrix_with_Weights_and_Seniority.xlsx
     * 170 rows across 10 focus areas (17 dimensions each).
     */
    public function run(): void
    {
        $jsonPath = database_path('data/focus_area_dimensions.json');

        if (!file_exists($jsonPath)) {
            $this->command->error("Data file not found: {$jsonPath}");
            return;
        }

        $data = json_decode(file_get_contents($jsonPath), true);

        if (!is_array($data) || empty($data)) {
            $this->command->error('Invalid or empty JSON data file.');
            return;
        }

        // Disable foreign key checks to allow truncation
        DB::statement('SET FOREIGN_KEY_CHECKS=0;');
        FocusAreaDimension::truncate();
        DB::statement('SET FOREIGN_KEY_CHECKS=1;');

        foreach ($data as $row) {
            FocusAreaDimension::create([
                'focus_area_id' => $row['focus_area_id'],
                'dimension_id' => $row['dimension_id'],
                'ats_skills_area' => $row['ats_skills_area'],
                'value_text' => $row['value_text'],
                'evidence_expected' => $row['evidence_expected'],
                'frameworks' => $row['frameworks'],
                'ats_weight' => $row['ats_weight'],
                'capability_weight' => $row['capability_weight'],
                'ai_relevance_weight' => $row['ai_relevance_weight'],
                'seniority_signal' => $row['seniority_signal'],
                'must_have' => $row['must_have'],
                'industry_sensitivity' => $row['industry_sensitivity'] ?? 'Generic',
            ]);
        }

        $this->command->info('Seeded ' . count($data) . ' focus area dimensions across 10 focus areas.');
    }
}
