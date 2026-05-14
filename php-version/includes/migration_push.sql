-- Subscriptions de push por dispositivo/usuário
CREATE TABLE IF NOT EXISTS push_subscriptions (
    id         INT AUTO_INCREMENT PRIMARY KEY,
    user_id    INT NOT NULL,
    endpoint   TEXT NOT NULL,
    p256dh     VARCHAR(255) NOT NULL,
    auth       VARCHAR(255) NOT NULL,
    created_at DATETIME DEFAULT NOW(),
    UNIQUE KEY uq_endpoint (endpoint(191))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Preferências: quais ministérios o membro quer receber notificações
CREATE TABLE IF NOT EXISTS user_ministry_notify (
    id               INT AUTO_INCREMENT PRIMARY KEY,
    user_id          INT NOT NULL,
    ministerio_id    INT NOT NULL,
    notify_events    TINYINT(1) NOT NULL DEFAULT 1,
    notify_schedules TINYINT(1) NOT NULL DEFAULT 1,
    UNIQUE KEY uq_user_min (user_id, ministerio_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Log para evitar notificações duplicadas do cron
CREATE TABLE IF NOT EXISTS push_notification_log (
    id            INT AUTO_INCREMENT PRIMARY KEY,
    lock_key      VARCHAR(100) NOT NULL,
    ministerio_id INT NOT NULL,
    sent_count    INT NOT NULL DEFAULT 0,
    created_at    DATETIME DEFAULT NOW(),
    UNIQUE KEY uq_lock (lock_key)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
