export interface ReportTab {
  key: string;
  label: string;
}

/** The only sub-tab free users may view for each report type. */
export const FREE_CV_TAB_KEY = 'gap_analysis';
export const FREE_LINKEDIN_TAB_KEY = 'gaps';

export const CV_TABS: ReportTab[] = [
  { key: 'gap_analysis', label: "What's Missing" },
  { key: 'how_to_improve', label: 'What to Do Next' },
  { key: 'certifications', label: 'Core Skills & Learning' },
  { key: 'sample_cv', label: 'CV Preview' },
  { key: 'skill_gap', label: 'Role Readiness Report' },
  { key: 'confirm', label: 'Next Steps' },
];

export const LINKEDIN_TABS: ReportTab[] = [
  { key: 'gaps', label: 'Gaps' },
  { key: 'headlines', label: 'Headlines' },
  { key: 'about', label: 'About' },
  { key: 'experience', label: 'Experience' },
  { key: 'skills', label: 'Skills' },
  { key: 'action_plan', label: 'Action Plan' },
  { key: 'confirm', label: 'Next Steps' },
];

/** Maps report type -> sub-tab key -> JSON content keys that power the tab.
 *  Includes both RPT_V3 and RPT_V4 keys — missing keys are harmlessly ignored. */
export const TAB_JSON_KEYS: Record<string, Record<string, string[]>> = {
  CV: {
    gap_analysis: ['dimension_rows', 'gap_table', 'before_scores', 'summary_card'],
    how_to_improve: ['roadmap'],
    certifications: ['dimension_rows', 'gap_table'],
    sample_cv: ['cv_previews'],
    skill_gap: ['before_scores', 'after_scores', 'dimension_rows', 'gap_table', 'top_ats_keywords', 'role_readiness_report'],
    confirm: [],
  },
  LINKEDIN: {
    gaps: ['keyword_coverage_table', 'linkedin_visibility_scores', 'visibility_scores', 'gap_narrative', 'skills_missing_on_linkedin', 'experience_gaps', 'recruiter_keywords', 'summary_card', 'linkedin_data_status', 'needs_linkedin_data_banner'],
    headlines: ['headline_options'],
    about: ['about_short', 'about_long'],
    experience: ['experience_rewrites'],
    skills: ['skills_optimized'],
    action_plan: ['two_week_visibility_plan'],
    confirm: [],
  },
};
