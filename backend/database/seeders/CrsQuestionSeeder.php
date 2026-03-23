<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class CrsQuestionSeeder extends Seeder
{
    public function run(): void
    {
        $now = now();

        $questions = $this->getQuestions();

        foreach ($questions as $q) {
            DB::table('crs_questions')->updateOrInsert(
                ['question_number' => $q['question_number']],
                array_merge($q, [
                    'options' => json_encode($q['options']),
                    'updated_at' => $now,
                    'created_at' => $now,
                ])
            );
        }
    }

    private function getQuestions(): array
    {
        return [
            // ── Section 1: Your Profile (Q1-Q9) — context only, no risk_points ──
            [
                'section_number' => 1,
                'section_name' => 'Your Profile',
                'question_number' => 1,
                'question_text' => 'What role best describes your current job?',
                'options' => [
                    ['label' => 'Software Developer', 'risk_points' => null],
                    ['label' => 'QA / Test Engineer', 'risk_points' => null],
                    ['label' => 'Business Analyst', 'risk_points' => null],
                    ['label' => 'Product Manager', 'risk_points' => null],
                    ['label' => 'Scrum Master / Agile Coach', 'risk_points' => null],
                    ['label' => 'Product Owner', 'risk_points' => null],
                    ['label' => 'Other', 'risk_points' => null],
                ],
                'is_profile_only' => true,
                'is_optional' => false,
                'sort_order' => 1,
            ],
            [
                'section_number' => 1,
                'section_name' => 'Your Profile',
                'question_number' => 2,
                'question_text' => 'Which industry do you primarily work in?',
                'options' => [
                    ['label' => 'FinTech / Banking', 'risk_points' => null],
                    ['label' => 'Healthcare', 'risk_points' => null],
                    ['label' => 'Retail / E-commerce', 'risk_points' => null],
                    ['label' => 'SaaS / Technology', 'risk_points' => null],
                    ['label' => 'Consulting / IT Services', 'risk_points' => null],
                    ['label' => 'Government / Public Sector', 'risk_points' => null],
                    ['label' => 'Other', 'risk_points' => null],
                ],
                'is_profile_only' => true,
                'is_optional' => false,
                'sort_order' => 2,
            ],
            [
                'section_number' => 1,
                'section_name' => 'Your Profile',
                'question_number' => 3,
                'question_text' => 'What type of company do you work for?',
                'options' => [
                    ['label' => 'Startup', 'risk_points' => null],
                    ['label' => 'Product company', 'risk_points' => null],
                    ['label' => 'IT services company', 'risk_points' => null],
                    ['label' => 'Global capability center (GCC / Captive)', 'risk_points' => null],
                    ['label' => 'Consulting firm', 'risk_points' => null],
                    ['label' => 'Government organization', 'risk_points' => null],
                    ['label' => 'Other', 'risk_points' => null],
                ],
                'is_profile_only' => true,
                'is_optional' => false,
                'sort_order' => 3,
            ],
            [
                'section_number' => 1,
                'section_name' => 'Your Profile',
                'question_number' => 4,
                'question_text' => 'Which best describes your current role structure?',
                'options' => [
                    ['label' => 'Individual contributor', 'risk_points' => null],
                    ['label' => 'Tech lead / senior individual contributor', 'risk_points' => null],
                    ['label' => 'Manager / team lead', 'risk_points' => null],
                    ['label' => 'Manager of managers', 'risk_points' => null],
                ],
                'is_profile_only' => true,
                'is_optional' => false,
                'sort_order' => 4,
            ],
            [
                'section_number' => 1,
                'section_name' => 'Your Profile',
                'question_number' => 5,
                'question_text' => 'What is your typical work mode?',
                'options' => [
                    ['label' => 'Fully remote', 'risk_points' => null],
                    ['label' => 'Hybrid', 'risk_points' => null],
                    ['label' => 'Mostly office', 'risk_points' => null],
                ],
                'is_profile_only' => true,
                'is_optional' => false,
                'sort_order' => 5,
            ],
            [
                'section_number' => 1,
                'section_name' => 'Your Profile',
                'question_number' => 6,
                'question_text' => 'How large is the team you directly work with?',
                'options' => [
                    ['label' => 'I work independently', 'risk_points' => null],
                    ['label' => '1–3 people', 'risk_points' => null],
                    ['label' => '4–10 people', 'risk_points' => null],
                    ['label' => '10+ people', 'risk_points' => null],
                ],
                'is_profile_only' => true,
                'is_optional' => false,
                'sort_order' => 6,
            ],
            [
                'section_number' => 1,
                'section_name' => 'Your Profile',
                'question_number' => 7,
                'question_text' => 'How many years of experience do you have?',
                'options' => [
                    ['label' => '0–5 years', 'risk_points' => null],
                    ['label' => '6–10 years', 'risk_points' => null],
                    ['label' => '11–15 years', 'risk_points' => null],
                    ['label' => '16–20 years', 'risk_points' => null],
                    ['label' => '20+ years', 'risk_points' => null],
                ],
                'is_profile_only' => true,
                'is_optional' => false,
                'sort_order' => 7,
            ],
            [
                'section_number' => 1,
                'section_name' => 'Your Profile',
                'question_number' => 8,
                'question_text' => 'Which city do you primarily work from?',
                'options' => [
                    ['label' => 'Bangalore', 'risk_points' => null],
                    ['label' => 'Hyderabad', 'risk_points' => null],
                    ['label' => 'Pune', 'risk_points' => null],
                    ['label' => 'Delhi NCR', 'risk_points' => null],
                    ['label' => 'Mumbai', 'risk_points' => null],
                    ['label' => 'Other', 'risk_points' => null],
                ],
                'is_profile_only' => true,
                'is_optional' => false,
                'sort_order' => 8,
            ],
            [
                'section_number' => 1,
                'section_name' => 'Your Profile',
                'question_number' => 9,
                'question_text' => 'What is your approximate annual salary range?',
                'options' => [
                    ['label' => '< ₹10L', 'risk_points' => null],
                    ['label' => '₹10–20L', 'risk_points' => null],
                    ['label' => '₹20–35L', 'risk_points' => null],
                    ['label' => '₹35–50L', 'risk_points' => null],
                    ['label' => '₹50L+', 'risk_points' => null],
                ],
                'is_profile_only' => true,
                'is_optional' => true,
                'sort_order' => 9,
            ],

            // ── Section 2: Automation Exposure — D1 (Q10-Q13) ──
            [
                'section_number' => 2,
                'section_name' => 'Automation Exposure',
                'question_number' => 10,
                'question_text' => 'What type of work occupies most of your time?',
                'options' => [
                    ['label' => 'Repetitive implementation or execution', 'risk_points' => 10],
                    ['label' => 'Feature development or delivery', 'risk_points' => 7],
                    ['label' => 'Architecture or system design', 'risk_points' => 3],
                    ['label' => 'Strategy, innovation, or product direction', 'risk_points' => 1],
                ],
                'is_profile_only' => false,
                'is_optional' => false,
                'sort_order' => 10,
            ],
            [
                'section_number' => 2,
                'section_name' => 'Automation Exposure',
                'question_number' => 11,
                'question_text' => 'How much of your daily work is now assisted by AI tools?',
                'options' => [
                    ['label' => 'Most tasks rely heavily on AI assistance', 'risk_points' => 10],
                    ['label' => 'AI helps with many tasks', 'risk_points' => 7],
                    ['label' => 'AI occasionally assists my work', 'risk_points' => 4],
                    ['label' => 'I rarely use AI tools in my work', 'risk_points' => 1],
                ],
                'is_profile_only' => false,
                'is_optional' => false,
                'sort_order' => 11,
            ],
            [
                'section_number' => 2,
                'section_name' => 'Automation Exposure',
                'question_number' => 12,
                'question_text' => 'Have you noticed junior team members becoming significantly faster using AI tools?',
                'options' => [
                    ['label' => 'Yes, noticeably faster', 'risk_points' => 10],
                    ['label' => 'Sometimes', 'risk_points' => 6],
                    ['label' => 'Rarely', 'risk_points' => 3],
                    ['label' => 'No', 'risk_points' => 1],
                ],
                'is_profile_only' => false,
                'is_optional' => false,
                'sort_order' => 12,
            ],
            [
                'section_number' => 2,
                'section_name' => 'Automation Exposure',
                'question_number' => 13,
                'question_text' => 'What changes have you observed in your organization due to AI?',
                'options' => [
                    ['label' => 'Fewer senior roles and more junior AI-assisted roles', 'risk_points' => 10],
                    ['label' => 'Teams experimenting but unclear impact', 'risk_points' => 5],
                    ['label' => 'No noticeable changes yet', 'risk_points' => 1],
                ],
                'is_profile_only' => false,
                'is_optional' => false,
                'sort_order' => 13,
            ],

            // ── Section 3: Skill Relevance — D2 (Q14-Q16) ──
            [
                'section_number' => 3,
                'section_name' => 'Skill Relevance',
                'question_number' => 14,
                'question_text' => 'How would you describe the technology stack you primarily work with?',
                'options' => [
                    ['label' => 'Mostly legacy or declining technologies', 'risk_points' => 10],
                    ['label' => 'Stable but highly crowded stack', 'risk_points' => 6],
                    ['label' => 'Growing demand technologies', 'risk_points' => 3],
                    ['label' => 'Emerging technologies (AI, cloud-native, data platforms)', 'risk_points' => 1],
                ],
                'is_profile_only' => false,
                'is_optional' => false,
                'sort_order' => 14,
            ],
            [
                'section_number' => 3,
                'section_name' => 'Skill Relevance',
                'question_number' => 15,
                'question_text' => 'When was the last time you received interview calls or recruiter outreach?',
                'options' => [
                    ['label' => 'More than 3 years ago', 'risk_points' => 10],
                    ['label' => '2–3 years ago', 'risk_points' => 7],
                    ['label' => '1–2 years ago', 'risk_points' => 4],
                    ['label' => 'Within the last year', 'risk_points' => 1],
                ],
                'is_profile_only' => false,
                'is_optional' => false,
                'sort_order' => 15,
            ],
            [
                'section_number' => 3,
                'section_name' => 'Skill Relevance',
                'question_number' => 16,
                'question_text' => 'How has your salary changed over the last 3 years?',
                'options' => [
                    ['label' => 'Less than 5% average yearly growth', 'risk_points' => 10],
                    ['label' => '5–8% yearly growth', 'risk_points' => 6],
                    ['label' => '8–12% yearly growth', 'risk_points' => 3],
                    ['label' => 'More than 12% yearly growth', 'risk_points' => 1],
                ],
                'is_profile_only' => false,
                'is_optional' => false,
                'sort_order' => 16,
            ],

            // ── Section 4: Differentiation Depth — D3 (Q17-Q19) ──
            [
                'section_number' => 4,
                'section_name' => 'Differentiation Depth',
                'question_number' => 17,
                'question_text' => 'Do you design or influence scalable system architecture?',
                'options' => [
                    ['label' => 'No', 'risk_points' => 10],
                    ['label' => 'Occasionally contribute', 'risk_points' => 6],
                    ['label' => 'Frequently contribute', 'risk_points' => 3],
                    ['label' => 'I lead architecture decisions', 'risk_points' => 1],
                ],
                'is_profile_only' => false,
                'is_optional' => false,
                'sort_order' => 17,
            ],
            [
                'section_number' => 4,
                'section_name' => 'Differentiation Depth',
                'question_number' => 18,
                'question_text' => 'How closely is your work tied to measurable business outcomes?',
                'options' => [
                    ['label' => 'My work rarely connects to business metrics', 'risk_points' => 10],
                    ['label' => 'Some connection to outcomes', 'risk_points' => 6],
                    ['label' => 'Often linked to outcomes', 'risk_points' => 3],
                    ['label' => 'Strong ownership of business results', 'risk_points' => 1],
                ],
                'is_profile_only' => false,
                'is_optional' => false,
                'sort_order' => 18,
            ],
            [
                'section_number' => 4,
                'section_name' => 'Differentiation Depth',
                'question_number' => 19,
                'question_text' => 'How often do you influence important technical or product decisions?',
                'options' => [
                    ['label' => 'Rarely', 'risk_points' => 10],
                    ['label' => 'Occasionally', 'risk_points' => 6],
                    ['label' => 'Frequently', 'risk_points' => 3],
                    ['label' => 'I am a key decision maker', 'risk_points' => 1],
                ],
                'is_profile_only' => false,
                'is_optional' => false,
                'sort_order' => 19,
            ],

            // ── Section 5: Adaptability — D4 (Q20-Q22) ──
            [
                'section_number' => 5,
                'section_name' => 'Adaptability',
                'question_number' => 20,
                'question_text' => 'How often do you use AI tools in your workflow?',
                'options' => [
                    ['label' => 'Never', 'risk_points' => 10],
                    ['label' => 'Occasionally', 'risk_points' => 7],
                    ['label' => 'Weekly', 'risk_points' => 4],
                    ['label' => 'Daily integrated into workflow', 'risk_points' => 1],
                ],
                'is_profile_only' => false,
                'is_optional' => false,
                'sort_order' => 20,
            ],
            [
                'section_number' => 5,
                'section_name' => 'Adaptability',
                'question_number' => 21,
                'question_text' => 'How much time do you invest in learning new skills each week?',
                'options' => [
                    ['label' => 'Less than 1 hour', 'risk_points' => 10],
                    ['label' => '1–3 hours', 'risk_points' => 6],
                    ['label' => '3–5 hours', 'risk_points' => 3],
                    ['label' => 'More than 5 hours', 'risk_points' => 1],
                ],
                'is_profile_only' => false,
                'is_optional' => false,
                'sort_order' => 21,
            ],
            [
                'section_number' => 5,
                'section_name' => 'Adaptability',
                'question_number' => 22,
                'question_text' => 'Have you built or contributed to an AI-enabled project?',
                'options' => [
                    ['label' => 'No', 'risk_points' => 10],
                    ['label' => 'Small experiments', 'risk_points' => 6],
                    ['label' => 'One real project', 'risk_points' => 3],
                    ['label' => 'Multiple real implementations', 'risk_points' => 1],
                ],
                'is_profile_only' => false,
                'is_optional' => false,
                'sort_order' => 22,
            ],

            // ── Section 6: Career Momentum — D5 (Q23-Q24) ──
            [
                'section_number' => 6,
                'section_name' => 'Career Momentum',
                'question_number' => 23,
                'question_text' => 'Have you been promoted in the last 4 years?',
                'options' => [
                    ['label' => 'No promotion', 'risk_points' => 10],
                    ['label' => 'One minor level increase', 'risk_points' => 6],
                    ['label' => 'Major role change or promotion', 'risk_points' => 2],
                ],
                'is_profile_only' => false,
                'is_optional' => false,
                'sort_order' => 23,
            ],
            [
                'section_number' => 6,
                'section_name' => 'Career Momentum',
                'question_number' => 24,
                'question_text' => 'How many people do you currently mentor, lead, or influence?',
                'options' => [
                    ['label' => 'None', 'risk_points' => 10],
                    ['label' => '1–3 people', 'risk_points' => 6],
                    ['label' => '4–10 people', 'risk_points' => 3],
                    ['label' => 'More than 10 people', 'risk_points' => 1],
                ],
                'is_profile_only' => false,
                'is_optional' => false,
                'sort_order' => 24,
            ],

            // ── Section 7: Portfolio Proof — D6 (Q25-Q26) + Confidence (Q27) ──
            [
                'section_number' => 7,
                'section_name' => 'Portfolio Proof',
                'question_number' => 25,
                'question_text' => 'Do you publicly showcase your work?',
                'options' => [
                    ['label' => 'No portfolio', 'risk_points' => 10],
                    ['label' => 'GitHub or code repository only', 'risk_points' => 6],
                    ['label' => 'Blog + GitHub', 'risk_points' => 3],
                    ['label' => 'Talks, open source, or public contributions', 'risk_points' => 1],
                ],
                'is_profile_only' => false,
                'is_optional' => false,
                'sort_order' => 25,
            ],
            [
                'section_number' => 7,
                'section_name' => 'Portfolio Proof',
                'question_number' => 26,
                'question_text' => 'Have you demonstrated thought leadership in your field?',
                'options' => [
                    ['label' => 'None', 'risk_points' => 10],
                    ['label' => 'Internal presentations', 'risk_points' => 6],
                    ['label' => 'Blogs or meetups', 'risk_points' => 3],
                    ['label' => 'Industry recognition', 'risk_points' => 1],
                ],
                'is_profile_only' => false,
                'is_optional' => false,
                'sort_order' => 26,
            ],
            [
                'section_number' => 7,
                'section_name' => 'Portfolio Proof',
                'question_number' => 27,
                'question_text' => 'How confident are you about your career stability in the next 3–5 years?',
                'options' => [
                    ['label' => 'Very confident', 'risk_points' => null],
                    ['label' => 'Somewhat confident', 'risk_points' => null],
                    ['label' => 'Unsure', 'risk_points' => null],
                    ['label' => 'Concerned', 'risk_points' => null],
                ],
                'is_profile_only' => false,
                'is_optional' => false,
                'sort_order' => 27,
            ],
        ];
    }
}
