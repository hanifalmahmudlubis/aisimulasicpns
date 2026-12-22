import { X } from 'lucide-react'
import { AlertDialog as Alert, Dialog as Base } from 'radix-ui'
import { useRef, useState, type ComponentProps, type ReactNode } from 'react'
import { cn } from '@/lib/utils'
import { Button } from './button'

const overlay = 'fixed inset-0 z-50 bg-ink/50 animate-fade-in'
const panel =
  'fixed top-1/2 left-1/2 z-50 max-h-[calc(100dvh-2rem)] w-[calc(100vw-2rem)] max-w-lg -translate-x-1/2 -translate-y-1/2 overflow-y-auto rounded-dialog bg-surface p-6 shadow-float animate-fade-in'

/** Radix hanya mengembalikan fokus ke Trigger; dialog di sini dibuka lewat state, jadi pembukanya diingat sendiri. */
function useReturnFocus() {
  const opener = useRef<HTMLElement | null>(null)
  return {
    onOpenAutoFocus: () => { opener.current = document.activeElement as HTMLElement | null },
    onCloseAutoFocus: (event: Event) => {
      event.preventDefault()
      // Halaman boleh sudah memindahkan fokus sendiri (mis. ke judul soal yang dipilih).
      if (document.activeElement && document.activeElement !== document.body) return
      const target = opener.current?.isConnected && opener.current !== document.body ? opener.current : document.getElementById('konten')
      target?.focus({ preventScroll: true })
    },
  }
}

type DialogProps = {
  open: boolean
  onOpenChange: (open: boolean) => void
  title: string
  description?: ReactNode
  children?: ReactNode
  className?: string
}

export function Dialog({ open, onOpenChange, title, description, children, className }: DialogProps) {
  const focus = useReturnFocus()
  return (
    <Base.Root open={open} onOpenChange={onOpenChange}>
      <Base.Portal>
        <Base.Overlay className={overlay} />
        <Base.Content {...focus} className={cn(panel, className)} {...(!description && { 'aria-describedby': undefined })}>
          <Base.Title className="pr-10 text-heading font-bold">{title}</Base.Title>
          {description && <Base.Description className="mt-2 text-ink-soft">{description}</Base.Description>}
          <Base.Close asChild>
            <Button variant="ghost" size="icon" className="absolute top-3 right-3" aria-label="Tutup"><X aria-hidden /></Button>
          </Base.Close>
          <div className="mt-5">{children}</div>
        </Base.Content>
      </Base.Portal>
    </Base.Root>
  )
}

/** Laci dari bawah (ponsel) atau dari samping. */
export function Sheet({ open, onOpenChange, title, children, side = 'bottom', className }: DialogProps & { side?: 'bottom' | 'left' | 'right' }) {
  const focus = useReturnFocus()
  return (
    <Base.Root open={open} onOpenChange={onOpenChange}>
      <Base.Portal>
        <Base.Overlay className={overlay} />
        <Base.Content
          {...focus}
          aria-describedby={undefined}
          className={cn(
            'fixed z-50 flex flex-col bg-surface shadow-float animate-fade-in',
            side === 'bottom' && 'inset-x-0 bottom-0 max-h-[85dvh] rounded-t-dialog',
            side === 'left' && 'inset-y-0 left-0 w-72 max-w-[85vw]',
            side === 'right' && 'inset-y-0 right-0 w-full max-w-md',
            className,
          )}
        >
          <div className="flex items-center justify-between gap-4 py-2 pr-2 pl-5">
            <Base.Title className="text-heading font-bold">{title}</Base.Title>
            <Base.Close asChild>
              <Button variant="ghost" size="icon" aria-label="Tutup" className="text-inherit"><X aria-hidden /></Button>
            </Base.Close>
          </div>
          <div className="min-h-0 flex-1 overflow-y-auto">{children}</div>
        </Base.Content>
      </Base.Portal>
    </Base.Root>
  )
}

/** Konfirmasi tindakan yang sulit dibatalkan. Label tombol menyebut tindakannya. */
export function ConfirmDialog({ open, onOpenChange, title, description, children, action, onConfirm, variant = 'danger' }: DialogProps & {
  action: string
  onConfirm: () => unknown
  variant?: ComponentProps<typeof Button>['variant']
}) {
  const [busy, setBusy] = useState(false)
  const focus = useReturnFocus()

  async function confirm() {
    setBusy(true)
    try {
      await onConfirm()
      onOpenChange(false)
    } catch {
      // Pemanggil sudah menampilkan kesalahannya; dialog tetap terbuka agar bisa dicoba lagi.
    } finally {
      setBusy(false)
    }
  }

  return (
    <Alert.Root open={open} onOpenChange={(next) => !busy && onOpenChange(next)}>
      <Alert.Portal>
        <Alert.Overlay className={overlay} />
        <Alert.Content {...focus} className={panel} {...(!description && { 'aria-describedby': undefined })}>
          <Alert.Title className="text-heading font-bold">{title}</Alert.Title>
          {description && <Alert.Description className="mt-2 text-ink-soft">{description}</Alert.Description>}
          {children && <div className="mt-4">{children}</div>}
          <div className="mt-6 flex flex-col-reverse gap-3 sm:flex-row sm:justify-end">
            <Alert.Cancel asChild><Button variant="secondary" disabled={busy}>Batal</Button></Alert.Cancel>
            <Button variant={variant} loading={busy} onClick={confirm}>{action}</Button>
          </div>
        </Alert.Content>
      </Alert.Portal>
    </Alert.Root>
  )
}
