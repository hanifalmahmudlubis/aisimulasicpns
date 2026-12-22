import { createBrowserRouter } from 'react-router'
import { adminRoutes } from './admin-routes'
import { AppLayout } from './AppLayout'
import { AuthLayout } from './AuthLayout'
import { NotFound, RouteError } from './errors'
import { RequireAuth, RequireGuest } from './guards'
import { page } from './lazy'
import { RootLayout } from './RootLayout'

export const router = createBrowserRouter([
  {
    Component: RootLayout,
    ErrorBoundary: RouteError,
    HydrateFallback: () => null,
    children: [
      { index: true, lazy: page(() => import('@/features/public/LandingPage'), 'LandingPage') },
      {
        Component: RequireGuest,
        children: [
          {
            Component: AuthLayout,
            children: [
              { path: 'masuk', lazy: page(() => import('@/features/auth/LoginPage'), 'LoginPage') },
              { path: 'daftar', lazy: page(() => import('@/features/auth/RegisterPage'), 'RegisterPage') },
              { path: 'lupa-sandi', lazy: page(() => import('@/features/auth/ForgotPasswordPage'), 'ForgotPasswordPage') },
              { path: 'atur-ulang-sandi', lazy: page(() => import('@/features/auth/ResetPasswordPage'), 'ResetPasswordPage') },
            ],
          },
        ],
      },
      {
        Component: RequireAuth,
        children: [
          // Tanpa navigasi situs: tidak ada yang mengalihkan perhatian selama ujian.
          { path: 'sesi/:id', lazy: page(() => import('@/features/exam/SessionPage'), 'SessionPage') },
          {
            Component: AppLayout,
            children: [
              { path: 'dasbor', lazy: page(() => import('@/features/dashboard/DashboardPage'), 'DashboardPage') },
              { path: 'ujian', lazy: page(() => import('@/features/catalog/CatalogPage'), 'CatalogPage') },
              { path: 'ujian/:slug', lazy: page(() => import('@/features/catalog/PackagePage'), 'PackagePage') },
              { path: 'latihan', lazy: page(() => import('@/features/practice/PracticeSetupPage'), 'PracticeSetupPage') },
              { path: 'sesi/:id/hasil', lazy: page(() => import('@/features/result/ResultPage'), 'ResultPage') },
              { path: 'sesi/:id/pembahasan', lazy: page(() => import('@/features/result/ReviewPage'), 'ReviewPage') },
              { path: 'analitik', lazy: page(() => import('@/features/analytics/AnalyticsPage'), 'AnalyticsPage') },
              { path: 'rencana-belajar', lazy: page(() => import('@/features/plan/StudyPlanPage'), 'StudyPlanPage') },
              { path: 'riwayat', lazy: page(() => import('@/features/account/HistoryPage'), 'HistoryPage') },
              { path: 'peringkat', lazy: page(() => import('@/features/account/LeaderboardPage'), 'LeaderboardPage') },
              { path: 'profil', lazy: page(() => import('@/features/account/ProfilePage'), 'ProfilePage') },
              { path: 'pengaturan', lazy: page(() => import('@/features/account/SettingsPage'), 'SettingsPage') },
            ],
          },
          ...adminRoutes,
        ],
      },
      { path: '*', Component: NotFound },
    ],
  },
])
