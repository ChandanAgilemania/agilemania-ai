@extends('reports.layout')

@section('title', 'LinkedIn Optimization Plan')

@section('content')
@php
    $content = $report['content'] ?? [];

    // Detect V4 schema: content IS the linkedin_optimization object directly
    // Check for V4 specific keys
    $isV4 = isset($content['visibility_scores'])
         || isset($content['linkedin_visibility_scores'])
         || isset($content['gap_narrative'])
         || isset($content['headline_options']);

    if ($isV4) {
        // V4: content is the linkedin_optimization object
        $visibilityScores = $content['visibility_scores'] ?? $content['linkedin_visibility_scores'] ?? null;
        $gapNarrative = $content['gap_narrative'] ?? null;
        $skillsMissing = $content['skills_missing_on_linkedin'] ?? [];
        $experienceGaps = $content['experience_gaps'] ?? [];
        $recruiterKeywords = $content['recruiter_keywords'] ?? [];
        $headlineOptions = $content['headline_options'] ?? [];
        $aboutShort = $content['about_short'] ?? null;
        $aboutLong = $content['about_long'] ?? null;
        $experienceRewrites = $content['experience_rewrites'] ?? [];
        $skillsOptimized = $content['skills_optimized'] ?? [];
        $visibilityPlan = $content['two_week_visibility_plan'] ?? [];
    } else {
        // V1: content might be the linkedin_improvements object or contain it
        $li = $content['linkedin_improvements'] ?? $content;
        $gapSummary = $li['gap_summary'] ?? null;
        $rewriteSuggestions = $li['rewrite_suggestions'] ?? [];
        $visibilityPlan = $li['two_week_visibility_plan'] ?? [];
    }
@endphp

<div class="page-title">LinkedIn Optimization Plan</div>
<div class="page-subtitle">Actionable improvements to maximize your LinkedIn profile impact</div>

@if($isV4)
    {{-- ======================== V4 Schema ======================== --}}

    {{-- Visibility Scores --}}
    @if($visibilityScores)
    <div class="section-title">LinkedIn Visibility Score</div>
    <table class="score-card-table">
        <tr>
            <td>
                <div class="score-card">
                    <div class="score-label">Before Optimization</div>
                    <div class="score-value">
                        {{ $visibilityScores['before_0_100'] ?? 'N/A' }}
                        @if(isset($visibilityScores['before_0_100']))
                            <span class="score-suffix">/ 100</span>
                        @endif
                    </div>
                </div>
            </td>
            <td>
                <div class="score-card">
                    <div class="score-label">After Optimization</div>
                    <div class="score-value" style="color: #276749;">
                        {{ $visibilityScores['after_0_100'] ?? 'N/A' }}
                        @if(isset($visibilityScores['after_0_100']))
                            <span class="score-suffix">/ 100</span>
                        @endif
                    </div>
                </div>
            </td>
        </tr>
    </table>
    @endif

    {{-- Gap Narrative --}}
    @if($gapNarrative)
    <div class="section-title">Gap Analysis</div>
    <div class="content-block">{{ $gapNarrative }}</div>
    @endif

    {{-- Skills Missing on LinkedIn --}}
    @if(!empty($skillsMissing))
    <div class="section-title">Skills Missing on LinkedIn</div>
    <table class="roadmap-table">
        <tr>
            <th>Skill</th>
            <th>Found in CV</th>
            <th>Add to Section</th>
        </tr>
        @foreach($skillsMissing as $item)
        <tr>
            <td style="font-weight: bold;">{{ $item['skill'] ?? '' }}</td>
            <td style="font-size: 10px;">{{ $item['found_in_cv'] ?? '' }}</td>
            <td><span class="badge badge-info">{{ $item['add_to_section'] ?? '' }}</span></td>
        </tr>
        @endforeach
    </table>
    @endif

    {{-- Experience Gaps --}}
    @if(!empty($experienceGaps))
    <div class="section-title">Experience Details Missing</div>
    @foreach($experienceGaps as $gap)
        <div class="cert-card" style="margin-bottom: 10px;">
            <div class="cert-name">{{ $gap['achievement'] ?? '' }}</div>
            @if(!empty($gap['role_context']))
                <div class="cert-provider">{{ $gap['role_context'] }}</div>
            @endif
            @if(!empty($gap['action_recommendation']))
                <div class="cert-reason">{{ $gap['action_recommendation'] }}</div>
            @endif
        </div>
    @endforeach
    @endif

    {{-- Recruiter Keywords --}}
    @if(!empty($recruiterKeywords))
    <div class="section-title">Keywords for Recruiter Visibility</div>
    <table class="roadmap-table">
        <tr>
            <th>Keyword</th>
            <th style="width: 80px;">Importance</th>
            <th>Where to Place</th>
        </tr>
        @foreach($recruiterKeywords as $kw)
        <tr>
            <td style="font-weight: bold;">{{ $kw['keyword'] ?? '' }}</td>
            <td>
                @php
                    $imp = strtolower($kw['importance'] ?? '');
                    $impClass = $imp === 'high' ? 'badge-error' : 'badge-warning';
                @endphp
                <span class="badge {{ $impClass }}">{{ $kw['importance'] ?? '' }}</span>
            </td>
            <td style="font-size: 10px;">{{ $kw['where_to_place'] ?? '' }}</td>
        </tr>
        @endforeach
    </table>
    @endif

    {{-- Headline Options --}}
    @if(!empty($headlineOptions))
    <div class="page-break"></div>
    <div class="section-title">Headline Options</div>
    <table class="bullet-list">
        @foreach($headlineOptions as $index => $headline)
        <tr>
            <td class="bullet-marker">{{ $index + 1 }}.</td>
            <td class="bullet-text">{{ $headline }}</td>
        </tr>
        @endforeach
    </table>
    @endif

    {{-- About Sections --}}
    @if($aboutShort || $aboutLong)
    <div class="section-title">About Section</div>
    @if($aboutShort)
        <div class="subsection-title">Short Version</div>
        <div class="content-block">{{ $aboutShort }}</div>
    @endif
    @if($aboutLong)
        <div class="subsection-title">Full Version</div>
        <div class="content-block">{{ $aboutLong }}</div>
    @endif
    @endif

    {{-- Experience Rewrites --}}
    @if(!empty($experienceRewrites))
    <div class="page-break"></div>
    <div class="section-title">Experience Rewrites</div>
    @foreach($experienceRewrites as $exp)
        <div class="cert-card" style="margin-bottom: 12px;">
            <div class="cert-name">{{ $exp['role_title'] ?? '' }}</div>
            @if(!empty($exp['company']))
                <div class="cert-provider">{{ $exp['company'] }}</div>
            @endif
            @if(!empty($exp['rewrite_bullets']))
                <div style="margin-top: 6px;">
                    <table class="bullet-list">
                        @foreach($exp['rewrite_bullets'] as $bullet)
                        <tr>
                            <td class="bullet-marker">&bull;</td>
                            <td class="bullet-text">{{ $bullet }}</td>
                        </tr>
                        @endforeach
                    </table>
                </div>
            @endif
        </div>
    @endforeach
    @endif

    {{-- Optimized Skills --}}
    @if(!empty($skillsOptimized['pinned_top_15'] ?? []))
    <div class="section-title">Optimized Skills</div>
    <div class="subsection-title">Top 15 Pinned Skills</div>
    <div class="content-block">
        {{ implode(' &middot; ', $skillsOptimized['pinned_top_15']) }}
    </div>
    @if(!empty($skillsOptimized['grouped'] ?? []))
        @foreach($skillsOptimized['grouped'] as $group => $skills)
            <div class="subsection-title">{{ $group }}</div>
            <div class="content-block" style="font-size: 10px;">
                {{ implode(', ', $skills) }}
            </div>
        @endforeach
    @endif
    @endif

    {{-- Two-Week Visibility Plan --}}
    @if(!empty($visibilityPlan))
    <div class="page-break"></div>
    <div class="section-title">Two-Week Visibility Plan</div>

    @if(!empty($visibilityPlan['day_1_2_profile_changes'] ?? []))
        <div class="subsection-title">Day 1-2: Profile Changes</div>
        <table class="bullet-list">
            @foreach($visibilityPlan['day_1_2_profile_changes'] as $item)
            <tr>
                <td class="bullet-marker">&#10003;</td>
                <td class="bullet-text">{{ $item }}</td>
            </tr>
            @endforeach
        </table>
    @endif

    @if(!empty($visibilityPlan['five_posts'] ?? []))
        <div class="subsection-title">Content Plan (5 Posts)</div>
        @foreach($visibilityPlan['five_posts'] as $post)
            <div class="cert-card" style="margin-bottom: 8px;">
                <div class="cert-name">{{ $post['title'] ?? '' }}</div>
                @if(!empty($post['outline']))
                    <div style="margin-top: 4px;">
                        <table class="bullet-list">
                            @foreach($post['outline'] as $point)
                            <tr>
                                <td class="bullet-marker">&bull;</td>
                                <td class="bullet-text" style="font-size: 10px;">{{ $point }}</td>
                            </tr>
                            @endforeach
                        </table>
                    </div>
                @endif
            </div>
        @endforeach
    @endif

    @if(!empty($visibilityPlan['comment_strategy'] ?? []))
        <div class="subsection-title">Comment Strategy</div>
        @foreach($visibilityPlan['comment_strategy'] as $strategy)
            <div class="cert-card" style="margin-bottom: 8px;">
                <div class="cert-name">{{ $strategy['who_to_comment_on'] ?? '' }}</div>
                @if(!empty($strategy['topics']))
                    <div class="cert-reason">Topics: {{ implode(', ', $strategy['topics']) }}</div>
                @endif
            </div>
        @endforeach
    @endif

    @if(!empty($visibilityPlan['follow_up'] ?? []))
        <div class="subsection-title">Follow-Up Actions</div>
        <table class="bullet-list">
            @foreach($visibilityPlan['follow_up'] as $item)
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

    {{-- Gap Summary --}}
    @if($gapSummary)
    <div class="section-title">Gap Summary</div>
    @if(is_string($gapSummary))
        <div class="content-block">{{ $gapSummary }}</div>
    @elseif(is_array($gapSummary))
        @if(isset($gapSummary[0]) && is_string($gapSummary[0]))
            <table class="bullet-list">
                @foreach($gapSummary as $item)
                <tr>
                    <td class="bullet-marker">&bull;</td>
                    <td class="bullet-text">{{ $item }}</td>
                </tr>
                @endforeach
            </table>
        @elseif(isset($gapSummary[0]) && is_array($gapSummary[0]))
            <table class="item-list">
                @foreach($gapSummary as $item)
                <tr>
                    <td class="item-code">
                        @php
                            $severity = $item['severity'] ?? $item['priority'] ?? null;
                            $severityClass = match(strtolower($severity ?? '')) {
                                'high', 'critical' => 'badge-error',
                                'medium' => 'badge-warning',
                                'low' => 'badge-success',
                                default => 'badge-info',
                            };
                        @endphp
                        @if(!empty($item['section']) || !empty($item['area']))
                            <span class="badge {{ $severityClass }}">{{ $item['section'] ?? $item['area'] ?? '' }}</span>
                        @endif
                    </td>
                    <td class="item-description">
                        {{ $item['gap'] ?? $item['description'] ?? $item['issue'] ?? 'N/A' }}
                        @if(!empty($item['recommendation']))
                            <div class="item-meta">Recommendation: {{ $item['recommendation'] }}</div>
                        @endif
                    </td>
                </tr>
                @endforeach
            </table>
        @else
            <table class="item-list">
                @foreach($gapSummary as $key => $value)
                <tr>
                    <td class="item-code">{{ ucfirst(str_replace('_', ' ', $key)) }}</td>
                    <td class="item-description">
                        @if(is_string($value))
                            {{ $value }}
                        @elseif(is_array($value))
                            {{ json_encode($value) }}
                        @else
                            {{ $value ?? 'N/A' }}
                        @endif
                    </td>
                </tr>
                @endforeach
            </table>
        @endif
    @endif
    @endif

    {{-- Rewrite Suggestions --}}
    @if(!empty($rewriteSuggestions))
    <div class="section-title">Rewrite Suggestions</div>

    @foreach($rewriteSuggestions as $suggestion)
        @if(is_array($suggestion))
            <div class="cert-card" style="margin-bottom: 12px;">
                @if(!empty($suggestion['section']) || !empty($suggestion['field']))
                    <div class="cert-name">{{ $suggestion['section'] ?? $suggestion['field'] ?? '' }}</div>
                @endif

                @if(!empty($suggestion['current']) || !empty($suggestion['before']))
                    <div style="margin-top: 6px;">
                        <span class="badge badge-warning">Current</span>
                        <div style="margin-top: 4px; font-size: 10px; color: #718096;">{{ $suggestion['current'] ?? $suggestion['before'] ?? '' }}</div>
                    </div>
                @endif

                @if(!empty($suggestion['suggested']) || !empty($suggestion['after']) || !empty($suggestion['rewrite']))
                    <div style="margin-top: 6px;">
                        <span class="badge badge-success">Suggested</span>
                        <div style="margin-top: 4px; font-size: 10px; color: #1a202c;">{{ $suggestion['suggested'] ?? $suggestion['after'] ?? $suggestion['rewrite'] ?? '' }}</div>
                    </div>
                @endif

                @if(!empty($suggestion['why']) || !empty($suggestion['reason']))
                    <div class="cert-reason">{{ $suggestion['why'] ?? $suggestion['reason'] ?? '' }}</div>
                @endif
            </div>
        @elseif(is_string($suggestion))
            <table class="bullet-list">
                <tr>
                    <td class="bullet-marker">&bull;</td>
                    <td class="bullet-text">{{ $suggestion }}</td>
                </tr>
            </table>
        @endif
    @endforeach
    @endif

    {{-- Two-Week Visibility Plan --}}
    @if(!empty($visibilityPlan))
    <div class="page-break"></div>
    <div class="section-title">Two-Week Visibility Plan</div>

    @if(is_string($visibilityPlan))
        <div class="content-block">{{ $visibilityPlan }}</div>
    @elseif(is_array($visibilityPlan) && isset($visibilityPlan[0]) && is_array($visibilityPlan[0]))
        <table class="roadmap-table">
            <tr>
                <th style="width: 70px;">Day</th>
                <th>Activity</th>
                <th style="width: 90px;">Type</th>
            </tr>
            @foreach($visibilityPlan as $day)
            <tr>
                <td>
                    @if(!empty($day['day']))
                        Day {{ $day['day'] }}
                    @elseif(!empty($day['date']))
                        {{ $day['date'] }}
                    @elseif(!empty($day['week']))
                        Week {{ $day['week'] }}
                    @else
                        N/A
                    @endif
                </td>
                <td>
                    {{ $day['activity'] ?? $day['action'] ?? $day['task'] ?? $day['description'] ?? 'N/A' }}
                    @if(!empty($day['details']))
                        <div class="item-meta">{{ $day['details'] }}</div>
                    @endif
                    @if(!empty($day['tip']))
                        <div class="item-meta">Tip: {{ $day['tip'] }}</div>
                    @endif
                </td>
                <td>
                    @if(!empty($day['type']) || !empty($day['category']))
                        <span class="badge badge-info">{{ $day['type'] ?? $day['category'] ?? '' }}</span>
                    @else
                        &mdash;
                    @endif
                </td>
            </tr>
            @endforeach
        </table>
    @elseif(is_array($visibilityPlan) && isset($visibilityPlan[0]) && is_string($visibilityPlan[0]))
        <table class="bullet-list">
            @foreach($visibilityPlan as $index => $item)
            <tr>
                <td class="bullet-marker">{{ $index + 1 }}.</td>
                <td class="bullet-text">{{ $item }}</td>
            </tr>
            @endforeach
        </table>
    @else
        @foreach($visibilityPlan as $key => $value)
            <div class="subsection-title">{{ ucfirst(str_replace('_', ' ', $key)) }}</div>
            @if(is_string($value))
                <div class="content-block">{{ $value }}</div>
            @elseif(is_array($value))
                <table class="bullet-list">
                    @foreach($value as $item)
                    <tr>
                        <td class="bullet-marker">&bull;</td>
                        <td class="bullet-text">
                            @if(is_array($item))
                                {{ $item['activity'] ?? $item['action'] ?? $item['task'] ?? json_encode($item) }}
                            @else
                                {{ $item }}
                            @endif
                        </td>
                    </tr>
                    @endforeach
                </table>
            @endif
        @endforeach
    @endif
    @endif
@endif

@endsection
