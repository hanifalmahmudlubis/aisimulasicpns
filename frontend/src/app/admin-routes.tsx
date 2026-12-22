import type { RouteObject } from 'react-router'
import type { Permission } from '@/lib/types'
import { AdminLayout } from './AdminLayout'
import { RequirePermission } from './guards'
import { page } from './lazy'

type AdminPage = { path: string; label?: string; group?: string; permission?: Permission; lazy: RouteObject['lazy'] }

const editor = page(() => import('@/features/admin/QuestionEditorPage'), 'QuestionEditorPage')

/** Sumber tunggal rute dan menu. Halaman tanpa `group` tidak muncul di menu. */
export const ADMIN_PAGES: AdminPage[] = [
  { path: '', label: 'Dasbor', group: 'Ringkasan', lazy: page(() => import('@/features/admin/DashboardPage'), 'DashboardPage') },
  { path: 'laporan', label: 'Laporan', group: 'Ringkasan', permission: 'reports.view', lazy: page(() => import('@/features/admin/ReportsPage'), 'ReportsPage') },
  { path: 'soal', label: 'Soal', group: 'Bank soal', permission: 'questions.view', lazy: page(() => import('@/features/admin/QuestionsPage'), 'QuestionsPage') },
  { path: 'soal/baru', permission: 'questions.manage', lazy: editor },
  { path: 'soal/:id', permission: 'questions.view', lazy: editor },
  { path: 'tinjauan', label: 'Tinjauan', group: 'Bank soal', permission: 'questions.review', lazy: page(() => import('@/features/admin/ReviewQueuePage'), 'ReviewQueuePage') },
  { path: 'impor', label: 'Impor', group: 'Bank soal', permission: 'questions.manage', lazy: page(() => import('@/features/admin/ImportPage'), 'ImportPage') },
  { path: 'generator', label: 'Generator AI', group: 'Bank soal', permission: 'questions.generate', lazy: page(() => import('@/features/admin/GeneratorPage'), 'GeneratorPage') },
  { path: 'kategori', label: 'Kategori', group: 'Bank soal', permission: 'catalog.manage', lazy: page(() => import('@/features/admin/CatalogPages'), 'CategoriesPage') },
  { path: 'submateri', label: 'Submateri', group: 'Bank soal', permission: 'catalog.manage', lazy: page(() => import('@/features/admin/CatalogPages'), 'SubcategoriesPage') },
  { path: 'paket', label: 'Paket ujian', group: 'Ujian', permission: 'catalog.manage', lazy: page(() => import('@/features/admin/PackagesPage'), 'PackagesPage') },
  { path: 'ambang-batas', label: 'Ambang batas', group: 'Ujian', permission: 'catalog.manage', lazy: page(() => import('@/features/admin/CatalogPages'), 'PassingGradesPage') },
  { path: 'pemantauan', label: 'Pemantauan', group: 'Ujian', permission: 'sessions.monitor', lazy: page(() => import('@/features/admin/MonitorPage'), 'MonitorPage') },
  { path: 'pengguna', label: 'Pengguna', group: 'Peserta', permission: 'users.manage', lazy: page(() => import('@/features/admin/UsersPage'), 'UsersPage') },
  { path: 'hasil', label: 'Hasil ujian', group: 'Peserta', permission: 'results.view', lazy: page(() => import('@/features/admin/ResultsPage'), 'ResultsPage') },
  { path: 'pengaturan', label: 'Pengaturan', group: 'Sistem', permission: 'settings.manage', lazy: page(() => import('@/features/admin/SettingsPage'), 'AdminSettingsPage') },
  { path: 'log-audit', label: 'Log audit', group: 'Sistem', permission: 'audit.view', lazy: page(() => import('@/features/admin/AuditPage'), 'AuditPage') },
]

export const adminRoutes: RouteObject[] = [{
  Component: RequirePermission,
  children: [{
    path: 'admin',
    Component: AdminLayout,
    children: ADMIN_PAGES.map(({ path, permission, lazy }) => ({
      element: <RequirePermission permission={permission} />,
      children: [path ? { path, lazy } : { index: true, lazy }],
    })),
  }],
}]
