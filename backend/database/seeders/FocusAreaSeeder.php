<?php

namespace Database\Seeders;

use App\Models\FocusArea;
use Illuminate\Database\Seeder;

class FocusAreaSeeder extends Seeder
{
    /**
     * Seed the focus_areas table.
     *
     * 10 focus areas matching the focus_area_dimensions matrix.
     * Uses updateOrCreate for idempotency.
     */
    public function run(): void
    {
        $focusAreas = [
            ['code' => 'AGILE_COACHING', 'name' => 'Agile Coaching'],
            ['code' => 'AGILE_PROJECT_MANAGEMENT', 'name' => 'Agile Project Management'],
            ['code' => 'BUSINESS_ANALYSIS', 'name' => 'Business Analysis'],
            ['code' => 'ENGINEERING_MANAGEMENT_AI_FIRST_AGENT_FIRST', 'name' => 'Engineering Management (AI-First / Agent-First)'],
            ['code' => 'PRODUCT_MANAGEMENT', 'name' => 'Product Management'],
            ['code' => 'PRODUCT_OWNERSHIP', 'name' => 'Product Ownership'],
            ['code' => 'PROJECT_MANAGEMENT', 'name' => 'Project Management'],
            ['code' => 'SCRUM_MASTERY', 'name' => 'Scrum Mastery'],
            ['code' => 'TECHNICAL_PRODUCT_MANAGEMENT', 'name' => 'Technical Product Management'],
            ['code' => 'TECHNICAL_PROJECT_MANAGEMENT', 'name' => 'Technical Project Management'],
        ];

        foreach ($focusAreas as $area) {
            FocusArea::updateOrCreate(
                ['code' => $area['code']],
                ['name' => $area['name'], 'is_active' => true]
            );
        }

        $this->command->info('Seeded ' . count($focusAreas) . ' focus areas.');
    }
}
