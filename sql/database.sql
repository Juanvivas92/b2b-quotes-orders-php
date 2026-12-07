CREATE TABLE IF NOT EXISTS `users` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `name` VARCHAR(100) NOT NULL,
  `email` VARCHAR(120) NOT NULL UNIQUE,
  `password_hash` VARCHAR(255) NOT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `settings` (
  `id` INT UNSIGNED PRIMARY KEY,
  `exchange_rate` DECIMAL(12,4) NOT NULL DEFAULT 50.0000,
  `secondary_currency` VARCHAR(10) NOT NULL DEFAULT 'VES',
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `b2b_companies` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `company_name` VARCHAR(140) NOT NULL,
  `tax_id` VARCHAR(40) DEFAULT NULL,
  `contact_name` VARCHAR(120) NOT NULL,
  `contact_email` VARCHAR(120) NOT NULL,
  `payment_terms` VARCHAR(60) NOT NULL DEFAULT 'Crédito 15 días',
  `credit_limit_usd` DECIMAL(12,2) NOT NULL DEFAULT 5000.00,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `quotes` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `quote_code` VARCHAR(30) NOT NULL UNIQUE,
  `company_id` INT UNSIGNED NOT NULL,
  `status` ENUM('Borrador', 'Enviada', 'Aprobada', 'Orden Generada', 'Cobrada') NOT NULL DEFAULT 'Borrador',
  `payment_terms` VARCHAR(60) NOT NULL DEFAULT 'Crédito 15 días',
  `discount_pct` DECIMAL(5,2) NOT NULL DEFAULT 0.00,
  `subtotal_usd` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `total_usd` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `rate_snapshot` DECIMAL(12,4) NOT NULL DEFAULT 50.0000,
  `paid_usd` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `notes` TEXT DEFAULT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT `fk_quotes_company` FOREIGN KEY (`company_id`) REFERENCES `b2b_companies` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `quote_items` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `quote_id` INT UNSIGNED NOT NULL,
  `item_name` VARCHAR(160) NOT NULL,
  `quantity` DECIMAL(10,2) NOT NULL DEFAULT 1.00,
  `unit_price_usd` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `line_total_usd` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  CONSTRAINT `fk_items_quote` FOREIGN KEY (`quote_id`) REFERENCES `quotes` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `settings` (`id`, `exchange_rate`, `secondary_currency`) VALUES
(1, 50.0000, 'VES')
ON DUPLICATE KEY UPDATE `exchange_rate` = `exchange_rate`;

INSERT INTO `users` (`name`, `email`, `password_hash`) VALUES
('Operador B2B Demo', 'b2b@ops-portfolio.local', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi')
ON DUPLICATE KEY UPDATE `name` = `name`;

INSERT INTO `b2b_companies` (`company_name`, `tax_id`, `contact_name`, `contact_email`, `payment_terms`, `credit_limit_usd`) VALUES
('Logística Andina C.A.', 'J-40192831-0', 'Carlos Mendoza', 'compras@logisticaandina.example', 'Crédito 15 días', 8000.00),
('Distribuidora Horizonte S.A.', 'J-31984722-5', 'Mariana Silva', 'msilva@horizonte.example', 'Contado', 5000.00),
('Taller Industrial Sur', 'J-50291834-1', 'Pedro Rivas', 'privassur@industrial.example', 'Crédito 30 días', 10000.00);

INSERT INTO `quotes` (`quote_code`, `company_id`, `status`, `payment_terms`, `discount_pct`, `subtotal_usd`, `total_usd`, `rate_snapshot`, `paid_usd`, `notes`) VALUES
('COT-2026-101', 1, 'Orden Generada', 'Crédito 15 días', 5.00, 1200.00, 1140.00, 50.0000, 500.00, 'Entrega parcial programada esta semana con guía de despacho.'),
('COT-2026-102', 2, 'Enviada', 'Contado', 0.00, 650.00, 650.00, 50.0000, 0.00, 'Cotización enviada al departamento de compras para aprobación.'),
('COT-2026-103', 3, 'Cobrada', 'Crédito 30 días', 10.00, 2000.00, 1800.00, 50.0000, 1800.00, 'Orden cerrada y saldo conciliado.');

INSERT INTO `quote_items` (`quote_id`, `item_name`, `quantity`, `unit_price_usd`, `line_total_usd`) VALUES
(1, 'Paquete Soporte Operativo Mensual (SLA Estándar)', 2.00, 450.00, 900.00),
(1, 'Configuración y Migración de Catálogo Inicial', 1.00, 300.00, 300.00),
(2, 'Auditoría y Limpieza de Base de Datos de Clientes', 1.00, 650.00, 650.00),
(3, 'Módulo de Reportes Operativos y Exportación CSV', 2.00, 1000.00, 2000.00);