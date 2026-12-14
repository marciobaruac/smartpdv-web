-- Correção do contador da NFC-e série 2 (notificação SEFAZ-MT 459460)
--
-- Situação: em abril/2026 foram emitidas NFC-e da série 2 com números altos (até 32437).
-- O PDV seguiu a sequência normal (está por volta de 17592) e a SEFAZ considera tudo entre
-- o número atual e 32437 como numeração faltando (faixa 16943 a 31925 da notificação).
--
-- Este script coloca o contador da série 2 no maior número já usado/inutilizado,
-- assim a próxima NFC-e sai em 32438 e a faixa antiga pode ser inutilizada.
--
-- RODE FORA DO HORÁRIO DE VENDA (nenhum caixa emitindo NFC-e) e faça backup antes.
-- Depois disso: abra a inutilização, gere a prévia da notificação e inutilize a faixa
-- 16943 a 31925 (o sistema separa só os números livres).

-- 1) Conferência ANTES (anote o valor de ultimo_numero_nfce)
SELECT id, numero_serie_nfce, ultimo_numero_nfce FROM config_notas;

SELECT 'maior numero usado serie 2' AS item, MAX(n) AS numero FROM (
  SELECT CAST(SUBSTRING(chave, 26, 9) AS UNSIGNED) AS n FROM venda_caixas
   WHERE LENGTH(chave) = 44 AND SUBSTRING(chave, 21, 2) = '65' AND SUBSTRING(chave, 23, 3) = '002'
     AND estado NOT LIKE 'REJEITADO%'
  UNION ALL
  SELECT CAST(SUBSTRING(chave, 26, 9) AS UNSIGNED) FROM vendas
   WHERE LENGTH(chave) = 44 AND SUBSTRING(chave, 21, 2) = '65' AND SUBSTRING(chave, 23, 3) = '002'
     AND estado NOT LIKE 'REJEITADO%'
) u
UNION ALL
SELECT 'maior numero inutilizado serie 2', MAX(numero_final) FROM nfce_inutilizacoes WHERE serie = 2;

-- 2) Ajuste: contador = maior entre (atual, maior usado, maior inutilizado). Nunca diminui.
UPDATE config_notas c
JOIN (
  SELECT GREATEST(
    COALESCE((SELECT MAX(CAST(SUBSTRING(chave, 26, 9) AS UNSIGNED)) FROM venda_caixas
               WHERE LENGTH(chave) = 44 AND SUBSTRING(chave, 21, 2) = '65' AND SUBSTRING(chave, 23, 3) = '002'
                 AND estado NOT LIKE 'REJEITADO%'), 0),
    COALESCE((SELECT MAX(CAST(SUBSTRING(chave, 26, 9) AS UNSIGNED)) FROM vendas
               WHERE LENGTH(chave) = 44 AND SUBSTRING(chave, 21, 2) = '65' AND SUBSTRING(chave, 23, 3) = '002'
                 AND estado NOT LIKE 'REJEITADO%'), 0),
    COALESCE((SELECT MAX(numero_final) FROM nfce_inutilizacoes WHERE serie = 2), 0)
  ) AS maior
) m
SET c.ultimo_numero_nfce = GREATEST(c.ultimo_numero_nfce, m.maior)
WHERE c.numero_serie_nfce = 2;

-- 3) Conferência DEPOIS (esperado: 32437 ou maior; a próxima NFC-e sai com +1)
SELECT id, numero_serie_nfce, ultimo_numero_nfce, ultimo_numero_nfce + 1 AS proxima_nfce FROM config_notas;

-- Para desfazer (se precisar), volte o valor anotado no passo 1:
-- UPDATE config_notas SET ultimo_numero_nfce = <valor anotado> WHERE numero_serie_nfce = 2;
