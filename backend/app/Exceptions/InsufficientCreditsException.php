<?php

namespace App\Exceptions;

use Exception;
use Illuminate\Http\JsonResponse;

class InsufficientCreditsException extends Exception
{
    protected int $creditsAvailable;
    protected int $creditsRequired;

    public function __construct(int $creditsAvailable, int $creditsRequired)
    {
        $this->creditsAvailable = $creditsAvailable;
        $this->creditsRequired = $creditsRequired;

        parent::__construct(
            "Insufficient credits. Available: {$creditsAvailable}, Required: {$creditsRequired}"
        );
    }

    /**
     * Render the exception as an HTTP response.
     */
    public function render(): JsonResponse
    {
        return response()->json([
            'message' => 'Insufficient credits.',
            'credits_available' => $this->creditsAvailable,
            'credits_required' => $this->creditsRequired,
        ], 403);
    }

    public function getCreditsAvailable(): int
    {
        return $this->creditsAvailable;
    }

    public function getCreditsRequired(): int
    {
        return $this->creditsRequired;
    }
}
