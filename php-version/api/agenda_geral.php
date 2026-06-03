<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    json_error('Método não permitido.', 405);
}

$uid = get_current_unidade_id();

$agendas = db_query(
    "SELECT
        a.id, a.titulo, a.descricao, a.data_evento, a.local_evento,
        a.valor, a.vestimenta, a.o_que_levar, a.link_inscricao,
        m.nome AS ministerio_nome, m.slug AS ministerio_slug, m.id AS ministerio_id,
        'agenda' AS tipo
    FROM agendas a
    INNER JOIN ministerios m ON m.id = a.ministerio_id
    WHERE m.ativo = 1
      AND (m.unidade_id = ? OR m.unidade_id IS NULL)
      AND a.data_evento >= DATE_FORMAT(CURDATE(), '%Y-%m-01')
    ORDER BY a.data_evento ASC",
    [$uid]
);

$banners = [];
try {
    $banners = db_query(
        "SELECT
            id, titulo, descricao, data_evento, local_evento,
            valor, vestimenta, o_que_levar, link_inscricao,
            'Igreja' AS ministerio_nome, NULL AS ministerio_slug, NULL AS ministerio_id,
            'banner' AS tipo
        FROM banners
        WHERE data_evento IS NOT NULL AND ativo = 1
          AND data_evento >= DATE_FORMAT(CURDATE(), '%Y-%m-01')
        ORDER BY data_evento ASC",
        []
    );
} catch (\Throwable $e) {}

$all = array_merge($agendas, $banners);
usort($all, fn($a, $b) => strcmp($a['data_evento'] ?? '', $b['data_evento'] ?? ''));

// Fixed schedules — try with semana_do_mes first, fall back if column doesn't exist yet
$horarios = [];
$_order = "ORDER BY CASE h.dia_semana
    WHEN 'Domingo' THEN 0
    WHEN 'Segunda' THEN 1 WHEN 'Segunda-feira' THEN 1
    WHEN 'Terça' THEN 2 WHEN 'Terça-feira' THEN 2 WHEN 'Terca' THEN 2
    WHEN 'Quarta' THEN 3 WHEN 'Quarta-feira' THEN 3
    WHEN 'Quinta' THEN 4 WHEN 'Quinta-feira' THEN 4
    WHEN 'Sexta' THEN 5 WHEN 'Sexta-feira' THEN 5
    WHEN 'Sábado' THEN 6 WHEN 'Sabado' THEN 6
    ELSE 7 END, h.horario ASC";
$_where = "WHERE m.ativo = 1 AND h.ativo = 1 AND (m.unidade_id = ? OR m.unidade_id IS NULL)";
try {
    $horarios = db_query(
        "SELECT h.id, h.titulo, h.dia_semana, h.horario, h.local_evento, h.observacao, h.semana_do_mes,
                m.nome AS ministerio_nome, m.slug AS ministerio_slug, m.id AS ministerio_id
         FROM horarios_ministerios h
         INNER JOIN ministerios m ON m.id = h.ministerio_id
         {$_where} {$_order}",
        [$uid]
    );
} catch (\Throwable $e) {
    // semana_do_mes column not yet created — fallback without it
    try {
        $horarios = db_query(
            "SELECT h.id, h.titulo, h.dia_semana, h.horario, h.local_evento, h.observacao, NULL AS semana_do_mes,
                    m.nome AS ministerio_nome, m.slug AS ministerio_slug, m.id AS ministerio_id
             FROM horarios_ministerios h
             INNER JOIN ministerios m ON m.id = h.ministerio_id
             {$_where} {$_order}",
            [$uid]
        );
    } catch (\Throwable $e2) {}
}

json_ok(['events' => $all, 'horarios' => $horarios]);
