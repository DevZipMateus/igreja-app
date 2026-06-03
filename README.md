# Igreja App — Sistema de Gestão Eclesiástica

Sistema completo para gerenciamento de ministérios, agenda de eventos e pequenos grupos (PGMs).

## Stack

- **Next.js 14** (App Router) com TypeScript
- **Tailwind CSS** — mobile-first
- **MySQL** com `mysql2` — sem Prisma/ORM
- **JWT** com `jose` (compatível com Edge runtime/middleware)
- **bcryptjs** para hash de senhas

## Pré-requisitos

- Node.js 20+
- MySQL 5.7+ (ou MariaDB)

---

## Início Rápido

### 1. Clonar e Instalar

```bash
cd igreja-app
npm install
```

### 2. Configurar variáveis de ambiente

Crie `.env.local` na raiz:

```env
DATABASE_URL=mysql://usuario:senha@localhost:3306/nome_do_banco
JWT_SECRET=uma-chave-muito-longa-e-aleatoria-aqui-minimo-32-chars
NODE_ENV=development
NEXT_PUBLIC_APP_NAME=Sistema Igreja
```

### 3. Banco de Dados (MySQL)

Importe os arquivos da pasta `/database` no seu MySQL (ex: PHPMyAdmin):
1. `schema_mysql.sql` (Estrutura)
2. `seed_mysql.sql` (Dados iniciais)

### 4. Backup e Segurança

O sistema possui uma ferramenta de backup integrada no painel administrativo que salva os dados na pasta `/backups` em formato JSON.

### 5. Instalar e rodar

```bash
npm install
npm run dev
```

---

## Usuários padrão (seed)

| Login         | Senha       | Função         |
|---------------|-------------|----------------|
| `IBCamobiIFEJ` | `IBCjoao316` | Admin Master   |
| `HztDavi`     | `Kotz1234!`  | Admin Master   |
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
