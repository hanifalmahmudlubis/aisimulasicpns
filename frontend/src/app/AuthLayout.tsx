import { Outlet } from 'react-router'
import { Logo } from '@/components/brand'
import { DISCLAIMER } from '@/lib/brand'
import { cn } from '@/lib/utils'

/** Petak 30/35/45: bentuk ujian yang akan dihadapi peserta. Hiasan, jadi disembunyikan dari pembaca layar. */
const SECTIONS = [{ code: 'TWK', count: 30, filled: 30, flagged: [] }, { code: 'TIU', count: 35, filled: 13, flagged: [2, 10] }, { code: 'TKP', count: 45, filled: 0, flagged: [] }]

function ExamMap() {
  return (
    <div aria-hidden className="grid gap-6">
      {SECTIONS.map(({ code, count, filled, flagged }) => (
        <div key={code}>
          <p className="mb-2 text-small font-semibold text-white/80">{code}</p>
          <div className="flex max-w-[27rem] flex-wrap gap-1.5">
            {Array.from({ length: count }, (_, index) => (
              <span key={index} className={cn('size-6 rounded-cell', flagged.some((item) => item === index) ? 'cell-flagged bg-doubt' : index < filled ? 'bg-white' : 'border border-dashed border-white/40')} />
            ))}
          </div>
        </div>
      ))}
    </div>
  )
}

export function AuthLayout() {
  return (
    <div className="grid min-h-dvh lg:grid-cols-2">
      <main id="konten" tabIndex={-1} className="flex flex-col justify-between gap-10 p-6 outline-none md:p-10">
        <Logo />
        <div className="mx-auto w-full max-w-sm"><Outlet /></div>
        <p className="max-w-md text-small text-ink-soft">{DISCLAIMER}</p>
      </main>
      <aside className="hidden content-center justify-items-center gap-10 bg-brand-deep p-10 text-white lg:grid">
        <div className="grid gap-10">
          <p className="max-w-[27rem] text-title font-bold">110 soal, 100 menit. Kenali petaknya sebelum hari ujian.</p>
          <ExamMap />
        </div>
      </aside>
    </div>
  )
}
