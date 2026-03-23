export type UserRole = 'free' | 'pro' | 'pro_plus' | 'elite' | 'admin';

export interface FocusAreaOption {
  id: number;
  code: string;
  name: string;
}

export interface User {
  id: number;
  name: string;
  email: string;
  email_verified_at: string | null;
  role: UserRole;
  credits: number;
  avatar: string | null;
  provider: string | null;
  linkedin_url: string | null;
  profile_status: UserProfileStatus | null;
  has_evaluation: boolean;
  created_at: string;
  updated_at: string;
}

export interface LoginRequest {
  email: string;
  password: string;
}

export interface RegisterRequest {
  name: string;
  email: string;
  password: string;
  password_confirmation: string;
  linkedin_url?: string;
}

export interface AuthResponse {
  message: string;
  user: User;
  token: string;
  token_type: string;
}

export interface UserResponse {
  user: User;
}

export interface MessageResponse {
  message: string;
}

export interface ValidationError {
  message: string;
  errors: Record<string, string[]>;
}

export interface OAuthRedirectResponse {
  redirect_url: string;
}

export interface CreditsResponse {
  credits: number;
  role: UserRole;
  transactions: CreditTransaction[];
}

export interface CreditTransaction {
  id: number;
  user_id: number;
  amount: number;
  balance_after: number;
  type: string;
  description: string | null;
  admin_id: number | null;
  created_at: string;
  updated_at: string;
}

export interface AdminUsersResponse {
  users: User[];
  pagination: {
    current_page: number;
    last_page: number;
    per_page: number;
    total: number;
  };
}

export interface AdminUserDetailResponse {
  user: User;
  recent_transactions: CreditTransaction[];
}

export interface AdminStatsResponse {
  total_users: number;
  users_by_role: {
    free: number;
    pro: number;
    pro_plus: number;
    elite: number;
    admin: number;
  };
  total_credits_in_circulation: number;
  users_with_oauth: number;
  recent_signups: number;
}

// Onboarding interfaces
export interface OnboardingFormData {
  focusArea: string;
  linkedinUrl: string;
  targetRole: string;
  location: string;
}

export interface ParsedProfileData {
  parsed_name: string | null;
  parsed_age: string | null;
  parsed_phone: string | null;
  parsed_mobile_country_code: string | null;
  parsed_email: string | null;
  parsed_experience_years: number | null;
  parsed_qualification: string | null;
  parsed_institute: string | null;
  parsed_job_title: string | null;
  parsed_certifications: string[] | null;
}

export type UserProfileStatus = 'pending' | 'parsed' | 'confirmed';

export interface UserProfile {
  id: number;
  user_id: number;
  linkedin_url: string | null;
  cv_path: string | null;
  photo_path: string | null;
  focus_area: string | null;
  target_role: string | null;
  location: string | null;
  parsed_name: string | null;
  parsed_age: string | null;
  parsed_phone: string | null;
  parsed_mobile_country_code: string | null;
  parsed_email: string | null;
  parsed_experience_years: number | null;
  parsed_qualification: string | null;
  parsed_institute: string | null;
  parsed_job_title: string | null;
  parsed_certifications: string[] | null;
  status: UserProfileStatus;
  created_at: string;
  updated_at: string;
}

export interface ParsedProfileResponse {
  message: string;
  profile: UserProfile;
}

export interface OnboardingSubmitResponse {
  message: string;
  profile: UserProfile;
}

export interface LinkedinUrlUpdateResponse {
  message: string;
  linkedin_url: string;
}

// Evaluation interfaces
export interface EvaluationScores {
  rri: number;
  rri_adjusted: number;
  ats_score: number;
  evidence_score: number;
  framework_score: number;
  ai_index: number;
  market_fit: number;
}

export interface DimensionScore {
  id: number;
  dimension_id: number;
  dimension_code: string;
  dimension_name: string;
  ats_match_cv: number;
  ats_match_li: number;
  evidence_cv: number;
  evidence_li: number;
  fw_listed: number;
  fw_applied: number;
  value_signal: string;
  jd_weight: number;
  required_level: string;
  must_have: boolean;
  final_dimension_score: number;
  gap_type: string | null;
  rec_short: string | null;
  rec_near: string | null;
  rec_long: string | null;
}

export interface EvaluationData {
  id: number;
  user_id: number;
  focus_area_id: number;
  target_role: string;
  target_country: string;
  scores: EvaluationScores;
  detected_level: string | null;
  target_level: string | null;
  confidence: string;
  candidate_fact_pack: Record<string, unknown> | null;
  risk_flags: Record<string, unknown> | null;
  dimension_scores: DimensionScore[];
  reports_count: number;
  created_at: string;
  updated_at: string;
}

export interface StrengthGapItem {
  dimension_code?: string;
  dimension_name?: string;
  why?: string;
  gap_type?: string;
}

export interface SkillGapSummary {
  title: string | null;
  executive_summary_bullets: string[];
  scores: Record<string, number>;
  strengths: (StrengthGapItem | string)[];
  critical_gaps: (StrengthGapItem | string)[];
}

export interface ReportPreview {
  available: boolean;
  skill_gap_summary?: SkillGapSummary;
  cv_previews?: {
    preview_a: string;
    preview_b: string;
  } | null;
  linkedin_gap_summary?: Record<string, unknown> | null;
}

export interface EvaluationResponse {
  message: string;
  from_cache: boolean;
  evaluation: EvaluationData;
  report_preview: ReportPreview;
}

export interface EvaluationStatusResponse {
  has_evaluation: boolean;
  evaluation_id: number | null;
  status: 'pending' | 'running' | 'completed' | 'failed' | null;
  progress_step: string | null;
  error_message?: string | null;
  summary: {
    rri: number;
    ats_score: number;
    ai_index: number;
    market_fit: number;
    confidence: string;
    dimension_count: number;
    report_count: number;
  } | null;
  created_at: string | null;
}

export interface EvaluationStartedResponse {
  message: string;
  evaluation_id: number;
  status: string;
  progress_step: string;
}

export interface DownloadResponse {
  message: string;
  credits_remaining: number;
  report: {
    report_type: string;
    content: Record<string, unknown>;
    cv_variants?: {
      variant: string;
      content_text: string;
    }[];
  };
}

// RPT_V3 Report interfaces
export interface ReportViewResponse {
  report_type: string;
  version: string;
  content: Record<string, unknown>;
  cv_variants?: { variant: string; content_text: string }[];
}

export interface GapTableEntry {
  dimension_code: string;
  dimension_name: string;
  evidence_level: string;
  expected_evidence: string;
  what_is_missing: string;
  // RPT_V3 fields
  whats_missing?: string;
  short_term_fix: string;
  near_term_plan: string;
  long_term_proof_builder: string;
  suggested_certifications: string;
  agilemania_mapping: string;
  mentoring_option: string;
  content_portfolio_idea: string;
  // RPT_V4 additional fields
  present?: boolean;
  evidence_strength_label?: string;
  core_skill?: string;
  learning_suggestion?: string;
  optional_certification?: string;
}

export interface CvOptimizationReport {
  before_scores: {
    ats_alignment_0_100: number;
    capability_alignment_0_100: number;
    role_readiness_index_0_100: number;
  };
  after_scores?: {
    ats_alignment_0_100: number;
    capability_alignment_0_100: number;
    role_readiness_index_0_100: number;
  };
  top_ats_keywords: { keyword: string; priority: string; where_to_add: string }[];
  gap_table: GapTableEntry[];
  roadmap: {
    short_term_0_2w: string[];
    near_term_2_12w: string[];
    long_term_3_12m: string[];
  };
  cv_previews: { preview_a: string; preview_b: string };
  cv_download: { version_conservative: string; version_strong: string };
}

export interface LinkedinOptimizationReport {
  headline_options: string[];
  about_short: string;
  about_long: string;
  experience_rewrites: { role_title: string; company: string; rewrite_bullets: string[] }[];
  skills_optimized: {
    pinned_top_15: string[];
    grouped: Record<string, string[]>;
  };
  keyword_coverage_table: { keyword: string; present: boolean; where_to_add: string; exact_phrase: string }[];
  two_week_visibility_plan: {
    day_1_2_profile_changes: string[];
    five_posts: { title: string; outline: string[] }[];
    comment_strategy: { who_to_comment_on: string; topics: string[] }[];
    follow_up: string[];
  };
}

// Shared role display helpers
export function getRoleLabel(role: UserRole | string | undefined): string {
  switch (role) {
    case 'admin': return 'Admin';
    case 'elite': return 'Elite';
    case 'pro_plus': return 'Pro+';
    case 'pro': return 'Pro';
    default: return 'Free';
  }
}

export function getRoleBadgeClass(role: UserRole | string | undefined): string {
  switch (role) {
    case 'admin': return 'role-badge--admin';
    case 'elite': return 'role-badge--elite';
    case 'pro_plus': return 'role-badge--pro-plus';
    case 'pro': return 'role-badge--pro';
    default: return 'role-badge--free';
  }
}

// Payment interfaces
export interface CreateOrderResponse {
  order_id: string;
  amount: number;
  currency: string;
  key_id: string;
  user_name: string;
  user_email: string;
}

export interface RazorpayVerifyRequest {
  razorpay_order_id: string;
  razorpay_payment_id: string;
  razorpay_signature: string;
}

export interface VerifyPaymentResponse {
  message: string;
  user: User;
  credits_remaining: number;
}

// Career Risk Scanner interfaces
export interface CrsOption {
  label: string;
}

export interface CrsQuestion {
  id: number;
  question_number: number;
  question_text: string;
  options: CrsOption[];
  is_optional: boolean;
}

export interface CrsSection {
  section_number: number;
  section_name: string;
  questions: CrsQuestion[];
}

export interface CrsQuestionsResponse {
  sections: CrsSection[];
}

export interface CrsSubmitResponse {
  message: string;
  scan_id: number;
  status: string;
  scores: CrsScores;
}

export interface CrsScores {
  d1: number;
  d2: number;
  d3: number;
  d4: number;
  d5: number;
  d6: number;
  final_risk_score: number;
  risk_band: string;
}

export interface CrsScanStatusResponse {
  has_scan: boolean;
  scan_id: number | null;
  status: 'pending' | 'running' | 'completed' | 'failed' | null;
  error_message?: string | null;
  scores?: CrsScores;
  created_at: string | null;
}

export interface CrsDimensionAnalysis {
  dimension: string;
  score: number;
  interpretation: string;
  signals: string[];
}

export interface CrsRiskDriver {
  dimension: string;
  score: number;
  why: string;
  trend: string;
}

export interface CrsProtectiveStrength {
  dimension: string;
  score: number;
  why: string;
}

export interface CrsReport {
  executive_summary: string;
  dimension_analysis: CrsDimensionAnalysis[];
  top_risk_drivers: CrsRiskDriver[];
  protective_strengths: CrsProtectiveStrength[];
  career_implication: string;
  portfolio_visibility: string;
  plan_90_days: {
    month_1: string[];
    month_2: string[];
    month_3: string[];
  };
  risk_trajectory: string;
  confidence_note: string;
}

export interface CrsScanResult {
  scan_id: number;
  status: string;
  answers: Record<number, number>;
  scores: CrsScores;
  top_risk_drivers: { dimension: string; score: number }[];
  protective_strengths: { dimension: string; score: number }[];
  confidence_signal: string | null;
  report: CrsReport | null;
  created_at: string;
  completed_at: string | null;
}

// --- Generated CV (Premium CV) ---

export interface GenerateCvTriggerResponse {
  message: string;
  generated_cv_id: number;
  status: string;
  already_exists?: boolean;
}

export interface GeneratedCvStatusResponse {
  has_generated_cv: boolean;
  generated_cv_id: number | null;
  status: 'pending' | 'running' | 'completed' | 'failed' | null;
  progress_step: string | null;
  error_message?: string | null;
}

export interface GeneratedCvResponse {
  generated_cv_id: number;
  evaluation_id: number;
  status: string;
  content_json: Record<string, unknown> | null;
  final_cv_text: string | null;
}

// --- Learning Goals (Next Steps tab) ---

export interface LearningGoalsResponse {
  has_data: boolean;
  focus_area_name: string | null;
  learning: {
    core: string[];
    agile: string[];
    ai: string[];
  } | null;
  mentoring: string | null;
  coaching: string | null;
}

// --- Career Narrative Builder ---

export interface NarrativeBuildTriggerResponse {
  message: string;
  narrative_build_id: number;
  status: string;
  already_exists?: boolean;
}

export interface NarrativeBuildStatusResponse {
  has_narrative: boolean;
  narrative_build_id: number | null;
  status: 'pending' | 'running' | 'completed' | 'failed' | null;
  progress_step: string | null;
  error_message?: string | null;
}

export interface NarrativeBuildResponse {
  narrative_build_id: number;
  evaluation_id: number;
  status: string;
  narrative_json: NarrativeContent | null;
}

export interface NarrativeContent {
  market_position: {
    level: string;
    summary: string;
    top_strengths: string[];
    top_gaps: string[];
  };
  career_identity: string;
  positioning_statement: string;
  elevator_pitch: string;
  career_story: string;
  strength_narrative: string[];
  gap_narrative: string[];
  differentiation: string;
  interview_answers: {
    tell_me_about_yourself: string;
    why_should_we_hire_you: string;
    top_strength: string;
  };
  personal_brand_themes: string[];
  content_angles: { title: string; outline: string[] }[];
}
