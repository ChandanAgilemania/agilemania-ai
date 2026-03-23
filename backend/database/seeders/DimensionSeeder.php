<?php

namespace Database\Seeders;

use App\Models\Dimension;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class DimensionSeeder extends Seeder
{
    /**
     * Seed the dimensions table with all 170 dimensions across 10 focus areas.
     */
    public function run(): void
    {
        // Disable foreign key checks to allow truncation
        DB::statement('SET FOREIGN_KEY_CHECKS=0;');
        Dimension::truncate();
        DB::statement('SET FOREIGN_KEY_CHECKS=1;');

        $dimensions = $this->getDimensions();

        foreach ($dimensions as $dimension) {
            Dimension::create($dimension);
        }

        $this->command->info('Seeded ' . count($dimensions) . ' dimensions across 10 focus areas.');
    }

    /**
     * Get all 170 dimensions grouped by focus_area_id.
     */
    private function getDimensions(): array
    {
        return [
            // ─── Focus Area ID 5: Product Management (AGI-D01 to AGI-D17) ───
            ['focus_area_id' => 5, 'code' => 'AGI-D01', 'name' => 'Title + Summary (Very High ATS Weight)'],
            ['focus_area_id' => 5, 'code' => 'AGI-D02', 'name' => 'Qualifications & Institute Signal'],
            ['focus_area_id' => 5, 'code' => 'AGI-D03', 'name' => 'Certifications & Structured Learning'],
            ['focus_area_id' => 5, 'code' => 'AGI-D04', 'name' => 'Product Strategy & Vision'],
            ['focus_area_id' => 5, 'code' => 'AGI-D05', 'name' => 'Discovery & Customer Insight'],
            ['focus_area_id' => 5, 'code' => 'AGI-D06', 'name' => 'Execution with Engineering'],
            ['focus_area_id' => 5, 'code' => 'AGI-D07', 'name' => 'Data & Analytics'],
            ['focus_area_id' => 5, 'code' => 'AGI-D08', 'name' => 'Experimentation'],
            ['focus_area_id' => 5, 'code' => 'AGI-D09', 'name' => 'Go-to-Market'],
            ['focus_area_id' => 5, 'code' => 'AGI-D10', 'name' => 'AI Fluency'],
            ['focus_area_id' => 5, 'code' => 'AGI-D11', 'name' => 'Stakeholder Management'],
            ['focus_area_id' => 5, 'code' => 'AGI-D12', 'name' => 'Product Operations & Delivery Rhythm'],
            ['focus_area_id' => 5, 'code' => 'AGI-D13', 'name' => 'Tools (ATS hard match)'],
            ['focus_area_id' => 5, 'code' => 'AGI-D14', 'name' => 'Domain Expertise'],
            ['focus_area_id' => 5, 'code' => 'AGI-D15', 'name' => 'Leadership Traits (prove, don\'t claim)'],
            ['focus_area_id' => 5, 'code' => 'AGI-D16', 'name' => 'Business Acumen & P&L Exposure'],
            ['focus_area_id' => 5, 'code' => 'AGI-D17', 'name' => 'Experience bullets (the decider)'],

            // ─── Focus Area ID 7: Project Management (AGI-D18 to AGI-D34) ───
            ['focus_area_id' => 7, 'code' => 'AGI-D18', 'name' => 'Title + Summary (Very High ATS Weight)'],
            ['focus_area_id' => 7, 'code' => 'AGI-D19', 'name' => 'Qualifications & Institute Signal'],
            ['focus_area_id' => 7, 'code' => 'AGI-D20', 'name' => 'Certifications (Very High Signal in PM Roles)'],
            ['focus_area_id' => 7, 'code' => 'AGI-D21', 'name' => 'Project Initiation & Business Case'],
            ['focus_area_id' => 7, 'code' => 'AGI-D22', 'name' => 'Planning & Scheduling'],
            ['focus_area_id' => 7, 'code' => 'AGI-D23', 'name' => 'Budget & Cost Control'],
            ['focus_area_id' => 7, 'code' => 'AGI-D24', 'name' => 'Risk & Issue Management'],
            ['focus_area_id' => 7, 'code' => 'AGI-D25', 'name' => 'Stakeholder Management'],
            ['focus_area_id' => 7, 'code' => 'AGI-D26', 'name' => 'Team Leadership & Resource Management'],
            ['focus_area_id' => 7, 'code' => 'AGI-D27', 'name' => 'Delivery Execution & Monitoring'],
            ['focus_area_id' => 7, 'code' => 'AGI-D28', 'name' => 'Change Management'],
            ['focus_area_id' => 7, 'code' => 'AGI-D29', 'name' => 'Agile & Hybrid Delivery (Modern PM Expectation)'],
            ['focus_area_id' => 7, 'code' => 'AGI-D30', 'name' => 'Tools (ATS Hard Match)'],
            ['focus_area_id' => 7, 'code' => 'AGI-D31', 'name' => 'Domain Expertise'],
            ['focus_area_id' => 7, 'code' => 'AGI-D32', 'name' => 'Vendor & Contract Management'],
            ['focus_area_id' => 7, 'code' => 'AGI-D33', 'name' => 'Business Acumen & ROI'],
            ['focus_area_id' => 7, 'code' => 'AGI-D34', 'name' => 'Experience Bullets Quality (The Decider)'],

            // ─── Focus Area ID 8: Scrum Mastery (AGI-D35 to AGI-D51) ───
            ['focus_area_id' => 8, 'code' => 'AGI-D35', 'name' => 'Title + Positioning (Very High ATS Weight)'],
            ['focus_area_id' => 8, 'code' => 'AGI-D36', 'name' => 'Certifications (High Signal in SM Hiring)'],
            ['focus_area_id' => 8, 'code' => 'AGI-D37', 'name' => 'Scrum Events Facilitation'],
            ['focus_area_id' => 8, 'code' => 'AGI-D38', 'name' => 'Impediment Removal & Flow Optimization'],
            ['focus_area_id' => 8, 'code' => 'AGI-D39', 'name' => 'Agile Coaching (Team-Level)'],
            ['focus_area_id' => 8, 'code' => 'AGI-D40', 'name' => 'Stakeholder Alignment'],
            ['focus_area_id' => 8, 'code' => 'AGI-D41', 'name' => 'Agile Metrics & Reporting'],
            ['focus_area_id' => 8, 'code' => 'AGI-D42', 'name' => 'Continuous Improvement Culture'],
            ['focus_area_id' => 8, 'code' => 'AGI-D43', 'name' => 'Organizational Navigation'],
            ['focus_area_id' => 8, 'code' => 'AGI-D44', 'name' => 'Conflict Resolution & Team Dynamics'],
            ['focus_area_id' => 8, 'code' => 'AGI-D45', 'name' => 'Agile Transformation Contribution'],
            ['focus_area_id' => 8, 'code' => 'AGI-D46', 'name' => 'Tools (ATS Hard Match)'],
            ['focus_area_id' => 8, 'code' => 'AGI-D47', 'name' => 'AI Fluency (Emerging Differentiator)'],
            ['focus_area_id' => 8, 'code' => 'AGI-D48', 'name' => 'Technical Awareness (Basic)'],
            ['focus_area_id' => 8, 'code' => 'AGI-D49', 'name' => 'Leadership Traits (Proven, Not Claimed)'],
            ['focus_area_id' => 8, 'code' => 'AGI-D50', 'name' => 'Scaling Experience'],
            ['focus_area_id' => 8, 'code' => 'AGI-D51', 'name' => 'Experience Bullets Quality (The Decider)'],

            // ─── Focus Area ID 1: Agile Coaching (AGI-D52 to AGI-D68) ───
            ['focus_area_id' => 1, 'code' => 'AGI-D52', 'name' => 'Title + Positioning (Very High ATS Weight)'],
            ['focus_area_id' => 1, 'code' => 'AGI-D53', 'name' => 'Certifications (Strong Signal in Coaching Roles)'],
            ['focus_area_id' => 1, 'code' => 'AGI-D54', 'name' => 'Coaching Mindset & Stances'],
            ['focus_area_id' => 1, 'code' => 'AGI-D55', 'name' => 'Team Coaching'],
            ['focus_area_id' => 1, 'code' => 'AGI-D56', 'name' => 'Leadership & Executive Coaching'],
            ['focus_area_id' => 1, 'code' => 'AGI-D57', 'name' => 'Agile Transformation Design'],
            ['focus_area_id' => 1, 'code' => 'AGI-D58', 'name' => 'Organizational System Thinking'],
            ['focus_area_id' => 1, 'code' => 'AGI-D59', 'name' => 'Metrics & Value Realization'],
            ['focus_area_id' => 1, 'code' => 'AGI-D60', 'name' => 'Facilitation Mastery'],
            ['focus_area_id' => 1, 'code' => 'AGI-D61', 'name' => 'Cultural Change Enablement'],
            ['focus_area_id' => 1, 'code' => 'AGI-D62', 'name' => 'Scaling Framework Expertise'],
            ['focus_area_id' => 1, 'code' => 'AGI-D63', 'name' => 'Conflict & Organizational Mediation'],
            ['focus_area_id' => 1, 'code' => 'AGI-D64', 'name' => 'AI Fluency in Agile Coaching'],
            ['focus_area_id' => 1, 'code' => 'AGI-D65', 'name' => 'Agile Governance & Compliance'],
            ['focus_area_id' => 1, 'code' => 'AGI-D66', 'name' => 'Business Acumen & Value Delivery'],
            ['focus_area_id' => 1, 'code' => 'AGI-D67', 'name' => 'Community & Thought Leadership'],
            ['focus_area_id' => 1, 'code' => 'AGI-D68', 'name' => 'Experience Bullets Quality (The Decider)'],

            // ─── Focus Area ID 6: Product Ownership (AGI-D69 to AGI-D85) ───
            ['focus_area_id' => 6, 'code' => 'AGI-D69', 'name' => 'Title + Positioning (Very High ATS Weight)'],
            ['focus_area_id' => 6, 'code' => 'AGI-D70', 'name' => 'Certifications (Strong Signal for PO Roles)'],
            ['focus_area_id' => 6, 'code' => 'AGI-D71', 'name' => 'Backlog Ownership & Prioritization'],
            ['focus_area_id' => 6, 'code' => 'AGI-D72', 'name' => 'Requirement Clarity & Story Crafting'],
            ['focus_area_id' => 6, 'code' => 'AGI-D73', 'name' => 'Stakeholder Collaboration'],
            ['focus_area_id' => 6, 'code' => 'AGI-D74', 'name' => 'Sprint Planning & Delivery Alignment'],
            ['focus_area_id' => 6, 'code' => 'AGI-D75', 'name' => 'Value Realization & Outcome Tracking'],
            ['focus_area_id' => 6, 'code' => 'AGI-D76', 'name' => 'Customer & User Insight'],
            ['focus_area_id' => 6, 'code' => 'AGI-D77', 'name' => 'Domain Expertise'],
            ['focus_area_id' => 6, 'code' => 'AGI-D78', 'name' => 'Technical Awareness'],
            ['focus_area_id' => 6, 'code' => 'AGI-D79', 'name' => 'Data & Analytics Awareness'],
            ['focus_area_id' => 6, 'code' => 'AGI-D80', 'name' => 'Agile Scaling Exposure'],
            ['focus_area_id' => 6, 'code' => 'AGI-D81', 'name' => 'Tools (ATS Hard Match)'],
            ['focus_area_id' => 6, 'code' => 'AGI-D82', 'name' => 'AI Fluency'],
            ['focus_area_id' => 6, 'code' => 'AGI-D83', 'name' => 'Communication & Influence'],
            ['focus_area_id' => 6, 'code' => 'AGI-D84', 'name' => 'Change & Adaptability'],
            ['focus_area_id' => 6, 'code' => 'AGI-D85', 'name' => 'Experience Bullets Quality (The Decider)'],

            // ─── Focus Area ID 3: Business Analysis (AGI-D86 to AGI-D102) ───
            ['focus_area_id' => 3, 'code' => 'AGI-D86', 'name' => 'Title + Positioning (Very High ATS Weight)'],
            ['focus_area_id' => 3, 'code' => 'AGI-D87', 'name' => 'Qualifications & Institute Signal'],
            ['focus_area_id' => 3, 'code' => 'AGI-D88', 'name' => 'Certifications (High Signal in BA Roles)'],
            ['focus_area_id' => 3, 'code' => 'AGI-D89', 'name' => 'Continuous Discovery & Analysis Planning'],
            ['focus_area_id' => 3, 'code' => 'AGI-D90', 'name' => 'Stakeholder Collaboration & Shared Understanding'],
            ['focus_area_id' => 3, 'code' => 'AGI-D91', 'name' => 'Elicitation in Agile (Frequent + Lightweight)'],
            ['focus_area_id' => 3, 'code' => 'AGI-D92', 'name' => 'User Story & Acceptance Criteria Crafting'],
            ['focus_area_id' => 3, 'code' => 'AGI-D93', 'name' => 'Requirements Modeling & Visualization'],
            ['focus_area_id' => 3, 'code' => 'AGI-D94', 'name' => 'Value & Priority Analysis'],
            ['focus_area_id' => 3, 'code' => 'AGI-D95', 'name' => 'Process Improvement & Lean Thinking'],
            ['focus_area_id' => 3, 'code' => 'AGI-D96', 'name' => 'Solution Evaluation & Validation (Agile-Friendly)'],
            ['focus_area_id' => 3, 'code' => 'AGI-D97', 'name' => 'Data Analysis & Insight Generation'],
            ['focus_area_id' => 3, 'code' => 'AGI-D98', 'name' => 'Domain Expertise & Constraints'],
            ['focus_area_id' => 3, 'code' => 'AGI-D99', 'name' => 'Agile Delivery Collaboration (Team-Level)'],
            ['focus_area_id' => 3, 'code' => 'AGI-D100', 'name' => 'Change & Impact Analysis (Continuous)'],
            ['focus_area_id' => 3, 'code' => 'AGI-D101', 'name' => 'AI Fluency for BA'],
            ['focus_area_id' => 3, 'code' => 'AGI-D102', 'name' => 'Experience Bullets Quality (The Decider)'],

            // ─── Focus Area ID 9: Technical Product Management (AGI-D103 to AGI-D119) ───
            ['focus_area_id' => 9, 'code' => 'AGI-D103', 'name' => 'Title + Positioning (Very High ATS Weight)'],
            ['focus_area_id' => 9, 'code' => 'AGI-D104', 'name' => 'Qualifications & Technical Foundation'],
            ['focus_area_id' => 9, 'code' => 'AGI-D105', 'name' => 'Certifications (Optional but High Signal)'],
            ['focus_area_id' => 9, 'code' => 'AGI-D106', 'name' => 'Product Strategy (Technical Context)'],
            ['focus_area_id' => 9, 'code' => 'AGI-D107', 'name' => 'Architecture Collaboration'],
            ['focus_area_id' => 9, 'code' => 'AGI-D108', 'name' => 'Execution with Engineering'],
            ['focus_area_id' => 9, 'code' => 'AGI-D109', 'name' => 'API & Platform Thinking'],
            ['focus_area_id' => 9, 'code' => 'AGI-D110', 'name' => 'Data & Analytics Fluency'],
            ['focus_area_id' => 9, 'code' => 'AGI-D111', 'name' => 'Scalability & Reliability Focus'],
            ['focus_area_id' => 9, 'code' => 'AGI-D112', 'name' => 'Security & Compliance Awareness'],
            ['focus_area_id' => 9, 'code' => 'AGI-D113', 'name' => 'Technical Debt Management'],
            ['focus_area_id' => 9, 'code' => 'AGI-D114', 'name' => 'DevOps & CI/CD Awareness'],
            ['focus_area_id' => 9, 'code' => 'AGI-D115', 'name' => 'AI & Emerging Tech Fluency'],
            ['focus_area_id' => 9, 'code' => 'AGI-D116', 'name' => 'Stakeholder & Engineering Influence'],
            ['focus_area_id' => 9, 'code' => 'AGI-D117', 'name' => 'Domain & Industry Depth'],
            ['focus_area_id' => 9, 'code' => 'AGI-D118', 'name' => 'Business Acumen in Technical Context'],
            ['focus_area_id' => 9, 'code' => 'AGI-D119', 'name' => 'Experience Bullets Quality (The Decider)'],

            // ─── Focus Area ID 10: Technical Project Management (AGI-D120 to AGI-D136) ───
            ['focus_area_id' => 10, 'code' => 'AGI-D120', 'name' => 'Title + Positioning (Very High ATS Weight)'],
            ['focus_area_id' => 10, 'code' => 'AGI-D121', 'name' => 'Qualifications & Technical Foundation'],
            ['focus_area_id' => 10, 'code' => 'AGI-D122', 'name' => 'Certifications (Optional but High Signal)'],
            ['focus_area_id' => 10, 'code' => 'AGI-D123', 'name' => 'Technical Architecture Literacy (Includes Cloud)'],
            ['focus_area_id' => 10, 'code' => 'AGI-D124', 'name' => 'Program & Interdependency Management'],
            ['focus_area_id' => 10, 'code' => 'AGI-D125', 'name' => 'Project Initiation & Technical Scoping'],
            ['focus_area_id' => 10, 'code' => 'AGI-D126', 'name' => 'Planning & Scheduling (Technical Context)'],
            ['focus_area_id' => 10, 'code' => 'AGI-D127', 'name' => 'Risk, Issue & Ambiguity Management'],
            ['focus_area_id' => 10, 'code' => 'AGI-D128', 'name' => 'Budget & Financial Governance'],
            ['focus_area_id' => 10, 'code' => 'AGI-D129', 'name' => 'Engagement & Commercial Management'],
            ['focus_area_id' => 10, 'code' => 'AGI-D130', 'name' => 'Testing Stream & Quality Governance'],
            ['focus_area_id' => 10, 'code' => 'AGI-D131', 'name' => 'DevOps, Release & Automation Governance (Includes AI)'],
            ['focus_area_id' => 10, 'code' => 'AGI-D132', 'name' => 'Scalability, Performance & Reliability Oversight'],
            ['focus_area_id' => 10, 'code' => 'AGI-D133', 'name' => 'Agile & Hybrid Delivery Leadership'],
            ['focus_area_id' => 10, 'code' => 'AGI-D134', 'name' => 'Stakeholder & Executive Communication'],
            ['focus_area_id' => 10, 'code' => 'AGI-D135', 'name' => 'Vendor & External Partner Management'],
            ['focus_area_id' => 10, 'code' => 'AGI-D136', 'name' => 'Experience Bullets Quality (The Decider)'],

            // ─── Focus Area ID 2: Agile Project Management (AGI-D137 to AGI-D153) ───
            ['focus_area_id' => 2, 'code' => 'AGI-D137', 'name' => 'Title + Positioning (Very High ATS Weight)'],
            ['focus_area_id' => 2, 'code' => 'AGI-D138', 'name' => 'Qualifications & Foundation'],
            ['focus_area_id' => 2, 'code' => 'AGI-D139', 'name' => 'Certifications (High Signal)'],
            ['focus_area_id' => 2, 'code' => 'AGI-D140', 'name' => 'Agile Project Initiation'],
            ['focus_area_id' => 2, 'code' => 'AGI-D141', 'name' => 'Agile Planning & Roadmapping'],
            ['focus_area_id' => 2, 'code' => 'AGI-D142', 'name' => 'Scope & Change Management (Agile Context)'],
            ['focus_area_id' => 2, 'code' => 'AGI-D143', 'name' => 'Risk & Issue Management (Iterative Environment)'],
            ['focus_area_id' => 2, 'code' => 'AGI-D144', 'name' => 'Budget & Cost Governance'],
            ['focus_area_id' => 2, 'code' => 'AGI-D145', 'name' => 'Team Coordination & Cross-Functional Alignment'],
            ['focus_area_id' => 2, 'code' => 'AGI-D146', 'name' => 'Agile Metrics & Predictability'],
            ['focus_area_id' => 2, 'code' => 'AGI-D147', 'name' => 'Stakeholder & Executive Communication'],
            ['focus_area_id' => 2, 'code' => 'AGI-D148', 'name' => 'Agile Scaling Exposure'],
            ['focus_area_id' => 2, 'code' => 'AGI-D149', 'name' => 'Hybrid Delivery Capability'],
            ['focus_area_id' => 2, 'code' => 'AGI-D150', 'name' => 'Quality & Testing Oversight'],
            ['focus_area_id' => 2, 'code' => 'AGI-D151', 'name' => 'Vendor & External Coordination'],
            ['focus_area_id' => 2, 'code' => 'AGI-D152', 'name' => 'AI & Automation Fluency (Modern Differentiator)'],
            ['focus_area_id' => 2, 'code' => 'AGI-D153', 'name' => 'Experience Bullets Quality (The Decider)'],

            // ─── Focus Area ID 4: Engineering Management (AGI-D154 to AGI-D170) ───
            ['focus_area_id' => 4, 'code' => 'AGI-D154', 'name' => 'Title + Summary (Very High ATS Weight)'],
            ['focus_area_id' => 4, 'code' => 'AGI-D155', 'name' => 'Qualifications & Technical Foundation'],
            ['focus_area_id' => 4, 'code' => 'AGI-D156', 'name' => 'Certifications (Optional but High Signal)'],
            ['focus_area_id' => 4, 'code' => 'AGI-D157', 'name' => 'People Leadership & Org Design'],
            ['focus_area_id' => 4, 'code' => 'AGI-D158', 'name' => 'Delivery Execution & Predictability'],
            ['focus_area_id' => 4, 'code' => 'AGI-D159', 'name' => 'AI-First SDLC Enablement'],
            ['focus_area_id' => 4, 'code' => 'AGI-D160', 'name' => 'Architecture Collaboration & Technical Strategy'],
            ['focus_area_id' => 4, 'code' => 'AGI-D161', 'name' => 'Agentic / LLM System Fundamentals'],
            ['focus_area_id' => 4, 'code' => 'AGI-D162', 'name' => 'Reliability, Observability & Production Excellence'],
            ['focus_area_id' => 4, 'code' => 'AGI-D163', 'name' => 'Quality Engineering & Testing Strategy'],
            ['focus_area_id' => 4, 'code' => 'AGI-D164', 'name' => 'Security, Privacy & Responsible AI Guardrails'],
            ['focus_area_id' => 4, 'code' => 'AGI-D165', 'name' => 'Cost, Performance & Capacity Management'],
            ['focus_area_id' => 4, 'code' => 'AGI-D166', 'name' => 'Cross-Functional Stakeholder Leadership'],
            ['focus_area_id' => 4, 'code' => 'AGI-D167', 'name' => 'Platform Thinking & Developer Experience'],
            ['focus_area_id' => 4, 'code' => 'AGI-D168', 'name' => 'Program & Dependency Management'],
            ['focus_area_id' => 4, 'code' => 'AGI-D169', 'name' => 'Metrics & Outcome Management'],
            ['focus_area_id' => 4, 'code' => 'AGI-D170', 'name' => 'Experience Bullets Quality (The Decider)'],
        ];
    }
}
