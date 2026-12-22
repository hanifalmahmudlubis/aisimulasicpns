import type { Difficulty, ExamPackage, Mode, Outcome, Subcategory } from './types'

const number = new Intl.NumberFormat('id-ID')
const date = new Intl.DateTimeFormat('id-ID', { day: 'numeric', month: 'short', year: 'numeric' })
const dateTime = new Intl.DateTimeFormat('id-ID', { day: 'numeric', month: 'short', year: 'numeric', hour: '2-digit', minute: '2-digit' })
const longDay = new Intl.DateTimeFormat('id-ID', { weekday: 'long', day: 'numeric', month: 'long' })

export const formatNumber = (value: number) => number.format(value)
export const formatDate = (value: string) => date.format(new Date(value))
export const formatDateTime = (value: string) => dateTime.format(new Date(value))
/** Tanggal murni "2026-12-22" dibaca sebagai tanggal setempat, bukan UTC. */
export const localDate = (value: string) => new Date(`${value}T00:00:00`)
export const formatDay = (value: string) => longDay.format(localDate(value))
export const formatPercent = (ratio: number) => `${Math.round(ratio * 100)}%`

export function toDateInput(value: Date) {
  return `${value.getFullYear()}-${String(value.getMonth() + 1).padStart(2, '0')}-${String(value.getDate()).padStart(2, '0')}`
}

export function formatClock(seconds: number) {
  const total = Math.max(0, Math.ceil(seconds))
  const parts = [Math.floor(total / 3600), Math.floor((total % 3600) / 60), total % 60]
  return parts.map((part) => String(part).padStart(2, '0')).join(':')
}

export function formatDuration(seconds: number) {
  if (seconds < 60) return `${Math.round(seconds)} detik`
  const minutes = Math.round(seconds / 60)
  return minutes < 60 ? `${minutes} menit` : `${Math.floor(minutes / 60)} jam ${minutes % 60 ? `${minutes % 60} menit` : ''}`.trim()
}

export const MODE: Record<Mode, string> = { practice: 'Latihan', tryout: 'Simulasi', pressure: 'Tekanan ujian' }
export const DIFFICULTY: Record<Difficulty, string> = { easy: 'Mudah', medium: 'Sedang', hard: 'Sulit' }
export const OUTCOME: Record<Outcome, string> = { correct: 'benar', partial: 'nilai sebagian', wrong: 'salah', blank: 'tidak dijawab' }
export const LETTERS = ['A', 'B', 'C', 'D', 'E']
export const FONT_SIZES = [16, 18, 20, 22]

/** Durasi paket untuk peserta ini, termasuk akomodasi waktu. */
export const durationFor = (pack: ExamPackage, extended: boolean) => (extended && pack.extended_duration_minutes) || pack.duration_minutes

/** Soal yang tersedia untuk satu tahun pola. Soal tanpa tahun cocok untuk semua tahun. */
export const stockFor = (row: Subcategory, year: string) =>
  year ? Object.entries(row.questions_by_year).reduce((left, [key, total]) => (key === year ? left : left - total), row.question_count) : row.question_count
