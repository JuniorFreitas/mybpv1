-- Entrevistas do recrutamento que podem ter sido gravadas com DIA e MÊS trocados.
-- SÓ LEITURA (um único SELECT). MySQL 8.
--
-- Defeito: os campos de data e hora enviavam mês/dia/ano e o servidor lia dia/mês/ano.
--   Dia até 12  -> gravava trocado, sem avisar (é o que esta consulta procura).
--   Dia acima de 12 -> dava erro e nada era gravado.
--
-- ANTES DE RODAR: troque a data abaixo pelo dia em que a versão com o Vite foi publicada em
-- produção. 2026-11-18 é o dia do commit; a publicação pode ter sido depois.
--
-- Como funciona: o histórico guarda o texto que a tela enviou. Só entra o que apareceu pela
-- primeira vez depois da publicação e continua gravado no feedback.
--
-- Coluna "avaliacao":
--   1-PROVAVEL_TROCADA : a data gravada não faz sentido (antes do cadastro ou mais de 60 dias
--                        depois) e a invertida faz.
--   2-CONFERIR         : as duas datas são possíveis; confirme com quem marcou.
--   3-PROVAVEL_CORRETA : só a data gravada faz sentido.

WITH parametros AS (
    SELECT DATE('2026-11-18') AS publicado_em
),
enviadas AS (
    SELECT
        h.empresa_id,
        h.curriculo_id,
        JSON_UNQUOTE(JSON_EXTRACT(h.request_completo, '$.data_entrevista')) AS texto,
        h.user_id,
        h.data_acao
    FROM recrutamento_historicos h
    WHERE h.acao = 'atualizado'
      AND h.modulo = 'curriculo'
      AND JSON_UNQUOTE(JSON_EXTRACT(h.request_completo, '$.interesse')) IN ('true', '1')
),
primeiras AS (
    -- primeira vez que cada texto foi enviado para o candidato (quem escolheu a data)
    SELECT empresa_id, curriculo_id, texto, data_acao AS escolhida_em, user_id
    FROM (
        SELECT e.*, ROW_NUMBER() OVER (PARTITION BY empresa_id, curriculo_id, texto ORDER BY data_acao) AS ordem
        FROM enviadas e
        WHERE texto REGEXP '^[0-9]{2}/[0-9]{2}/[0-9]{4} .+ [0-9]{2}:[0-9]{2}$'
    ) ordenadas
    WHERE ordem = 1
),
datas AS (
    SELECT
        p.*,
        STR_TO_DATE(CONCAT(LEFT(p.texto, 10), ' ', RIGHT(p.texto, 5)), '%d/%m/%Y %H:%i') AS gravada,
        STR_TO_DATE(CONCAT(LEFT(p.texto, 10), ' ', RIGHT(p.texto, 5)), '%m/%d/%Y %H:%i') AS invertida
    FROM primeiras p
)
SELECT
    CASE
        WHEN DATE(d.invertida) BETWEEN DATE(d.escolhida_em) AND DATE(d.escolhida_em) + INTERVAL 60 DAY
             AND DATE(d.gravada) NOT BETWEEN DATE(d.escolhida_em) AND DATE(d.escolhida_em) + INTERVAL 60 DAY
            THEN '1-PROVAVEL_TROCADA'
        WHEN DATE(d.gravada) BETWEEN DATE(d.escolhida_em) AND DATE(d.escolhida_em) + INTERVAL 60 DAY
             AND DATE(d.invertida) NOT BETWEEN DATE(d.escolhida_em) AND DATE(d.escolhida_em) + INTERVAL 60 DAY
            THEN '3-PROVAVEL_CORRETA'
        ELSE '2-CONFERIR'
    END AS avaliacao,
    f.empresa_id,
    f.id AS feedback_id,
    c.id AS curriculo_id,
    c.nome AS candidato,
    DATE_FORMAT(d.gravada, '%d/%m/%Y %H:%i') AS data_gravada,
    DATE_FORMAT(d.invertida, '%d/%m/%Y %H:%i') AS data_provavel,
    DATE_FORMAT(d.escolhida_em, '%d/%m/%Y %H:%i') AS marcada_em,
    u.nome AS marcada_por,
    f.envia_mail_proxima_etapa AS enviou_email,
    f.envia_whatsapp AS enviou_whatsapp
FROM datas d
JOIN parametros x ON d.escolhida_em >= x.publicado_em
JOIN feedback_curriculos f
    ON f.curriculo_id = d.curriculo_id
   AND f.empresa_id = d.empresa_id
   AND f.deleted_at IS NULL
   AND DATE_FORMAT(f.data_entrevista, '%Y-%m-%d %H:%i') = DATE_FORMAT(d.gravada, '%Y-%m-%d %H:%i')
JOIN curriculos c ON c.id = f.curriculo_id AND c.deleted_at IS NULL
LEFT JOIN users u ON u.id = d.user_id
-- dia acima de 12 não troca (dava erro); dia igual ao mês não muda nada
WHERE DAY(d.gravada) <= 12
  AND DAY(d.gravada) <> MONTH(d.gravada)
ORDER BY avaliacao, f.empresa_id, d.gravada;
