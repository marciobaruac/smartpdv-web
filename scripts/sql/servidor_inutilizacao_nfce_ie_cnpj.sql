-- Inutilização NFC-e: grava a IE e o CNPJ do emissor em cada inutilização.
-- Rode no banco do servidor (phpMyAdmin > aba SQL). Pode rodar mais de uma vez sem problema.
-- (Equivale à migration 2026_12_11_000001_add_ie_cnpj_to_nfce_inutilizacoes_table.)

-- 1) Tabela de inutilizações (só cria se ainda não existir no servidor)
CREATE TABLE IF NOT EXISTS `nfce_inutilizacoes` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `serie` int NOT NULL,
  `numero_inicio` int NOT NULL,
  `numero_final` int NOT NULL,
  `ano` int NOT NULL,
  `justificativa` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `protocolo` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `status` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'inutilizado',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`)
) DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `migrations` (`migration`, `batch`)
SELECT t.m, t.b FROM (SELECT '2026_06_11_000001_create_nfce_inutilizacoes_table' AS m, (SELECT COALESCE(MAX(`batch`), 0) + 1 FROM `migrations`) AS b) t
WHERE NOT EXISTS (SELECT 1 FROM `migrations` WHERE `migration` = t.m);

-- 2) Colunas ie e cnpj (só adiciona se ainda não existirem)
SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'nfce_inutilizacoes' AND COLUMN_NAME = 'ie');
SET @sql := IF(@existe = 0,
  'ALTER TABLE `nfce_inutilizacoes` ADD COLUMN `ie` varchar(20) COLLATE utf8mb4_unicode_ci NULL AFTER `serie`, ADD INDEX `nfce_inutilizacoes_ie_index` (`ie`)',
  'SELECT ''coluna ie ja existe''');
PREPARE st FROM @sql; EXECUTE st; DEALLOCATE PREPARE st;

SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'nfce_inutilizacoes' AND COLUMN_NAME = 'cnpj');
SET @sql := IF(@existe = 0,
  'ALTER TABLE `nfce_inutilizacoes` ADD COLUMN `cnpj` varchar(20) COLLATE utf8mb4_unicode_ci NULL AFTER `ie`',
  'SELECT ''coluna cnpj ja existe''');
PREPARE st FROM @sql; EXECUTE st; DEALLOCATE PREPARE st;

INSERT INTO `migrations` (`migration`, `batch`)
SELECT t.m, t.b FROM (SELECT '2026_12_11_000001_add_ie_cnpj_to_nfce_inutilizacoes_table' AS m, (SELECT COALESCE(MAX(`batch`), 0) + 1 FROM `migrations`) AS b) t
WHERE NOT EXISTS (SELECT 1 FROM `migrations` WHERE `migration` = t.m);

-- 3) Conferência
SHOW COLUMNS FROM `nfce_inutilizacoes`;
