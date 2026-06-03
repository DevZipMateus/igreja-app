import { getSession } from '@/lib/auth'
import { getTema } from '@/lib/tema'
import { queryOne } from '@/lib/db'
import HomeHeader from './HomeHeader'

/**
 * Server component que carrega session + tema + foto do usuário e renderiza o HomeHeader.
 * Use este em todas as páginas que precisam do header.
 */
export default async function AppHeader() {
  const [session, tema] = await Promise.all([getSession(), getTema()])
  const appName = process.env.NEXT_PUBLIC_APP_NAME || 'Sistema Igreja'

  let fotoUrl: string | null = null
  if (session) {
    const me = await queryOne<{ foto_url: string | null }>(
      'SELECT foto_url FROM users WHERE id = $1',
      [session.sub]
    ).catch(() => null)
    fotoUrl = me?.foto_url || null
  }

  return (
    <HomeHeader
      session={session}
      appName={appName}
      logoUrl={tema.logo_url}
      nomeIgreja={tema.nome_igreja}
      exibirNome={tema.exibir_nome}
      userFotoUrl={fotoUrl}
    />
  )
}
