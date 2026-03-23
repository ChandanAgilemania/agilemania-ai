<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Evaluation extends Model
{
    protected $table = 'evaluations';

    // Status constants
    public const STATUS_PENDING = 'pending';
    public const STATUS_RUNNING = 'running';
    public const STATUS_COMPLETED = 'completed';
    public const STATUS_FAILED = 'failed';

    protected $fillable = [
        'user_id',
        'status',
        'started_at',
        'completed_at',
        'focus_area_id',
        'target_role',
        'target_country',
        'jd_cluster_id',
        'cv_document_id',
        'cv_sha256',
        'linkedin_snapshot_id',
        'linkedin_sha256',
        'detected_level',
        'target_level',
        'rri',
        'rri_adjusted',
        'ats_score',
        'evidence_score',
        'framework_score',
        'ai_index',
        'market_fit',
        'confidence',
        'candidate_fact_pack',
        'market_benchmark',
        'risk_flags',
        'progress_step',
        'error_message',
    ];

    protected $casts = [
        'rri' => 'decimal:2',
        'rri_adjusted' => 'decimal:2',
        'ats_score' => 'decimal:2',
        'evidence_score' => 'decimal:2',
        'framework_score' => 'decimal:2',
        'ai_index' => 'decimal:2',
        'market_fit' => 'decimal:2',
        'candidate_fact_pack' => 'array',
        'market_benchmark' => 'array',
        'risk_flags' => 'array',
        'started_at' => 'datetime',
        'completed_at' => 'datetime',
    ];

    /**
     * Get the user.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Get the focus area.
     */
    public function focusArea(): BelongsTo
    {
        return $this->belongsTo(FocusArea::class);
    }

    /**
     * Get the CV document.
     */
    public function cvDocument(): BelongsTo
    {
        return $this->belongsTo(Document::class, 'cv_document_id');
    }

    /**
     * Get the LinkedIn snapshot.
     */
    public function linkedinSnapshot(): BelongsTo
    {
        return $this->belongsTo(LinkedinSnapshot::class);
    }

    /**
     * Get the JD cluster.
     */
    public function jdCluster(): BelongsTo
    {
        return $this->belongsTo(JdCluster::class);
    }

    /**
     * Get the dimension scores.
     */
    public function evaluationDimensions(): HasMany
    {
        return $this->hasMany(EvaluationDimension::class);
    }

    /**
     * Get the reports.
     */
    public function reports(): HasMany
    {
        return $this->hasMany(Report::class);
    }

    /**
     * Get the CV variants.
     */
    public function cvVariants(): HasMany
    {
        return $this->hasMany(CvVariant::class);
    }

    /**
     * Get the generated CVs.
     */
    public function generatedCvs(): HasMany
    {
        return $this->hasMany(GeneratedCv::class);
    }

    /**
     * Get the narrative builds.
     */
    public function narrativeBuilds(): HasMany
    {
        return $this->hasMany(NarrativeBuild::class);
    }
}
