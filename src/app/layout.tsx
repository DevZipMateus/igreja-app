import type { Metadata, Viewport } from 'next'
import { Inter } from 'next/font/google'
import './globals.css'
import { getTema, temaToCssVars } from '@/lib/tema'

// Garante que o tema é lido do banco a cada request (sem cache do Next)
export const dynamic = 'force-dynamic'

const inter = Inter({
  subsets: ['latin'],
  variable: '--font-inter',
})

export const metadata: Metadata = {
  title: {
    default: 'Sistema Igreja',
    template: '%s | Sistema Igreja',
  },
  description:
    'Sistema de gestão eclesiástica: ministérios, agenda e pequenos grupos.',
}

export const viewport: Viewport = {
  width: 'device-width',
  initialScale: 1,
  maximumScale: 1,
  userScalable: false,
  viewportFit: 'cover',
  themeColor: '#1e40af',
}

export default async function RootLayout({
  children,
}: {
  children: React.ReactNode
}) {
  const tema = await getTema()
  const cssVars = temaToCssVars(tema)

  return (
    <html lang="pt-BR" className={inter.variable}>
      <head>
        {/* eslint-disable-next-line react/no-danger */}
        <style dangerouslySetInnerHTML={{ __html: cssVars }} />
      </head>
      <body className="min-h-screen flex flex-col">{children}</body>
    </html>
  )
}
