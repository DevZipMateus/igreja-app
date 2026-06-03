# Blueprint de Módulos — App Igreja

Documento de referência para desenvolvimento de módulos adicionais ao sistema base.
Cada módulo é independente, instalável via migration própria, e pode ser comercializado separadamente.

---

## Estrutura de um Módulo

Cada módulo segue o mesmo padrão de instalação:

```
modulos/
└── nome-modulo/
    ├── migration.sql         # Tabelas necessárias
    ├── install.php           # Script de instalação (cria tabelas + configura)
    ├── api/                  # Endpoints REST do módulo
    ├── painel/               # Páginas do painel admin
    ├── public/               # Páginas públicas (se houver)
    └── README.md             # Documentação do módulo
```

---

## MÓDULO 01 — Devocionais Diários

**Descrição:** Versículo + reflexão curta exibida diariamente no app. Notificação push matinal opcional.

### Banco de Dados
```sql
CREATE TABLE devocionais (
    id           INT AUTO_INCREMENT PRIMARY KEY,
    titulo       VARCHAR(200) NOT NULL,
    versiculo    TEXT NOT NULL,
    referencia   VARCHAR(100),       -- Ex: João 3:16
    reflexao     TEXT,
    imagem_url   LONGTEXT,
    data_exibir  DATE NOT NULL,      -- Data em que será exibido
    ativo        BOOLEAN DEFAULT 1,
    created_at   TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE devocional_notify_prefs (
    user_id      INT PRIMARY KEY,
    ativo        TINYINT(1) DEFAULT 1,
    horario      TIME DEFAULT '07:00', -- Hora da notificação matinal
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);
```

### Funcionalidades
- [ ] Admin cadastra devocionais com antecedência (agenda por data)
- [ ] Home do app exibe devocional do dia em destaque
- [ ] Membro ativa/desativa notificação matinal e escolhe o horário
- [ ] Cron envia push no horário configurado por cada membro
- [ ] Histórico dos últimos 30 devocionais acessível no app
- [ ] Compartilhar devocional (gera imagem/texto para WhatsApp)

### Endpoints
```
GET  /api/devocionais.php              → devocional de hoje
GET  /api/devocionais.php?data=YYYY-MM-DD
POST /api/devocionais.php              → criar (admin)
PUT  /api/devocionais.php?id=X        → editar (admin)
GET  /api/devocional-prefs.php        → preferências do membro
POST /api/devocional-prefs.php        → salvar preferências
```

### Cron
```
# Roda a cada minuto para respeitar horários individuais
* * * * * php /public_html/cron/devocional-notify.php
```

---

## MÓDULO 02 — Aniversariantes

**Descrição:** Exibe membros aniversariantes da semana/mês. Botão para parabenizar no WhatsApp.

### Banco de Dados
```sql
-- Adicionar coluna na tabela users existente:
ALTER TABLE users ADD COLUMN data_nascimento DATE DEFAULT NULL;
ALTER TABLE users ADD COLUMN exibir_aniversario TINYINT(1) DEFAULT 1;
```

### Funcionalidades
- [ ] Membro informa data de nascimento no perfil
- [ ] Configura se quer aparecer na lista de aniversariantes
- [ ] Página no app exibe aniversariantes da semana e do mês
- [ ] Notificação push no dia do aniversário para os amigos do mesmo ministério
- [ ] Botão "Parabenizar" abre WhatsApp com mensagem pré-formatada
- [ ] Admin vê relatório de aniversariantes por mês

### Endpoints
```
GET  /api/aniversariantes.php?periodo=semana|mes
PUT  /api/users.php?id=X  → já existente, adicionar data_nascimento
```

---

## MÓDULO 03 — Mural de Oração

**Descrição:** Membros publicam pedidos de oração. Outros membros podem "orar por isso".

### Banco de Dados
```sql
CREATE TABLE pedidos_oracao (
    id           INT AUTO_INCREMENT PRIMARY KEY,
    user_id      INT NOT NULL,
    texto        TEXT NOT NULL,
    anonimo      TINYINT(1) DEFAULT 0,   -- Oculta nome do autor
    respondido   TINYINT(1) DEFAULT 0,
    ministerio_id INT DEFAULT NULL,       -- NULL = visível para todos
    created_at   TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

CREATE TABLE oracoes (
    id           INT AUTO_INCREMENT PRIMARY KEY,
    pedido_id    INT NOT NULL,
    user_id      INT NOT NULL,
    created_at   TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_oracao (pedido_id, user_id),
    FOREIGN KEY (pedido_id) REFERENCES pedidos_oracao(id) ON DELETE CASCADE
);
```

### Funcionalidades
- [ ] Membro publica pedido (com opção de anônimo)
- [ ] Feed de pedidos ordenado por recentes / mais orados
- [ ] Botão "Orar por isso" incrementa contador (cada membro 1x por pedido)
- [ ] Autor pode marcar pedido como "respondido" ✓
- [ ] Notificação quando alguém ora pelo seu pedido
- [ ] Filtro por ministério ou geral
- [ ] Admin modera (pode ocultar pedidos inadequados)
- [ ] Pedidos somem automaticamente após 30 dias

### Endpoints
```
GET    /api/oracao.php?page=1&ministerio_id=X
POST   /api/oracao.php                  → novo pedido
DELETE /api/oracao.php?id=X            → deletar próprio pedido
POST   /api/oracao-pray.php?pedido_id=X → registrar oração
PUT    /api/oracao.php?id=X            → marcar respondido
```

---

## MÓDULO 04 — Chat por Ministério

**Descrição:** Mensagens internas em tempo real (ou polling) entre membros do mesmo ministério.

### Banco de Dados
```sql
CREATE TABLE chat_mensagens (
    id            INT AUTO_INCREMENT PRIMARY KEY,
    ministerio_id INT NOT NULL,
    user_id       INT NOT NULL,
    texto         TEXT NOT NULL,
    imagem_url    LONGTEXT DEFAULT NULL,
    created_at    TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_min_time (ministerio_id, created_at),
    FOREIGN KEY (ministerio_id) REFERENCES ministerios(id) ON DELETE CASCADE,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

CREATE TABLE chat_leituras (
    user_id       INT NOT NULL,
    ministerio_id INT NOT NULL,
    lida_ate      DATETIME,
    PRIMARY KEY (user_id, ministerio_id)
);
```

### Funcionalidades
- [ ] Chat por ministério (apenas membros do ministério acessam)
- [ ] Envio de texto e imagens
- [ ] Indicador de mensagens não lidas (badge)
- [ ] Notificação push ao receber mensagem (configurável)
- [ ] Polling a cada 10s (ou SSE para tempo real)
- [ ] Líder pode fixar mensagem importante no topo
- [ ] Admin pode silenciar ou limpar histórico do chat

### Endpoints
```
GET  /api/chat.php?ministerio_id=X&desde=DATETIME → mensagens recentes
POST /api/chat.php                                 → enviar mensagem
POST /api/chat-leitura.php                         → marcar como lido
```

---

## MÓDULO 05 — Confirmação de Presença

**Descrição:** Membro confirma presença em eventos. Líder vê lista de confirmados.

### Banco de Dados
```sql
CREATE TABLE presencas (
    id         INT AUTO_INCREMENT PRIMARY KEY,
    banner_id  INT NOT NULL,          -- Evento (banner com data_evento)
    user_id    INT NOT NULL,
    status     ENUM('confirmado','cancelado') DEFAULT 'confirmado',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_presenca (banner_id, user_id),
    FOREIGN KEY (banner_id) REFERENCES banners(id) ON DELETE CASCADE,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);
```

### Funcionalidades
- [ ] Botão "Confirmar Presença" no modal do evento (app)
- [ ] Membro pode cancelar confirmação
- [ ] Contador "X confirmados" visível no card do evento
- [ ] Líder/Admin vê lista completa de confirmados com nome e foto
- [ ] Exportar lista em CSV
- [ ] Notificação para o admin quando número alvo de confirmações for atingido (configurável)
- [ ] Lembrete automático para quem confirmou (1 dia antes do evento)

### Endpoints
```
GET  /api/presenca.php?banner_id=X          → lista de confirmados
POST /api/presenca.php                      → confirmar/cancelar
GET  /api/presenca.php?banner_id=X&export=csv
```

---

## MÓDULO 06 — QR Code de Check-in

**Descrição:** Líder exibe QR Code na entrada do culto. Membro escaneia para registrar presença.

### Banco de Dados
```sql
CREATE TABLE checkins (
    id            INT AUTO_INCREMENT PRIMARY KEY,
    ministerio_id INT NOT NULL,
    data_culto    DATE NOT NULL,
    user_id       INT NOT NULL,
    checked_at    DATETIME DEFAULT NOW(),
    UNIQUE KEY uq_checkin (ministerio_id, data_culto, user_id)
);

CREATE TABLE checkin_sessions (
    id            INT AUTO_INCREMENT PRIMARY KEY,
    ministerio_id INT NOT NULL,
    token         VARCHAR(64) NOT NULL UNIQUE,
    data_culto    DATE NOT NULL,
    expires_at    DATETIME NOT NULL,
    created_by    INT NOT NULL
);
```

### Funcionalidades
- [ ] Líder gera QR Code temporário (válido por X horas) no painel
- [ ] Membro abre o app e escaneia ou clica no link do QR
- [ ] Sistema registra check-in com timestamp
- [ ] Relatório de frequência por membro (mensal/trimestral)
- [ ] Gráfico de frequência média do ministério
- [ ] Alerta para membros que faltaram mais de X cultos consecutivos

### Endpoints
```
POST /api/checkin-session.php           → gerar sessão (líder)
GET  /api/checkin-session.php?token=X  → validar token
POST /api/checkin.php                   → registrar check-in (membro)
GET  /api/checkin.php?ministerio_id=X&mes=YYYY-MM → relatório
```

---

## MÓDULO 07 — Escala de Servos

**Descrição:** Gestão de escalas de voluntários por função e culto.

### Banco de Dados
```sql
CREATE TABLE funcoes_escala (
    id            INT AUTO_INCREMENT PRIMARY KEY,
    ministerio_id INT NOT NULL,
    nome          VARCHAR(100) NOT NULL,  -- Ex: Músico, Recepção, Mídia
    cor           VARCHAR(7) DEFAULT '#1D4ED8'
);

CREATE TABLE escala (
    id            INT AUTO_INCREMENT PRIMARY KEY,
    ministerio_id INT NOT NULL,
    data_culto    DATE NOT NULL,
    funcao_id     INT NOT NULL,
    user_id       INT NOT NULL,
    confirmado    TINYINT(1) DEFAULT 0,
    observacao    VARCHAR(255),
    FOREIGN KEY (funcao_id) REFERENCES funcoes_escala(id) ON DELETE CASCADE
);
```

### Funcionalidades
- [ ] Líder cria funções (músico, recepção, mídia, etc.)
- [ ] Líder monta escala arrastando membros para cada função/data
- [ ] Membro vê sua escala do mês no app
- [ ] Notificação automática da escala (ex: 3 dias antes)
- [ ] Membro confirma ou solicita troca
- [ ] Relatório de quem mais serviu no período
- [ ] Bloqueio de data: membro informa dias que não pode servir

### Endpoints
```
GET  /api/escala.php?ministerio_id=X&mes=YYYY-MM
POST /api/escala.php                    → criar escala
PUT  /api/escala.php?id=X             → editar / confirmar
GET  /api/escala.php?user_id=me       → minha escala
```

---

## MÓDULO 08 — Galeria de Fotos

**Descrição:** Álbuns de fotos por evento, enviados pelo líder ou admin.

### Banco de Dados
```sql
CREATE TABLE galerias (
    id         INT AUTO_INCREMENT PRIMARY KEY,
    titulo     VARCHAR(200) NOT NULL,
    descricao  TEXT,
    capa_url   LONGTEXT,
    banner_id  INT DEFAULT NULL,      -- Vincula a um evento (opcional)
    ativo      TINYINT(1) DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE galeria_fotos (
    id         INT AUTO_INCREMENT PRIMARY KEY,
    galeria_id INT NOT NULL,
    url        LONGTEXT NOT NULL,
    legenda    VARCHAR(255),
    ordem      INT DEFAULT 0,
    FOREIGN KEY (galeria_id) REFERENCES galerias(id) ON DELETE CASCADE
);
```

### Funcionalidades
- [ ] Admin/Líder cria álbum e envia fotos (multi-upload)
- [ ] Galeria na home e na página do evento
- [ ] Visualizador com swipe (lightbox mobile)
- [ ] Membro pode baixar foto individualmente
- [ ] Compartilhar álbum (link público)
- [ ] Compressão automática das imagens no upload

### Endpoints
```
GET  /api/galerias.php
GET  /api/galerias.php?id=X          → fotos do álbum
POST /api/galerias.php               → criar álbum
POST /api/galeria-fotos.php          → adicionar fotos
DELETE /api/galeria-fotos.php?id=X  → remover foto
```

---

## MÓDULO 09 — Dizimar / PIX

**Descrição:** Integração com PIX para facilitar contribuições e dízimos.

### Banco de Dados
```sql
CREATE TABLE contribuicoes (
    id           INT AUTO_INCREMENT PRIMARY KEY,
    user_id      INT DEFAULT NULL,
    tipo         ENUM('dizimo','oferta','campanha') DEFAULT 'oferta',
    valor        DECIMAL(10,2),
    campanha_id  INT DEFAULT NULL,
    referencia   VARCHAR(100),        -- Mês/ano de referência para dízimo
    pago         TINYINT(1) DEFAULT 0,
    txid         VARCHAR(100),        -- ID da transação PIX (se integrado)
    created_at   TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE campanhas (
    id           INT AUTO_INCREMENT PRIMARY KEY,
    titulo       VARCHAR(200) NOT NULL,
    descricao    TEXT,
    meta_valor   DECIMAL(10,2),
    arrecadado   DECIMAL(10,2) DEFAULT 0,
    data_fim     DATE,
    ativo        TINYINT(1) DEFAULT 1
);
```

### Funcionalidades
- [ ] Chave PIX configurável no painel (cpf/cnpj/email/aleatória)
- [ ] Membro escolhe tipo (dízimo/oferta/campanha) e valor sugerido
- [ ] Gera QR Code PIX dinâmico ou exibe chave para copiar
- [ ] Campanhas com barra de progresso de meta
- [ ] Histórico de contribuições por membro (manual, sem integração bancária)
- [ ] Relatório mensal de arrecadação para admin
- [ ] Extrato individual para o membro

---

## MÓDULO 10 — Sermões / Biblioteca de Pregações

**Descrição:** Arquivo de pregações com vídeo, áudio e texto.

### Banco de Dados
```sql
CREATE TABLE sermoes (
    id           INT AUTO_INCREMENT PRIMARY KEY,
    titulo       VARCHAR(200) NOT NULL,
    pregador     VARCHAR(150),
    serie        VARCHAR(150),
    descricao    TEXT,
    video_url    VARCHAR(500),        -- YouTube/Vimeo embed
    audio_url    VARCHAR(500),
    texto_url    VARCHAR(500),        -- PDF
    capa_url     LONGTEXT,
    data_pregacao DATE,
    tags         JSON,                -- Ex: ["fé","família","cura"]
    ativo        TINYINT(1) DEFAULT 1,
    views        INT DEFAULT 0,
    created_at   TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);
```

### Funcionalidades
- [ ] Listagem com busca por título, pregador, série ou tag
- [ ] Player de vídeo inline (YouTube embed)
- [ ] Player de áudio nativo
- [ ] Séries agrupadas
- [ ] Membro salva favoritos
- [ ] Compartilhar sermão
- [ ] Contador de visualizações
- [ ] Notificação quando novo sermão for publicado (opcional)

---

## MÓDULO 11 — Transmissão ao Vivo

**Descrição:** Embed do YouTube/Instagram Live direto no app com chat simples.

### Banco de Dados
```sql
CREATE TABLE lives (
    id           INT AUTO_INCREMENT PRIMARY KEY,
    titulo       VARCHAR(200),
    plataforma   ENUM('youtube','instagram','facebook') DEFAULT 'youtube',
    url_embed    VARCHAR(500) NOT NULL,
    ao_vivo      TINYINT(1) DEFAULT 0,   -- Controla se exibe o banner "AO VIVO"
    inicio       DATETIME,
    created_at   TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);
```

### Funcionalidades
- [ ] Admin configura URL da live e ativa com um clique
- [ ] Banner "AO VIVO" aparece em destaque na home quando ativo
- [ ] Player responsivo com embed do YouTube/Instagram
- [ ] Notificação push "A live começou!" para todos os membros
- [ ] Histórico de lives anteriores

---

## MÓDULO 12 — Visitantes

**Descrição:** Cadastro rápido de visitantes durante o culto, com acompanhamento pastoral.

### Banco de Dados
```sql
CREATE TABLE visitantes (
    id           INT AUTO_INCREMENT PRIMARY KEY,
    nome         VARCHAR(150) NOT NULL,
    telefone     VARCHAR(20),
    email        VARCHAR(150),
    como_chegou  VARCHAR(100),        -- Ex: Convite de membro, redes sociais
    ministerio_id INT DEFAULT NULL,   -- Qual culto visitou
    data_visita  DATE DEFAULT (CURRENT_DATE),
    acompanhado  TINYINT(1) DEFAULT 0,
    observacao   TEXT,
    created_by   INT,                 -- Quem cadastrou
    created_at   TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE visitante_followup (
    id           INT AUTO_INCREMENT PRIMARY KEY,
    visitante_id INT NOT NULL,
    user_id      INT NOT NULL,        -- Quem fez o contato
    tipo         ENUM('ligacao','whatsapp','visita','email'),
    descricao    TEXT,
    created_at   TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);
```

### Funcionalidades
- [ ] Líder cadastra visitante no celular durante/após o culto
- [ ] Lista de visitantes com filtro por data/ministério
- [ ] Registro de follow-up (contato pastoral)
- [ ] Alerta para visitantes sem follow-up após X dias
- [ ] Conversão de visitante em membro com 1 clique
- [ ] Relatório mensal de visitantes novos vs. recorrentes

---

## MÓDULO 13 — Relatórios e Dashboard Avançado

**Descrição:** Gráficos e indicadores de crescimento da igreja.

### Funcionalidades
- [ ] Crescimento de membros (gráfico por mês)
- [ ] Frequência média dos cultos (baseado em check-ins)
- [ ] Membros mais ativos (engajamento no app)
- [ ] Mapa de membros por bairro/cidade (CEP → coordenadas)
- [ ] Taxa de retenção de visitantes
- [ ] Comparativo de arrecadação mês a mês
- [ ] Exportar relatórios em PDF

---

## MÓDULO 14 — E-mail em Massa

**Descrição:** Envio de e-mail para todos os membros ou grupos específicos.

### Banco de Dados
```sql
CREATE TABLE email_campanhas (
    id           INT AUTO_INCREMENT PRIMARY KEY,
    assunto      VARCHAR(255) NOT NULL,
    corpo_html   LONGTEXT NOT NULL,
    destinatarios ENUM('todos','role','ministerio') DEFAULT 'todos',
    filtro_valor VARCHAR(100),         -- role ou ministerio_id
    enviados     INT DEFAULT 0,
    status       ENUM('rascunho','enviando','concluido') DEFAULT 'rascunho',
    created_at   TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    sent_at      DATETIME DEFAULT NULL
);
```

### Funcionalidades
- [ ] Editor de e-mail com template da igreja (logo, cores)
- [ ] Segmentação: todos / por role / por ministério
- [ ] Agendamento de envio
- [ ] Estatísticas: enviados, abertos (pixel de rastreamento), clicados
- [ ] Integração com SMTP (Hostinger ou SendGrid)
- [ ] Unsubscribe automático com link no rodapé

---

## Tabela de Complexidade e Valor

| Módulo | Complexidade | Valor Estimado |
|--------|-------------|----------------|
| 01 — Devocionais Diários | Baixa | ⭐ |
| 02 — Aniversariantes | Baixa | ⭐ |
| 03 — Mural de Oração | Média | ⭐⭐ |
| 04 — Chat por Ministério | Alta | ⭐⭐⭐ |
| 05 — Confirmação de Presença | Baixa | ⭐ |
| 06 — QR Code Check-in | Média | ⭐⭐ |
| 07 — Escala de Servos | Alta | ⭐⭐⭐ |
| 08 — Galeria de Fotos | Média | ⭐⭐ |
| 09 — Dizimar / PIX | Média | ⭐⭐ |
| 10 — Sermões / Biblioteca | Média | ⭐⭐ |
| 11 — Transmissão ao Vivo | Baixa | ⭐ |
| 12 — Visitantes | Média | ⭐⭐ |
| 13 — Relatórios Avançados | Alta | ⭐⭐⭐ |
| 14 — E-mail em Massa | Alta | ⭐⭐⭐ |

---

## Sugestão de Pacotes Comerciais

### Pacote Essencial
Módulos: Devocionais + Aniversariantes + Confirmação de Presença + Transmissão ao Vivo

### Pacote Comunidade
Módulos: Mural de Oração + Chat + Galeria de Fotos + Visitantes

### Pacote Gestão
Módulos: Escala de Servos + Check-in + Relatórios + E-mail em Massa

### Pacote Completo
Todos os módulos

---

*Documento gerado em 2025 — App Igreja by HztDavi*
