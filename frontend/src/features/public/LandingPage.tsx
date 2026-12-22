import { useState } from 'react'
import { Link } from 'react-router'
import { AnswerGrid, type Cell } from '@/components/answer-grid'
import { Logo } from '@/components/brand'
import { OptionList, OptionReview } from '@/components/question'
import { SubtestTag } from '@/components/subtest'
import { Button } from '@/components/ui/button'
import { isStaff, useSession } from '@/lib/auth'
import { BRAND, DISCLAIMER } from '@/lib/brand'
import { useTitle } from '@/lib/hooks'
import type { Option } from '@/lib/types'

/** Ringkasan aturan untuk halaman promosi. Aturan yang dipakai ujian dibaca dari paket di database. */
const FORMAT = [
  { code: 'TWK', name: 'Tes Wawasan Kebangsaan', count: 30, max: 150, min: 65, need: '13 jawaban benar sudah mencapai ambang', topics: 'Nasionalisme, integritas, bela negara, empat konsensus, bahasa Indonesia' },
  { code: 'TIU', name: 'Tes Intelegensia Umum', count: 35, max: 175, min: 80, need: '16 jawaban benar sudah mencapai ambang', topics: 'Silogisme, penalaran induktif, analitis, berhitung, deret, perbandingan, soal cerita, figural' },
  { code: 'TKP', name: 'Tes Karakteristik Pribadi', count: 45, max: 225, min: 166, need: 'Rata-rata 3,7 poin per soal, semua opsi bernilai', topics: 'Pelayanan publik, jejaring kerja, sosial budaya, adaptasi TIK, profesionalisme, anti radikalisme' },
]
const TOTAL = 110

type Sample = { position: number; code: string; topic: string; content: string; options: [string, number][]; explanation: string }

const SAMPLES: Sample[] = [
  {
    position: 12, code: 'TWK', topic: 'Integritas',
    content: 'Rian menerima lebih uang perjalanan dinas karena bagian keuangan salah menghitung hari. Tidak ada yang menyadarinya. Sikap Rian yang paling mencerminkan integritas adalah ...',
    options: [['Menunggu bagian keuangan menemukan kekeliruannya', 0], ['Mengembalikan kelebihannya dan melaporkan salah hitung itu', 1], ['Menyimpannya untuk menutup biaya perjalanan berikutnya', 0], ['Menyumbangkan kelebihannya ke kegiatan sosial kantor', 0], ['Menanyakan kebiasaan rekan yang pernah mengalaminya', 0]],
    explanation: 'Integritas berarti memperbaiki kekeliruan lewat jalur resmi walaupun tidak ada yang tahu. Menyumbangkannya terdengar baik, tetapi uang itu tetap bukan haknya.',
  },
  {
    position: 43, code: 'TIU', topic: 'Deret angka',
    content: '3, 5, 9, 17, 33, ...',
    options: [['49', 0], ['57', 0], ['64', 0], ['65', 1], ['66', 0]],
    explanation: 'Selisihnya 2, 4, 8, 16, jadi selisih berikutnya 32. Hasilnya 33 + 32 = 65.',
  },
  {
    position: 81, code: 'TKP', topic: 'Pelayanan publik',
    content: 'Seorang warga lanjut usia salah mengambil nomor antrean dan harus mengulang dari awal. Loket Anda sedang ramai. Sikap Anda ...',
    options: [['Meminta petugas antrean mencarikan nomor yang sesuai untuknya', 4], ['Menjelaskan letak kesalahannya, lalu mempersilakannya mengantre lagi', 3], ['Mengurus nomor yang benar tanpa membuatnya mengantre dari awal', 5], ['Menyarankan ia datang lagi besok pagi saat antrean lebih sepi', 2], ['Melanjutkan pelayanan karena aturan antrean berlaku untuk semua', 1]],
    explanation: 'Di TKP semua opsi bernilai. Nilai tertinggi untuk tindakan yang menyelesaikan masalah warga saat itu juga dan tetap memperhatikan kondisinya.',
  },
]

/** Tiga sel bisa dikerjakan langsung; sisanya memperlihatkan bentuk ujian yang sebenarnya. */
function Demo() {
  const [current, setCurrent] = useState(43)
  const [picked, setPicked] = useState<Record<number, number>>({})
  const sample = SAMPLES.find((item) => item.position === current)!
  const options: (Option & { weight: number })[] = sample.options.map(([content, weight], index) => ({ id: index + 1, content, weight, image_url: null }))
  const answer = picked[current] ?? null
  const cells: Cell[] = SAMPLES.map(({ position, code }) => ({ position, group: code, state: picked[position] ? 'answered' : 'blank' }))

  return (
    <div className="rounded-dialog bg-surface p-4 text-ink shadow-float sm:p-6">
      <div className="flex flex-wrap items-center justify-between gap-x-4 gap-y-1">
        <h2 className="text-heading font-bold">Soal {current}</h2>
        <SubtestTag code={sample.code} name={sample.topic} />
      </div>
      <p className="mt-3 font-reading leading-relaxed">{sample.content}</p>
      <div className="mt-4 text-[0.9375rem]" aria-live="polite">
        {answer === null
          ? <OptionList question={{ position: current, options }} value={null} onChange={(id) => setPicked({ ...picked, [current]: id })} />
          : <><OptionReview options={options} selected={answer} method={sample.code === 'TKP' ? 'weighted' : 'binary'} /><p className="mt-4 font-reading leading-relaxed">{sample.explanation}</p></>}
      </div>
      <div className="mt-5 border-t border-line pt-4">
        <p className="mb-3 text-small text-ink-soft">Coba satu soal dari tiap subtes.</p>
        <AnswerGrid className="grid-cols-3 gap-3 [&_section>div:first-child>span:last-child]:hidden" cells={cells} current={current} onSelect={setCurrent} />
      </div>
    </div>
  )
}

/** Satu kotak satu soal, terisi sebanyak yang dibutuhkan. Di TKP tiap soal menyumbang sebagian nilai, jadi tiap kotak terisi sebagian. */
function PassingCells({ row }: { row: (typeof FORMAT)[number] }) {
  const color = `var(--color-${row.code.toLowerCase()})`
  const share = row.min / row.max
  const level = (index: number) => (row.code === 'TKP' ? share : index < row.min / 5 ? 1 : 0) * 100
  return (
    <div aria-hidden className="my-3 grid grid-cols-15 gap-1 lg:grid-cols-45">
      {Array.from({ length: row.count }, (_, index) => (
        <span key={index} className="aspect-square rounded-cell border" style={{ borderColor: color, background: `linear-gradient(to top, ${color} ${level(index)}%, transparent ${level(index)}%)` }} />
      ))}
    </div>
  )
}

const MODES = [
  ['Waktu', 'Tanpa batas', '100 menit', '100 menit'],
  ['Jeda', 'Bebas', 'Boleh, soal ditutup', 'Tidak bisa'],
  ['Pembahasan', 'Setelah tiap jawaban', 'Setelah selesai', 'Setelah selesai'],
  ['Pindah tab', 'Tidak dicatat', 'Tidak dicatat', 'Dicatat di hasil'],
]

const AFTER = [
  { title: 'Lihat jarak ke ambang batas', body: 'Nilai tiap subtes dibandingkan dengan ambang jalur formasi Anda, termasuk cumlaude, disabilitas, diaspora, dan Papua.' },
  { title: 'Tanyakan jawaban yang membingungkan', body: 'Diskusi AI terbuka setelah tes dikumpulkan, tidak pernah selama ujian berjalan.' },
  { title: 'Latih yang paling lemah', body: 'Penguasaan dihitung untuk 21 submateri. Dari sana tersusun jadwal belajar sampai hari ujian Anda.' },
]

export function LandingPage() {
  const { data: user } = useSession()
  const start = user ? '/dasbor' : '/daftar'
  useTitle('Simulasi SKD CPNS 2026')

  return (
    <div className="bg-surface">
      <header className="on-dark bg-brand-deep text-white">
        <div className="mx-auto flex h-18 max-w-6xl items-center justify-between gap-3 px-4 md:px-6">
          <Logo />
          <nav aria-label="Akun" className="flex items-center gap-1 sm:gap-3">
            {user
              ? <>{isStaff(user) && <Button asChild variant="ghost" size="sm" className="text-white hover:bg-white/10"><Link to="/admin">Panel admin</Link></Button>}<Button asChild variant="light" size="sm"><Link to="/dasbor">Buka dasbor</Link></Button></>
              : <><Button asChild variant="ghost" size="sm" className="text-white hover:bg-white/10"><Link to="/masuk">Masuk</Link></Button><Button asChild variant="light" size="sm"><Link to="/daftar">Daftar</Link></Button></>}
          </nav>
        </div>
      </header>

      <main id="konten" tabIndex={-1} className="outline-none">
        <section className="on-dark bg-brand-deep text-white">
          <div className="mx-auto grid max-w-6xl items-center gap-10 px-4 pt-8 pb-14 md:px-6 md:pt-12 md:pb-20 lg:grid-cols-[minmax(0,1fr)_minmax(0,1.05fr)] lg:gap-14">
            <div>
              <h1 className="display">Kerjakan 110 soal SKD sebelum hari ujian yang sebenarnya.</h1>
              <p className="mt-5 max-w-lg text-lg leading-relaxed text-white/85">Simulasi CAT format 2026 dengan waktu, susunan, dan ambang batas yang sama. Setelah selesai, Anda tahu submateri mana yang harus dilatih lebih dulu.</p>
              <div className="mt-8 flex flex-wrap items-center gap-4">
                <Button asChild variant="light" className="h-13 px-7"><Link to={start}>{user ? 'Lanjut belajar' : 'Mulai simulasi'}</Link></Button>
                {!user && <Link to="/masuk" className="rounded-control py-2 font-semibold underline underline-offset-4">Sudah punya akun</Link>}
              </div>
            </div>
            <Demo />
          </div>
        </section>

        <section className="mx-auto max-w-6xl px-4 py-16 md:px-6 md:py-20">
          <h2 className="max-w-2xl text-title font-bold tracking-tight">Susunan SKD 2026</h2>
          <p className="mt-2 max-w-2xl text-ink-soft">Total {TOTAL} soal dalam 100 menit, atau 130 menit bagi peserta disabilitas sensorik netra. Ambang di bawah berlaku untuk jalur umum.</p>
          <ul className="mt-10 grid gap-10">
            {FORMAT.map((row) => (
              <li key={row.code}>
                <div className="flex flex-wrap items-baseline justify-between gap-x-6 gap-y-1">
                  <h3><SubtestTag code={row.code} name={row.name} className="text-body" /></h3>
                  <p className="font-semibold tabular-nums">{row.count} soal, ambang {row.min} dari {row.max}</p>
                </div>
                <PassingCells row={row} />
                <p className="flex flex-wrap justify-between gap-x-6 gap-y-1 text-small"><span className="font-medium">{row.need}</span><span className="text-ink-soft">{row.topics}</span></p>
              </li>
            ))}
          </ul>
          <p className="mt-4 text-small text-ink-soft">Sumber: Keputusan Menteri PANRB Nomor 674 Tahun 2026.</p>
          <div className="mt-12 border-t border-line pt-8">
            <h3 className="text-heading font-bold">Ada juga pola 2021, 2023, dan 2024</h3>
            <p className="mt-1 max-w-3xl text-ink-soft">Tiga simulasi tambahan dengan soal berbeda, disusun menurut kisi-kisi resmi tiap tahun. Semuanya soal baru, bukan soal asli ujian. Tahun 2022 dan 2025 tidak membuka seleksi CPNS umum.</p>
          </div>
        </section>

        <section className="border-y border-line bg-canvas">
          <div className="mx-auto max-w-6xl px-4 py-16 md:px-6 md:py-20">
            <h2 className="text-title font-bold tracking-tight">Tiga cara berlatih</h2>
            <p className="mt-2 max-w-2xl text-ink-soft">Mulai pelan di latihan, ukur di simulasi, lalu uji ketenangan di mode tekanan.</p>
            <div className="mt-8 overflow-x-auto" tabIndex={0} role="region" aria-label="Perbandingan mode">
              <table className="w-full text-left max-sm:text-small [&_td]:border-t [&_td]:border-line [&_td]:py-3.5 [&_td]:pr-2 sm:[&_td]:pr-6 [&_th]:py-3.5 [&_th]:pr-2 [&_th]:align-top sm:[&_th]:pr-6 [&_td]:align-top">
                <thead><tr><td className="border-0!" /><th scope="col">Latihan</th><th scope="col">Simulasi</th><th scope="col">Tekanan ujian</th></tr></thead>
                <tbody>{MODES.map(([label, ...cells]) => <tr key={label}><th scope="row" className="border-t border-line font-semibold text-ink-soft">{label}</th>{cells.map((cell, index) => <td key={index}>{cell}</td>)}</tr>)}</tbody>
              </table>
            </div>
          </div>
        </section>

        <section className="mx-auto grid max-w-6xl gap-10 px-4 py-16 md:px-6 md:py-20 lg:grid-cols-[minmax(0,2fr)_minmax(0,3fr)] lg:gap-16">
          <h2 className="text-title font-bold tracking-tight">Yang terjadi setelah Anda mengumpulkan jawaban</h2>
          <ol className="grid gap-8">
            {AFTER.map((item, index) => (
              <li key={item.title} className="grid grid-cols-[2.5rem_minmax(0,1fr)] gap-4">
                <span aria-hidden className="grid size-10 place-items-center rounded-cell bg-brand font-bold text-white tabular-nums">{index + 1}</span>
                <div><h3 className="text-heading font-bold">{item.title}</h3><p className="mt-1 max-w-prose text-ink-soft">{item.body}</p></div>
              </li>
            ))}
          </ol>
        </section>
      </main>

      <footer className="border-t border-line">
        <div className="mx-auto flex max-w-6xl flex-wrap items-start justify-between gap-6 px-4 py-10 md:px-6">
          <p className="max-w-xl text-small text-ink-soft">{DISCLAIMER}</p>
          <Button asChild variant="secondary"><Link to={start}>{user ? 'Buka dasbor' : `Daftar di ${BRAND}`}</Link></Button>
        </div>
      </footer>
    </div>
  )
}
