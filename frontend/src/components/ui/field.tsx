import { Eye, EyeOff } from 'lucide-react'
import { Slot } from 'radix-ui'
import { useId, useState, type ComponentProps, type ReactNode } from 'react'
import { cn } from '@/lib/utils'

const control =
  'w-full rounded-control border border-line-strong bg-surface px-3 text-body text-ink placeholder:text-ink-soft/80 disabled:bg-canvas disabled:text-ink-soft aria-invalid:border-bad'

/** Label, petunjuk, dan kesalahan untuk satu kolom. Anaknya satu elemen input. */
export function Field({ label, hint, error, optional, className, children }: {
  label: ReactNode
  hint?: ReactNode
  error?: string | string[]
  optional?: boolean
  className?: string
  children: ReactNode
}) {
  const id = useId()
  const message = Array.isArray(error) ? error[0] : error
  const described = [hint && `${id}-hint`, message && `${id}-error`].filter(Boolean).join(' ')

  return (
    <div className={cn('grid gap-1.5', className)}>
      <label htmlFor={id} className="text-small font-semibold">
        {label}
        {optional && <span className="font-normal text-ink-soft"> (opsional)</span>}
      </label>
      <Slot.Root id={id} aria-describedby={described || undefined} aria-invalid={message ? true : undefined}>
        {children}
      </Slot.Root>
      {hint && <p id={`${id}-hint`} className="text-small text-ink-soft">{hint}</p>}
      {message && <p id={`${id}-error`} role="alert" className="text-small font-medium text-bad">{message}</p>}
    </div>
  )
}

export function Input({ className, ...props }: ComponentProps<'input'>) {
  return <input className={cn(control, 'h-11', className)} {...props} />
}

export function PasswordInput({ className, ...props }: Omit<ComponentProps<'input'>, 'type'>) {
  const [visible, setVisible] = useState(false)
  return (
    <div className="relative">
      <Input type={visible ? 'text' : 'password'} className={cn('pr-12', className)} {...props} />
      <button
        type="button"
        onClick={() => setVisible(!visible)}
        aria-label={visible ? 'Sembunyikan kata sandi' : 'Tampilkan kata sandi'}
        className="absolute inset-y-0 right-0 grid w-11 place-items-center rounded-control text-ink-soft hover:text-ink"
      >
        {visible ? <EyeOff className="size-4.5" aria-hidden /> : <Eye className="size-4.5" aria-hidden />}
      </button>
    </div>
  )
}

export function Textarea({ className, ...props }: ComponentProps<'textarea'>) {
  return <textarea className={cn(control, 'min-h-28 py-2.5', className)} {...props} />
}

/** Select bawaan peramban: di ponsel membuka pemilih sistem yang sudah dikenal. */
export function Select({ className, ...props }: ComponentProps<'select'>) {
  return <select className={cn(control, 'h-11 pr-8', className)} {...props} />
}

export function Checkbox({ label, className, ...props }: Omit<ComponentProps<'input'>, 'type'> & { label: ReactNode }) {
  return (
    <label className={cn('flex min-h-11 cursor-pointer items-center gap-3 text-body', className)}>
      <input type="checkbox" className="size-5 shrink-0 accent-brand" {...props} />
      <span>{label}</span>
    </label>
  )
}
