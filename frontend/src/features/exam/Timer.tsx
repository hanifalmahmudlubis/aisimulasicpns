import { useEffect, useState } from 'react'
import { formatClock } from '@/lib/format'
import { useLatest } from '@/lib/hooks'
import { cn } from '@/lib/utils'

const ANNOUNCE = [10, 5, 1]

/** Hanya tampilan. Server yang menentukan kapan jawaban ditolak. */
export function Timer({ deadline, onExpire }: { deadline: number; onExpire: () => void }) {
  const [left, setLeft] = useState(() => (deadline - Date.now()) / 1000)
  const [message, setMessage] = useState('')
  const expire = useLatest(onExpire)

  useEffect(() => {
    let previous = Infinity
    const tick = () => {
      const seconds = (deadline - Date.now()) / 1000
      setLeft(seconds)
      const passed = ANNOUNCE.find((minute) => previous > minute * 60 && seconds <= minute * 60)
      if (passed && previous !== Infinity) setMessage(`Sisa waktu ${passed} menit`)
      previous = seconds
      if (seconds <= 0) {
        clearInterval(timer)
        expire.current()
      }
    }
    const timer = setInterval(tick, 500)
    tick()
    return () => clearInterval(timer)
  }, [deadline, expire])

  const tone = left <= 60 ? 'bg-bad text-white' : left <= 300 ? 'bg-doubt text-ink' : 'bg-brand-wash text-ink'
  return (
    <>
      <span role="timer" aria-label={`Sisa waktu ${formatClock(left)}`} className={cn('rounded-control px-3 py-1.5 text-heading font-bold tabular-nums', tone)}>{formatClock(left)}</span>
      <span role="status" className="sr-only">{message}</span>
    </>
  )
}
