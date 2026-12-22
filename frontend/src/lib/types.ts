/** Bentuk data API. Sumber kebenaran: docs/API_DOCUMENTATION.md. */

export type Permission =
  | 'questions.view' | 'questions.manage' | 'questions.generate' | 'questions.review'
  | 'catalog.manage' | 'sessions.monitor' | 'results.view' | 'reports.view'
  | 'users.manage' | 'settings.manage' | 'audit.view'
export type Role = 'peserta' | 'editor' | 'peninjau' | 'admin'
export type CategoryCode = string
export type ScoringMethod = 'binary' | 'weighted'
export type Difficulty = 'easy' | 'medium' | 'hard'
export type Mode = 'practice' | 'tryout' | 'pressure'
export type SessionStatus = 'in_progress' | 'paused' | 'finished'
export type Outcome = 'correct' | 'partial' | 'wrong' | 'blank'

export type User = {
  id: number
  name: string
  email: string
  status: 'active' | 'suspended'
  roles: Role[]
  permissions: Permission[]
  default_passing_grade_id: number | null
  extended_time: boolean
  show_on_leaderboard: boolean
  created_at: string
}

export type Notification = { id: string; title: string; body: string; url: string | null; read_at: string | null; created_at: string }

export type PackageSection = {
  category_id: number
  category_code: CategoryCode
  category_name: string
  question_count: number
  max_score: number
  correct_score: number
  wrong_score: number
  blank_score: number
  rules: { subcategory_id: number; subcategory_name: string; question_count: number }[]
}

export type ExamPackage = {
  id: number
  name: string
  slug: string
  pattern_year: number | null
  description: string | null
  duration_minutes: number
  extended_duration_minutes: number | null
  question_count: number
  max_score: number
  is_published: boolean
  sections: PackageSection[]
  my_best_score: number | null
  my_attempts: number
}

export type Subcategory = {
  id: number
  code: string
  name: string
  group_name: string | null
  description: string | null
  requires_image: boolean
  /** false: hanya ada di kisi-kisi tahun sebelumnya. */
  is_current: boolean
  question_count: number
  /** Tidak memuat soal tanpa tahun, yang cocok untuk semua tahun. */
  questions_by_year: Record<string, number>
}

export type Category = {
  id: number
  code: CategoryCode
  name: string
  scoring_method: ScoringMethod
  mastery_target: number
  subcategories: Subcategory[]
}

export type PassingGrade = {
  id: number
  name: string
  description: string | null
  min_total: number | null
  is_default: boolean
  items: { category_id: number; category_code: CategoryCode; min_score: number }[]
}

export type SessionRow = {
  id: string
  mode: Mode
  status: SessionStatus
  title: string
  started_at: string
  ends_at: string | null
  finished_at: string | null
  total_score: number | null
  max_score: number | null
  passed: boolean | null
}

export type Option = { id: number; content: string | null; image_url: string | null }

export type QuestionBody<O extends Option = Option> = {
  position: number
  category: { code: CategoryCode; name: string }
  subcategory: { id: number; name: string }
  content: string
  image_url: string | null
  is_ai: boolean
  options: O[]
  selected_option_id: number | null
  is_flagged: boolean
}

export type Feedback = { weights: Record<string, number>; explanation: string }
export type AttemptQuestion = QuestionBody & { revision: number; feedback: Feedback | null }

export type Attempt = {
  id: string
  mode: Mode
  status: SessionStatus
  title: string
  started_at: string
  ends_at: string | null
  server_time: string
  remaining_seconds: number | null
  questions: AttemptQuestion[]
}

export type SavedAnswer = { position: number; selected_option_id: number | null; is_flagged: boolean; revision: number; feedback: Feedback | null }

export type ResultSection = {
  category_code: CategoryCode
  category_name: string
  scoring_method: ScoringMethod
  score: number
  max_score: number
  min_score: number | null
  passed: boolean | null
  correct_count: number
  wrong_count: number
  blank_count: number
}

export type Result = {
  session_id: string
  mode: Mode
  title: string
  total_score: number
  max_score: number
  passed: boolean | null
  min_total: number | null
  passing_grade_name: string | null
  correct_count: number
  wrong_count: number
  blank_count: number
  duration_seconds: number
  finish_reason: 'submitted' | 'timeout' | 'admin'
  focus_losses: number
  finished_at: string
  sections: ResultSection[]
  map: { position: number; category_code: CategoryCode; outcome: Outcome }[]
  subcategories: { subcategory_id: number; name: string; category_code: CategoryCode; score: number; max_score: number; question_count: number }[]
  insight: string | null
  insight_at: string | null
}

export type ReviewItem = QuestionBody<Option & { weight: number }> & {
  answer_id: number
  explanation: string
  source: string | null
  score: number
  outcome: Outcome
  seconds_spent: number
  difficulty: Difficulty
  can_generate_similar: boolean
}

export type AiMessage = { id: number; role: 'user' | 'assistant'; content: string; created_at: string }

export type Generation = {
  id: number
  status: 'pending' | 'processing' | 'done' | 'failed'
  subcategory: { id: number; name: string }
  difficulty: Difficulty
  count: number
  created_count: number
  audience: 'bank' | 'practice'
  error: string | null
  created_at: string
}

export type Mastery = {
  subcategory_id: number
  name: string
  group_name: string | null
  category_code: CategoryCode
  answered: number
  mastery: number | null
  target: number
  is_weak: boolean
}

export type TrendPoint = { session_id: string; title: string; finished_at: string; total_score: number; max_score: number; passed: boolean | null; sections: Record<CategoryCode, number> }

export type Analytics = {
  readiness: { score: number | null; is_capped: boolean; exams_needed: number; components: { key: string; label: string; score: number; weight: number }[] }
  mastery: Mastery[]
  weaknesses: Mastery[]
  trend: TrendPoint[]
  totals: { exams: number; practices: number; questions_answered: number }
}

export type StudyPlanItem = {
  id: number
  date: string
  kind: 'practice' | 'tryout' | 'review'
  subcategory_id: number | null
  subcategory_name: string | null
  category_code: CategoryCode | null
  minutes: number
  focus: string
  done_at: string | null
}

export type StudyPlan = { id: number; exam_date: string; daily_minutes: number; study_days: number[]; summary: string; source: 'ai' | 'rule'; items: StudyPlanItem[] }

export type LeaderboardRow = { rank: number; name: string; is_me: boolean; total_score: number; sections: Record<CategoryCode, number>; finished_at: string }
