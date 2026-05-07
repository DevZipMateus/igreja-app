import { getSession } from '@/lib/auth'
import { getTema } from '@/lib/tema'
import HomeHeader from './HomeHeader'

/**
 * Server component que carrega session + tema e renderiza o HomeHeader.
 * Use este em vez de HomeHeader nas páginas, assim toda página
 * automaticamente reflete a logo/nome configurados pelo admin.
 */
export default async function AppHeader() {
  const [session, tema] = await Promise.all([getSession(), getTema()])
  const appName = process.env.NEXT_PUBLIC_APP_NAME || 'Sistema Igreja'
  return (
    <HomeHeader
      session={session}
      appName={appName}
      logoUrl={tema.logo_url}
      nomeIgreja={tema.nome_igreja}
      exibirNome={tema.exibir_nome}
    />
  )
}
