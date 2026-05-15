# App Igreja — Sistema PWA para Igrejas

Sistema web completo para igrejas, com PWA (Progressive Web App), notificações push, gestão de ministérios, eventos, banners, PGMs e muito mais. Desenvolvido em PHP + MySQL, pronto para hospedar na Hostinger ou qualquer hospedagem compartilhada.

---

## Funcionalidades

- **PWA completo** — instala como app no Android e iPhone
- **Notificações push** — por ministério, por evento, avisos gerais, lembretes de horários
- **Ministérios** — página individual com horários fixos, próximos eventos, contatos dos líderes via WhatsApp
- **Banners / Eventos** — carousel na home, prazo de inscrição com ocultação automática do botão
- **PGMs** — listagem de pequenos grupos
- **Painel Admin** — gestão completa (usuários, ministérios, banners, tema visual, notificações)
- **Painel Líder** — criação de eventos por ministério
- **Tema visual** — cores, logo, nome da igreja configuráveis pelo painel
- **Link de instalação** — página `/instalar.php` para enviar no WhatsApp e os membros instalarem o app

---

## Requisitos do Servidor

- PHP 8.1 ou superior
- MySQL 5.7+ ou MariaDB 10.4+
- Extensões PHP: `pdo_mysql`, `openssl`, `gd`, `mbstring`, `json`
- HTTPS obrigatório (para PWA e Push Notifications)

> A Hostinger Business/Premium atende todos esses requisitos.

---

## Instalação Passo a Passo

### 1. Fazer upload dos arquivos

Faça upload de todos os arquivos desta pasta para o `public_html` do seu servidor via Gerenciador de Arquivos (hPanel) ou FTP.

### 2. Criar o banco de dados

No hPanel da Hostinger:
1. Acesse **Banco de Dados** → **Bancos de Dados MySQL**
2. Crie um novo banco de dados e um usuário com senha
3. Anote: nome do banco, usuário e senha

### 3. Configurar o `config.php`

Copie o arquivo de exemplo e edite com seus dados:

```bash
cp includes/config.example.php includes/config.php
```

Edite `includes/config.php`:

```php
define('DB_HOST', '127.0.0.1');
define('DB_NAME', 'seu_banco');
define('DB_USER', 'seu_usuario');
define('DB_PASS', 'sua_senha');

define('APP_NAME', 'Nome da Sua Igreja');
define('ENCRYPTION_KEY', 'chave_aleatoria_minimo_32_chars');

define('VAPID_PUBLIC_KEY',  'sua_public_key');
define('VAPID_PRIVATE_PEM', 'sua_private_pem');
define('VAPID_SUBJECT',     'mailto:contato@ibcamobi.com.br');
```

### 4. Gerar chaves VAPID (para Push Notifications)

Execute no terminal do servidor (ou localmente com PHP 8.1+):

```bash
php generate_vapid.php
```

Cole os valores gerados no `config.php`.

> Alternativa online: acesse https://web-push-codelab.glitch.me/ e gere as chaves.

### 5. Importar o banco de dados

No hPanel → **phpMyAdmin** → selecione seu banco → aba **Importar** → selecione o arquivo `database.sql` → clique em **Executar**.

### 6. Executar as migrações

Após o upload, acesse no navegador:

```
https://ibcamobi.com.br/run-migration.php
```

Todos os itens devem aparecer com ✅. O arquivo se apaga automaticamente após o sucesso.

### 7. Criar o usuário administrador

Acesse `https://ibcamobi.com.br/login.php` e faça login com:

- **Login:** `HztDavi`  
- **Senha:** `HztDavi@2025`

> ⚠️ Troque a senha imediatamente após o primeiro acesso em **Minha Conta → Trocar Senha**.

Em seguida, crie os usuários administradores da igreja no **Painel → Usuários**.

### 8. Configurar o Cron Job (notificações agendadas)

No hPanel → **Avançado** → **Cron Jobs** → criar nova tarefa:

| Campo | Valor |
|-------|-------|
| Minuto | `*/30` |
| Hora | `*` |
| Dia | `*` |
| Mês | `*` |
| Dia da semana | `*` |
| Comando | `/usr/local/bin/php /home/SEU_USUARIO/public_html/cron/notify-schedules.php` |

Substitua `SEU_USUARIO` pelo usuário da sua conta Hostinger (visível no hPanel).

### 9. Configurar o tema visual

Acesse **Painel → Tema Visual** e configure:
- Logo da igreja
- Cores primárias
- Nome da igreja
- Imagem de fundo do login

---

## Estrutura de Pastas

```
/
├── api/                    # Endpoints REST
│   ├── banners.php
│   ├── ministerios.php
│   ├── push-schedule.php
│   ├── push-notify.php
│   ├── push-subscribe.php
│   ├── tema.php
│   └── ...
├── cron/
│   └── notify-schedules.php   # Cron de notificações
├── includes/
│   ├── auth.php
│   ├── config.example.php     # Modelo de configuração
│   ├── db.php
│   ├── functions.php
│   └── push.php               # Engine de Web Push (RFC 8291/8292)
├── lider/
│   └── index.php              # Painel do líder
├── painel/
│   ├── index.php              # Dashboard admin
│   ├── banners.php
│   ├── ministerios.php
│   ├── notificacoes.php
│   ├── tema.php
│   └── usuarios.php
├── database.sql               # Schema do banco de dados
├── generate_vapid.php         # Gerador de chaves VAPID
├── index.php                  # Home (carousel + ministérios)
├── instalar.php               # Página de instalação do PWA
├── login.php
├── manifest.php               # Web App Manifest dinâmico
└── sw.js                      # Service Worker
```

---

## Perfis de Usuário

| Role | Acesso |
|------|--------|
| `admin_master` | Painel completo — usuários, ministérios, banners, tema, notificações |
| `lider` | Painel líder — criar eventos nos seus ministérios |
| `membro` | App — visualizar conteúdo, receber notificações |

> O usuário `HztDavi` é o superadmin do sistema e **não pode ser excluído**.

---

## Notificações Push

O sistema implementa Web Push (RFC 8291 + RFC 8292) sem dependência de Composer.

**Tipos de notificação:**
- **Por ministério** — novos eventos ou lembretes de horários fixos (preferência por membro)
- **Lembretes personalizados** — o membro escolhe com quanto tempo de antecedência quer ser notificado (ex: 3h 30min antes)
- **Eventos/Banners** — notificações automáticas agendadas (1 semana antes, 1 dia antes, etc.)
- **Prazo de inscrição** — alertas sobre encerramento de inscrições
- **Avisos gerais** — envio manual pelo admin para todos os membros

---

## Instalação como App

### Android
- Acesse o site no Chrome → o banner de instalação aparece automaticamente
- Ou use o link `/instalar.php` para enviar aos membros

### iPhone
- Acesse o site no **Safari**
- Toque em **Compartilhar → Adicionar à Tela de Início**
- Use `/instalar.php` para guiar os membros com instruções visuais

---

## Adaptando para outra Igreja

1. No `config.php`: altere `APP_NAME`, credenciais do banco e chaves VAPID
2. No Painel Admin: acesse **Tema Visual** e configure logo, cores e nome
3. Crie os usuários administradores e líderes
4. Cadastre os ministérios e horários fixos

---

## Suporte

Desenvolvido por **HztDavi** — para suporte ou customizações entre em contato.
