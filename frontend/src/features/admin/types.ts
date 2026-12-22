/** Bentuk respons /admin, mengikuti Resource di backend. */
import type { CategoryCode, Difficulty, ExamPackage, Mode, PackageSection, ScoringMethod } from '@/lib/types'

export type QuestionStatus = 'draft' | 'in_review' | 'published' | 'rejected' | 'archived'
export type Origin = 'manual' | 'import' | 'ai'
export type JobStatus = 'pending' | 'processing' | 'done' | 'failed'
type Named = { id: number; name: string }

export type AdminOption = { id: number; position: number; content: string | null; image_path: string | null; image_url: string | null; weight: number }

export type AdminQuestion = {
  id: number
  subcategory: Named
  category: { id: number; code: CategoryCode; scoring_method: ScoringMethod }
  difficulty: Difficulty
  pattern_year: number | null
  content: string
  image_path: string | null
  image_url: string | null
  explanation: string
  status: QuestionStatus
  origin: Origin
  source: string | null
  license: string | null
  is_private: boolean
  review_note: string | null
  replaces_id: number | null
  options: AdminOption[]
  created_by: string | null
  reviewed_by: string | null
  reviewed_at: string | null
  published_at: string | null
  created_at: string
  usage_count: number
  /** Sidik isi yang dibaca peninjau; server menolak keputusan atas isi yang sudah berubah. */
  version: string
}

export type Dashboard = {
  users: number
  active_sessions: number
  exams_today: number
  questions_published: number
  questions_in_review: number
  daily: { date: string; exams: number; practices: number }[]
  bank: { subcategory: string; category_code: CategoryCode; published: number; needed: number }[]
}

export type ExamType = { id: number; code: string; name: string; is_active: boolean }
export type AdminCategory = { id: number; exam_type_id: number; code: string; name: string; scoring_method: ScoringMethod; mastery_target: number | string; position: number }
export type AdminSubcategory = { id: number; category_id: number; code: string; name: string; group_name: string | null; description: string | null; requires_image: boolean; is_current: boolean; position: number }

export type AdminPackage = Omit<ExamPackage, 'sections' | 'my_best_score' | 'my_attempts'> & {
  exam_type_id: number
  shuffle_questions: boolean
  shuffle_options: boolean
  sections: (PackageSection & { scoring_method: ScoringMethod })[]
}

export type QuestionImport = {
  id: number
  filename: string
  status: JobStatus
  total_rows: number
  imported_rows: number
  errors: { row: number | null; message: string }[]
  created_at: string
  user: Named
}

export type ActiveSession = {
  id: string
  user: Named
  title: string
  mode: Mode
  status: 'in_progress' | 'paused'
  answered: number
  total: number
  focus_losses: number
  started_at: string
  ends_at: string | null
}

export type ResultRow = {
  id: number
  session_id: string
  user: Named & { email: string }
  title: string
  mode: Mode
  total_score: number
  max_score: number
  passed: boolean | null
  sections: Record<CategoryCode, number>
  duration_seconds: number
  finished_at: string
}

export type Report = {
  pass_rate: number | null
  avg_total: number | null
  sections: { category_code: CategoryCode; avg: number; max: number }[]
  items: {
    question_id: number
    content: string
    category_code: CategoryCode
    subcategory: string
    answered: number
    correct_rate: number
    top_wrong_rate: number
    flag: 'suspect_key' | 'too_easy' | 'too_hard' | null
  }[]
}

export type AuditLog = {
  id: number
  action: string
  subject_type: string | null
  subject_id: number | string | null
  changes: Record<string, unknown> | null
  ip: string | null
  created_at: string
  user: Named | null
}

export type Settings = {
  ai_daily_messages: number
  ai_daily_generations: number
  readiness_weights: Record<string, number>
  readiness_cap_below_threshold: number
}
