import Markdown from 'react-markdown'
import { cn } from '@/lib/utils'

/** Teks dari AI. react-markdown tidak merender HTML mentah, jadi isinya tidak bisa menyisipkan skrip. */
export function AiText({ children, className }: { children: string; className?: string }) {
  return (
    <div className={cn('grid gap-3 font-reading [&_li]:ml-5 [&_ol]:list-decimal [&_ol]:space-y-1 [&_strong]:font-bold [&_ul]:list-disc [&_ul]:space-y-1', className)}>
      <Markdown disallowedElements={['img', 'a']} unwrapDisallowed>{children}</Markdown>
    </div>
  )
}
