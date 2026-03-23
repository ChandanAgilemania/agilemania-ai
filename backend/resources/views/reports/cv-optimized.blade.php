@extends('reports.layout')

@section('title', 'Optimized CV Report')

@section('content')
@php
    $cvVariants = $report['cv_variants'] ?? [];
    $contentJson = $report['content'] ?? [];

    // Detect V4 schema
    $schemaVersion = $contentJson['meta']['version'] ?? '';
    $isV4 = in_array($schemaVersion, ['RPT_V3', 'RPT_V4'], true);

    // V4: content is the cv_optimization object directly
    $beforeScores = $contentJson['before_scores'] ?? [];
    $afterScores = $contentJson['after_scores'] ?? [];
    $cvDownload = $contentJson['cv_download'] ?? [];

    // Resolve conservative (ATS) version: prefer cv_variants, then V4 keys, then V1 keys
    $conservativeText = null;
    if (!empty($cvVariants)) {
        foreach ($cvVariants as $variant) {
            if (($variant['variant'] ?? '') === 'ATS') {
                $conservativeText = $variant['content_text'] ?? null;
                break;
            }
        }
    }
    if (!$conservativeText) {
        $conservativeText = $cvDownload['ats_compliant_text'] ?? $cvDownload['version_conservative'] ?? null;
    }

    // Resolve strong (Premium Authority) version: prefer cv_variants, then V4 keys, then V1 keys
    $strongText = null;
    if (!empty($cvVariants)) {
        foreach ($cvVariants as $variant) {
            if (($variant['variant'] ?? '') === 'PREMIUM_AUTHORITY') {
                $strongText = $variant['content_text'] ?? null;
                break;
            }
        }
    }
    if (!$strongText) {
        $strongText = $cvDownload['premium_ats_compliant_text'] ?? $cvDownload['version_strong'] ?? null;
    }
@endphp

{{-- Report Title --}}
<div class="page-title">Optimized CV Report</div>
<div class="page-subtitle">AI-enhanced versions of your CV, tailored for maximum impact</div>

{{-- Before / After Score Cards (V4) --}}
@if(!empty($beforeScores) || !empty($afterScores))
<div class="section-title">Alignment Scores</div>
<table class="score-card-table">
    <tr>
        <td>
            <div class="score-card">
                <div class="score-label">ATS Alignment (Before)</div>
                <div class="score-value">
                    {{ $beforeScores['ats_alignment_0_100'] ?? 'N/A' }}
                    @if(isset($beforeScores['ats_alignment_0_100']))
                        <span class="score-suffix">/ 100</span>
                    @endif
                </div>
            </div>
        </td>
        <td>
            <div class="score-card">
                <div class="score-label">ATS Alignment (After)</div>
                <div class="score-value" style="color: #276749;">
                    {{ $afterScores['ats_alignment_0_100'] ?? 'N/A' }}
                    @if(isset($afterScores['ats_alignment_0_100']))
                        <span class="score-suffix">/ 100</span>
                    @endif
                </div>
            </div>
        </td>
    </tr>
    <tr>
        <td>
            <div class="score-card">
                <div class="score-label">Capability Alignment</div>
                <div class="score-value">
                    {{ $beforeScores['capability_alignment_0_100'] ?? 'N/A' }}
                    @if(isset($beforeScores['capability_alignment_0_100']))
                        <span class="score-suffix">/ 100</span>
                    @endif
                </div>
            </div>
        </td>
        <td>
            <div class="score-card">
                <div class="score-label">Role Readiness Index</div>
                <div class="score-value">
                    {{ $beforeScores['role_readiness_index_0_100'] ?? 'N/A' }}
                    @if(isset($beforeScores['role_readiness_index_0_100']))
                        <span class="score-suffix">/ 100</span>
                    @endif
                </div>
            </div>
        </td>
    </tr>
</table>
@endif

{{-- Conservative (ATS-Friendly) Version --}}
@if($conservativeText)
<div class="section-title">Conservative (ATS-Friendly) Version</div>
<div class="content-block">
    <div class="content-preformatted">{{ $conservativeText }}</div>
</div>
@else
<div class="section-title">Conservative (ATS-Friendly) Version</div>
<div class="content-block text-muted text-center">
    No ATS-friendly CV version available for this evaluation.
</div>
@endif

{{-- Page Break between versions --}}
<div class="page-break"></div>

{{-- Strong (Premium Authority) Version --}}
@if($strongText)
<div class="section-title">Strong (Premium Authority) Version</div>
<div class="content-block">
    <div class="content-preformatted">{{ $strongText }}</div>
</div>
@else
<div class="section-title">Strong (Premium Authority) Version</div>
<div class="content-block text-muted text-center">
    No premium authority CV version available for this evaluation.
</div>
@endif

{{-- CV Previews (if available) --}}
@php
    $previews = $contentJson['cv_previews'] ?? [];
@endphp

@if(!empty($previews))
<div class="page-break"></div>
<div class="section-title">CV Enhancement Previews</div>

@if(is_array($previews))
    @foreach($previews as $preview)
        @if(is_array($preview))
            <div class="cert-card" style="margin-bottom: 12px;">
                @if(!empty($preview['section']))
                    <div class="cert-name">{{ $preview['section'] }}</div>
                @endif
                @if(!empty($preview['before']))
                    <div style="margin-top: 6px;">
                        <span class="badge badge-warning">Before</span>
                        <div style="margin-top: 4px; font-size: 10px; color: #718096;">{{ $preview['before'] }}</div>
                    </div>
                @endif
                @if(!empty($preview['after']))
                    <div style="margin-top: 6px;">
                        <span class="badge badge-success">After</span>
                        <div style="margin-top: 4px; font-size: 10px; color: #1a202c;">{{ $preview['after'] }}</div>
                    </div>
                @endif
                @if(!empty($preview['why']))
                    <div class="cert-reason">{{ $preview['why'] }}</div>
                @endif
            </div>
        @elseif(is_string($preview))
            <table class="bullet-list">
                <tr>
                    <td class="bullet-marker">&bull;</td>
                    <td class="bullet-text">{{ $preview }}</td>
                </tr>
            </table>
        @endif
    @endforeach
@endif
@endif

@endsection
