# Igreja App — Sistema de Gestão Eclesiástica

Sistema completo para gerenciamento de ministérios, agenda de eventos e pequenos grupos (PGMs).

## Stack

- **Next.js 14** (App Router) com TypeScript
- **Tailwind CSS** — mobile-first
- **PostgreSQL** com `pg` (node-postgres) — sem Prisma/ORM
- **JWT** com `jose` (compatível com Edge runtime/middleware)
- **bcryptjs** para hash de senhas

## Pré-requisitos

- Node.js 20+
- PostgreSQL 14+ (ou Docker)

---

## Início Rápido com Docker

A forma mais simples de rodar o projeto:

```bash
# 1. Clone/acesse o projeto
cd igreja-app

# 2. Copie o arquivo de ambiente
cp .env.example .env.local
# Edite .env.local com suas configurações

# 3. Suba os containers (banco já inicializa com schema + seed)
docker-compose up -d postgres

# 4. Instale as dependências
npm install

# 5. Rode o servidor de desenvolvimento
npm run dev
```

Acesse: http://localhost:3000

---

## Configuração Manual (sem Docker)

### 1. Banco de dados PostgreSQL

```bash
# Crie o banco e usuário
createdb igreja_db
createuser -P igreja_user  # defina a senha: igreja_pass

# Aplique o schema e dados iniciais
psql -U igreja_user -d igreja_db -f database/schema.sql
psql -U igreja_user -d igreja_db -f database/seed.sql

# Ou use o script de migração
DATABASE_URL=postgresql://igreja_user:igreja_pass@localhost:5432/igreja_db node database/migrate.js
```

### 2. Variáveis de ambiente

Crie `.env.local` na raiz:

```env
DATABASE_URL=postgresql://igreja_user:igreja_pass@localhost:5432/igreja_db
JWT_SECRET=uma-chave-muito-longa-e-aleatoria-aqui-minimo-32-chars
NODE_ENV=development
NEXT_PUBLIC_APP_NAME=Sistema Igreja
```

### 3. Instalar e rodar

```bash
npm install
npm run dev
```

---

## Usuários padrão (seed)

| Login         | Senha       | Função         |
|---------------|-------------|----------------|
| `admin`       | `Igreja2026`| Admin Master   |
| `joao.lider`  | `Igreja2026`| Líder (Jovens) |
| `maria.membro`| `Igreja2026`| Membro         |

> Líderes e membros são solicitados a trocar a senha no primeiro acesso.

---

## Estrutura de Rotas

### Públicas
| Rota | Descrição |
|------|-----------|
| `/` | Home com listagem de ministérios |
| `/ministerio/[slug]` | Agenda pública do ministério |
| `/login` | Autenticação |

### Autenticadas (membro+)
| Rota | Descrição |
|------|-----------|
| `/pgms` | Listagem de pequenos grupos |
| `/trocar-senha` | Troca de senha (primeiro acesso) |

### Líder
| Rota | Descrição |
|------|-----------|
| `/lider` | Painel do líder — gerencia agendas dos seus ministérios |

### Admin Master
| Rota | Descrição |
|------|-----------|
| `/painel` | Dashboard com estatísticas |
| `/painel/usuarios` | CRUD de usuários |
| `/painel/ministerios` | CRUD de ministérios |
| `/painel/pgms` | CRUD de PGMs |

---

## API Routes

| Método | Endpoint | Permissão |
|--------|----------|-----------|
| POST | `/api/auth/login` | Pública |
| POST | `/api/auth/logout` | Pública |
| GET | `/api/auth/me` | Autenticado |
| POST | `/api/auth/trocar-senha` | Autenticado |
| GET | `/api/ministerios` | Pública |
| POST | `/api/ministerios` | admin_master |
| GET/PUT/DELETE | `/api/ministerios/[id]` | admin_master ou lider do ministério |
| GET | `/api/agendas` | Pública |
| POST | `/api/agendas` | admin_master ou lider do ministério |
| GET/PUT/DELETE | `/api/agendas/[id]` | admin_master ou lider do ministério |
| GET | `/api/pgms` | Autenticado (membro+) |
| POST | `/api/pgms` | admin_master ou lider |
| PUT/DELETE | `/api/pgms/[id]` | admin_master |
| GET/POST | `/api/users` | admin_master |
| GET/PUT/DELETE | `/api/users/[id]` | admin_master |
| GET/POST/DELETE | `/api/users/[id]/ministerios` | admin_master |

---

## Roles e Permissões

```
admin_master  →  controle total do sistema
lider         →  gerencia agenda do SEU ministério
membro        →  acessa PGMs e home
(público)     →  home e agendas
```

---

## Banco de Dados — Entidades

```
users              — usuários com role e primeiro_acesso
ministerios        — ministérios com slug único
agendas            — eventos dos ministérios com data/local
pgms               — pequenos grupos semanais
lideres_ministerios — relacionamento N:N lider ↔ ministerio
```

---

## Build para Produção

```bash
# Build
npm run build

# Iniciar
npm start

# Ou com Docker completo
docker-compose up -d
```

---

## Deploy com Docker

O `docker-compose.yml` inclui banco PostgreSQL e aplicação Next.js.
Altere `JWT_SECRET` para um valor seguro em produção antes de fazer deploy.

```bash
docker-compose up -d
```

A aplicação ficará disponível em `http://localhost:3000`.
