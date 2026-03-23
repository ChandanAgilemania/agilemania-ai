@extends('reports.layout')

@section('title', 'Skill Gap Analysis Report')

@section('content')
@php
    $content = $report['content'] ?? [];
    $schemaVersion = $content['meta']['version'] ?? '';
    $isV4 = in_array($schemaVersion, ['RPT_V3', 'RPT_V4'], true);
@endphp

@if($isV4)
    {{-- ======================== V4 / V3 Schema ======================== --}}
    @php
        $cvOpt = $content['cv_optimization'] ?? [];
        $beforeScores = $cvOpt['before_scores'] ?? [];
        $afterScores = $cvOpt['after_scores'] ?? [];
        $dimensionRows = $cvOpt['dimension_rows'] ?? $cvOpt['gap_table'] ?? [];
        $atsKeywords = $cvOpt['top_ats_keywords'] ?? [];
        $roadmap = $cvOpt['roadmap'] ?? [];
        $roleReadiness = $cvOpt['role_readiness_report'] ?? [];
    @endphp

    <div class="page-title">Role Readiness Report</div>
    <div class="page-subtitle">Comprehensive skill gap analysis with before/after projections</div>

    {{-- Before / After Score Cards --}}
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

    {{-- Role Readiness Summary --}}
    @if(!empty($roleReadiness))
    <div class="section-title">Role Readiness Summary</div>
    @if(!empty($roleReadiness['summary']))
        <div class="content-block">{{ $roleReadiness['summary'] }}</div>
    @endif
    @if(!empty($roleReadiness['key_findings']))
        <div class="subsection-title">Key Findings</div>
        <table class="bullet-list">
            @foreach($roleReadiness['key_findings'] as $finding)
            <tr>
                <td class="bullet-marker">&bull;</td>
                <td class="bullet-text">{{ $finding }}</td>
            </tr>
            @endforeach
        </table>
    @endif
    @endif

    {{-- Dimension Gap Table --}}
    @if(!empty($dimensionRows))
    <div class="section-title">Dimension Gap Analysis</div>
    <table class="roadmap-table">
        <tr>
            <th>Dimension</th>
            <th style="width: 80px;">Evidence</th>
            <th>What's Missing</th>
            <th>Near Term Plan</th>
        </tr>
        @foreach($dimensionRows as $row)
        <tr>
            <td style="font-weight: bold;">{{ $row['dimension_name'] ?? 'N/A' }}</td>
            <td>
                @php
                    $level = strtolower($row['evidence_level'] ?? '');
                    $evidenceClass = match($level) {
                        'strong' => 'badge-success',
                        'moderate' => 'badge-warning',
                        default => 'badge-error',
                    };
                @endphp
                <span class="badge {{ $evidenceClass }}">{{ $row['evidence_level'] ?? 'N/A' }}</span>
            </td>
            <td style="font-size: 10px;">{{ $row['whats_missing'] ?? $row['what_is_missing'] ?? '' }}</td>
            <td style="font-size: 10px;">{{ $row['near_term_plan'] ?? '' }}</td>
        </tr>
        @endforeach
    </table>
    @endif

    {{-- Top ATS Keywords --}}
    @if(!empty($atsKeywords))
    <div class="section-title">Top ATS Keywords</div>
    <table class="roadmap-table">
        <tr>
            <th>Keyword</th>
            <th style="width: 80px;">Priority</th>
            <th>Where to Add</th>
        </tr>
        @foreach($atsKeywords as $kw)
        <tr>
            <td style="font-weight: bold;">{{ $kw['keyword'] ?? '' }}</td>
            <td>
                @php
                    $priority = strtolower($kw['priority'] ?? '');
                    $priorityClass = match($priority) {
                        'high' => 'badge-error',
                        'medium' => 'badge-warning',
                        default => 'badge-success',
                    };
                @endphp
                <span class="badge {{ $priorityClass }}">{{ $kw['priority'] ?? '' }}</span>
            </td>
            <td style="font-size: 10px;">{{ $kw['where_to_add'] ?? '' }}</td>
        </tr>
        @endforeach
    </table>
    @endif

    {{-- Roadmap --}}
    @if(!empty($roadmap))
    <div class="page-break"></div>
    <div class="section-title">Improvement Roadmap</div>

    @if(!empty($roadmap['short_term_0_2w']))
        <div class="subsection-title">Short Term (0-2 weeks)</div>
        <table class="bullet-list">
            @foreach($roadmap['short_term_0_2w'] as $item)
            <tr>
                <td class="bullet-marker">&#10003;</td>
                <td class="bullet-text">{{ $item }}</td>
            </tr>
            @endforeach
        </table>
    @endif

    @if(!empty($roadmap['near_term_2_12w']))
        <div class="subsection-title">Near Term (2-12 weeks)</div>
        <table class="bullet-list">
            @foreach($roadmap['near_term_2_12w'] as $item)
            <tr>
                <td class="bullet-marker">&#10003;</td>
                <td class="bullet-text">{{ $item }}</td>
            </tr>
            @endforeach
        </table>
    @endif

    @if(!empty($roadmap['long_term_3_12m']))
        <div class="subsection-title">Long Term (3-12 months)</div>
        <table class="bullet-list">
            @foreach($roadmap['long_term_3_12m'] as $item)
            <tr>
                <td class="bullet-marker">&#10003;</td>
                <td class="bullet-text">{{ $item }}</td>
            </tr>
            @endforeach
        </table>
    @endif
    @endif

@else
    {{-- ======================== Legacy V1 Schema ======================== --}}
    @php
        $sgr = $content['skill_gap_report'] ?? [];
        $scores = $sgr['scores'] ?? [];
        $bullets = $sgr['executive_summary_bullets'] ?? [];
        $strengths = $sgr['strengths'] ?? [];
        $gaps = $sgr['critical_gaps'] ?? [];
        $roadmap = $sgr['roadmap'] ?? [];
        $certs = $sgr['suggested_certifications'] ?? [];
    @endphp

    <div class="page-title">Skill Gap Analysis Report</div>
    <div class="page-subtitle">{{ $sgr['title'] ?? 'Role Readiness Assessment' }}</div>

    {{-- Score Cards (2x2 table) --}}
    @if(!empty($scores))
    <div class="section-title">Key Scores</div>
    <table class="score-card-table">
        <tr>
            <td>
                <div class="score-card">
                    <div class="score-label">Role Readiness Index (RRI)</div>
                    <div class="score-value">
                        {{ $scores['rri'] ?? $scores['role_readiness_index'] ?? 'N/A' }}
                        @if(isset($scores['rri']) || isset($scores['role_readiness_index']))
                            <span class="score-suffix">/ 100</span>
                        @endif
                    </div>
                </div>
            </td>
            <td>
                <div class="score-card">
                    <div class="score-label">ATS Compatibility Score</div>
                    <div class="score-value">
                        {{ $scores['ats_score'] ?? $scores['ats'] ?? 'N/A' }}
                        @if(isset($scores['ats_score']) || isset($scores['ats']))
                            <span class="score-suffix">/ 100</span>
                        @endif
                    </div>
                </div>
            </td>
        </tr>
        <tr>
            <td>
                <div class="score-card">
                    <div class="score-label">AI Readiness Index</div>
                    <div class="score-value">
                        {{ $scores['ai_index'] ?? $scores['ai_readiness_index'] ?? 'N/A' }}
                        @if(isset($scores['ai_index']) || isset($scores['ai_readiness_index']))
                            <span class="score-suffix">/ 100</span>
                        @endif
                    </div>
                </div>
            </td>
            <td>
                <div class="score-card">
                    <div class="score-label">Market Fit</div>
                    <div class="score-value">
                        {{ $scores['market_fit'] ?? 'N/A' }}
                        @if(isset($scores['market_fit']))
                            <span class="score-suffix">/ 100</span>
                        @endif
                    </div>
                </div>
            </td>
        </tr>
    </table>
    @endif

    {{-- Executive Summary --}}
    @if(!empty($bullets))
    <div class="section-title">Executive Summary</div>
    <table class="bullet-list">
        @foreach($bullets as $bullet)
        <tr>
            <td class="bullet-marker">&bull;</td>
            <td class="bullet-text">{{ $bullet }}</td>
        </tr>
        @endforeach
    </table>
    @endif

    {{-- Key Strengths --}}
    @if(!empty($strengths))
    <div class="section-title">Key Strengths</div>
    <table class="item-list">
        @foreach($strengths as $strength)
        <tr>
            <td class="item-code">
                <span class="badge badge-success">{{ $strength['dimension_code'] ?? 'N/A' }}</span>
            </td>
            <td class="item-description">
                {{ $strength['why'] ?? $strength['description'] ?? 'N/A' }}
                @if(!empty($strength['dimension_name']))
                    <div class="item-meta">{{ $strength['dimension_name'] }}</div>
                @endif
            </td>
        </tr>
        @endforeach
    </table>
    @endif

    {{-- Critical Gaps --}}
    @if(!empty($gaps))
    <div class="page-break"></div>
    <div class="section-title">Critical Gaps</div>
    <table class="item-list">
        @foreach($gaps as $gap)
        <tr>
            <td class="item-code">
                @php
                    $gapBadgeClass = match($gap['gap_type'] ?? '') {
                        'Missing' => 'badge-error',
                        'Weak evidence' => 'badge-warning',
                        default => 'badge-warning',
                    };
                @endphp
                <span class="badge {{ $gapBadgeClass }}">{{ $gap['dimension_code'] ?? 'N/A' }}</span>
            </td>
            <td class="item-description">
                {{ $gap['why'] ?? $gap['description'] ?? 'N/A' }}
                @if(!empty($gap['gap_type']))
                    <div class="item-meta">Gap Type: {{ $gap['gap_type'] }}</div>
                @endif
                @if(!empty($gap['dimension_name']))
                    <div class="item-meta">{{ $gap['dimension_name'] }}</div>
                @endif
            </td>
        </tr>
        @endforeach
    </table>
    @endif

    {{-- Roadmap --}}
    @if(!empty($roadmap))
    <div class="section-title">Improvement Roadmap</div>
    @if(is_array($roadmap) && isset($roadmap[0]) && is_array($roadmap[0]))
        <table class="roadmap-table">
            <tr>
                <th style="width: 80px;">Timeline</th>
                <th>Action</th>
                <th style="width: 100px;">Priority</th>
            </tr>
            @foreach($roadmap as $item)
            <tr>
                <td>{{ $item['timeline'] ?? $item['week'] ?? $item['phase'] ?? 'N/A' }}</td>
                <td>
                    {{ $item['action'] ?? $item['task'] ?? $item['description'] ?? 'N/A' }}
                    @if(!empty($item['dimension_code']))
                        <div class="item-meta">Dimension: {{ $item['dimension_code'] }}</div>
                    @endif
                </td>
                <td>
                    @if(!empty($item['priority']))
                        @php
                            $priorityClass = match(strtolower($item['priority'])) {
                                'high', 'critical' => 'badge-error',
                                'medium' => 'badge-warning',
                                'low' => 'badge-success',
                                default => 'badge-info',
                            };
                        @endphp
                        <span class="badge {{ $priorityClass }}">{{ $item['priority'] }}</span>
                    @else
                        N/A
                    @endif
                </td>
            </tr>
            @endforeach
        </table>
    @elseif(is_string($roadmap))
        <div class="content-block">{{ $roadmap }}</div>
    @endif
    @endif

    {{-- Suggested Certifications --}}
    @if(!empty($certs))
    <div class="section-title">Suggested Certifications</div>
    @foreach($certs as $cert)
        @if(is_array($cert))
            <div class="cert-card">
                <div class="cert-name">{{ $cert['name'] ?? $cert['title'] ?? 'N/A' }}</div>
                @if(!empty($cert['provider']) || !empty($cert['issuer']))
                    <div class="cert-provider">Provider: {{ $cert['provider'] ?? $cert['issuer'] ?? '' }}</div>
                @endif
                @if(!empty($cert['reason']) || !empty($cert['why']))
                    <div class="cert-reason">{{ $cert['reason'] ?? $cert['why'] ?? '' }}</div>
                @endif
            </div>
        @elseif(is_string($cert))
            <table class="bullet-list">
                <tr>
                    <td class="bullet-marker">&bull;</td>
                    <td class="bullet-text">{{ $cert }}</td>
                </tr>
            </table>
        @endif
    @endforeach
    @endif
@endif

@endsection
