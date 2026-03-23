<?php

namespace App\Services;

use App\Models\CrsQuestion;

class CareerRiskScoringService
{
    /**
     * Dimension definitions: dimension key => [question numbers].
     */
    private const DIMENSIONS = [
        'd1' => [10, 11, 12, 13], // Automation Exposure
        'd2' => [14, 15, 16],     // Skill Relevance
        'd3' => [17, 18, 19],     // Differentiation Depth
        'd4' => [20, 21, 22],     // Adaptability
        'd5' => [23, 24],         // Career Momentum
        'd6' => [25, 26],         // Portfolio Proof (insight only)
    ];

    /**
     * Dimension labels for human-readable output.
     */
    private const DIMENSION_LABELS = [
        'd1' => 'Automation Exposure',
        'd2' => 'Skill Relevance',
        'd3' => 'Differentiation Depth',
        'd4' => 'Adaptability',
        'd5' => 'Career Momentum',
        'd6' => 'Portfolio Proof',
    ];

    /**
     * Weights for the final risk score (D6 is insight only).
     */
    private const WEIGHTS = [
        'd1' => 0.30,
        'd2' => 0.25,
        'd3' => 0.20,
        'd4' => 0.15,
        'd5' => 0.10,
    ];

    /**
     * Risk band thresholds.
     */
    private const RISK_BANDS = [
        [0, 30, 'Low Risk'],
        [31, 50, 'Emerging Risk'],
        [51, 70, 'Moderate Risk'],
        [71, 85, 'High Risk'],
        [86, 100, 'Critical Risk'],
    ];

    /**
     * Compute all scores from answers.
     *
     * @param array $answers Map of question_number => option_index (0-based)
     * @return array
     */
    public function computeScores(array $answers): array
    {
        // Load all scored questions from DB
        $questions = CrsQuestion::where('is_profile_only', false)
            ->get()
            ->keyBy('question_number');

        // Compute dimension scores
        $dimensionScores = [];
        foreach (self::DIMENSIONS as $dim => $questionNumbers) {
            $riskPoints = [];
            foreach ($questionNumbers as $qNum) {
                $question = $questions->get($qNum);
                if (!$question || !isset($answers[$qNum])) {
                    continue;
                }

                $optionIndex = (int) $answers[$qNum];
                $options = $question->options;

                if (isset($options[$optionIndex]) && $options[$optionIndex]['risk_points'] !== null) {
                    $riskPoints[] = $options[$optionIndex]['risk_points'];
                }
            }

            if (count($riskPoints) > 0) {
                $avgPoints = array_sum($riskPoints) / count($riskPoints);
                $score = (($avgPoints - 1) / 9) * 100;
                $score = (int) round($score);
                $score = max(0, min(100, $score));
            } else {
                $score = 0;
            }

            $dimensionScores[$dim] = $score;
        }

        // Final risk score (D6 excluded from weighted score)
        $riskScore = 0;
        foreach (self::WEIGHTS as $dim => $weight) {
            $riskScore += $weight * ($dimensionScores[$dim] ?? 0);
        }
        $riskScore = (int) round($riskScore);
        $riskScore = max(0, min(100, $riskScore));

        // Risk band
        $riskBand = $this->classifyRiskBand($riskScore);

        // Top 3 risk drivers (from D1-D5 only, highest first)
        $scoredDims = collect(self::WEIGHTS)
            ->keys()
            ->mapWithKeys(fn ($dim) => [$dim => $dimensionScores[$dim] ?? 0])
            ->sortDesc();

        $topRiskDrivers = $scoredDims->take(3)->map(fn ($score, $dim) => [
            'dimension' => self::DIMENSION_LABELS[$dim],
            'score' => $score,
        ])->values()->toArray();

        // Protective strengths (2 lowest from D1-D5)
        $protectiveStrengths = $scoredDims->sort()->take(2)->map(fn ($score, $dim) => [
            'dimension' => self::DIMENSION_LABELS[$dim],
            'score' => $score,
        ])->values()->toArray();

        return [
            'd1_score' => $dimensionScores['d1'],
            'd2_score' => $dimensionScores['d2'],
            'd3_score' => $dimensionScores['d3'],
            'd4_score' => $dimensionScores['d4'],
            'd5_score' => $dimensionScores['d5'],
            'd6_score' => $dimensionScores['d6'],
            'final_risk_score' => $riskScore,
            'risk_band' => $riskBand,
            'top_risk_drivers' => $topRiskDrivers,
            'protective_strengths' => $protectiveStrengths,
        ];
    }

    private function classifyRiskBand(int $score): string
    {
        foreach (self::RISK_BANDS as [$min, $max, $label]) {
            if ($score >= $min && $score <= $max) {
                return $label;
            }
        }

        return 'Critical Risk';
    }
}
