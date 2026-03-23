<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('focus_areas')) {
            return;
        }

        Schema::create('learning_goals', function (Blueprint $table) {
            $table->id();
            $table->integer('focus_area_id')->unique();
            $table->foreign('focus_area_id')->references('id')->on('focus_areas')->cascadeOnDelete();
            $table->text('core');
            $table->text('agile');
            $table->text('ai');
            $table->text('mentoring');
            $table->text('coaching');
            $table->timestamps();
        });

        // Seed data from CSV
        $this->seedData();
    }

    public function down(): void
    {
        Schema::dropIfExists('learning_goals');
    }

    private function seedData(): void
    {
        $data = [
            'Agile Coaching' => [
                'core' => "Coaching mindset\nFacilitation techniques\nICF Coaching Core Competencies",
                'agile' => "Agile Team Coaching (ICP-ATF + ICP-ACC)\nAgile Enterprise Coaching (ICP-ENT + ICP-CAT)",
                'ai' => "AI-enabled Coaching\nAI facilitation tools\nPSM-AI",
            ],
            'Agile Project Management' => [
                'core' => "Project Management Professionals (PMP)\nCertified Associate in Project Management (CAPM)",
                'agile' => "Professional Scrum Master (PSM)\nPMI-ACP (Agile Certified Professionals)\nAgile Project and Delivery Management (ICP-APM)",
                'ai' => "AI-enabled Coaching\nAI facilitation tools\nPSM-AI",
            ],
            'Business Analysis' => [
                'core' => "ECBA / CBAP from IIBA\nPMI-PBA from PMI",
                'agile' => "Professional Scrum Product Owner (PSPO)\nICAgile - Product Management (ICP-PDM)\nICAgile - Agile Product Owner (ICP-APO)",
                'ai' => "AI-enabled Product Owner\nAI-enabled Product Management\nAI-driven Design Thinking",
            ],
            'Engineering Management (AI-First / Agent-First)' => [
                'core' => "System design\nDevOps",
                'agile' => "Applying Professional Scrum\nExtreme Programming\nKanban",
                'ai' => "Agentic AI development\nAI-first engineering",
            ],
            'Product Management' => [
                'core' => "Product Discovery & Validation\nProduct Strategy & Stakeholder Alignment\nProduct Planning & Metrics",
                'agile' => "Professional Scrum Product Owner (PSPO)\nICAgile - Product Management (ICP-PDM)\nICAgile - Agile Product Owner (ICP-APO)",
                'ai' => "AI-enabled Product Owner\nAI-enabled Product Management\nAI-driven Design Thinking",
            ],
            'Product Ownership' => [
                'core' => "Product Discovery & Validation\nProduct Strategy & Stakeholder Alignment\nProduct Backlog Management",
                'agile' => "Professional Scrum Product Owner (PSPO) - I & II\nScaled Agile POPM",
                'ai' => "AI-enabled Product Owner\nPSPO-AI\nAI-driven Design Thinking",
            ],
            'Project Management' => [
                'core' => "Project Management Professionals (PMP)\nCertified Associate in Project Management (CAPM)",
                'agile' => "Professional Scrum Master (PSM)\nPMI-ACP (Agile Certified Professionals)\nAgile Project and Delivery Management (ICP-APM)",
                'ai' => "AI-enabled Coaching\nPMI Certified Professional in Managing AI (PMI-CPMAI)",
            ],
            'Scrum Mastery' => [
                'core' => "Facilitation\nCoaching\nSelf-management",
                'agile' => "Professional Scrum Master (PSM) - I & II\nSAFe Scrum Master (SSM)\nKanban",
                'ai' => "AI-enabled Coaching\nAI facilitation tools\nPSM-AI",
            ],
            'Technical Product Management' => [
                'core' => "Product Discovery & Validation\nProduct Strategy & Stakeholder Alignment\nProduct Planning & Metrics",
                'agile' => "Professional Scrum Product Owner (PSPO)\nICAgile - Product Management (ICP-PDM)\nICAgile - Agile Product Owner (ICP-APO)",
                'ai' => "AI-enabled Product Owner\nAI-enabled Product Management\nAI-driven Design Thinking",
            ],
            'Technical Project Management' => [
                'core' => "Project Management Professionals (PMP)\nCertified Associate in Project Management (CAPM)",
                'agile' => "Professional Scrum Master (PSM)\nPMI-ACP (Agile Certified Professionals)\nAgile Project and Delivery Management (ICP-APM)",
                'ai' => "AI-enabled Coaching\nPMI Certified Professional in Managing AI (PMI-CPMAI)",
            ],
        ];

        $mentoring = 'Mentoring is recommended only if you lack core competency. Reach out to us to discuss available mentoring program.';
        $coaching = 'Book 1:1 Coaching with our consultant. INR 1500 per hour.';

        foreach ($data as $focusAreaName => $goals) {
            $focusAreaId = DB::table('focus_areas')
                ->where('name', $focusAreaName)
                ->value('id');

            if (!$focusAreaId) {
                continue;
            }

            DB::table('learning_goals')->updateOrInsert(
                ['focus_area_id' => $focusAreaId],
                [
                    'core' => $goals['core'],
                    'agile' => $goals['agile'],
                    'ai' => $goals['ai'],
                    'mentoring' => $mentoring,
                    'coaching' => $coaching,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]
            );
        }
    }
};
