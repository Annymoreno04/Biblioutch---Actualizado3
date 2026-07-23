-- ============================================
-- MIGRACIÓN V2: Actualización tabla codigos_verificacion
-- ============================================
-- Ejecutar SOLO si la tabla ya existe con la estructura anterior
-- y se desea migrar a la nueva estructura con estado, fecha_generacion, fecha_expiracion
-- ============================================

-- 1. Renombrar columnas existentes (si la tabla ya existe)
ALTER TABLE codigos_verificacion
  CHANGE COLUMN `usado` `estado` ENUM('Pendiente','Verificado','Expirado') NOT NULL DEFAULT 'Pendiente',
  CHANGE COLUMN `created_at` `fecha_generacion` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CHANGE COLUMN `expira_at` `fecha_expiracion` DATETIME NOT NULL;

-- 2. Actualizar registros existentes: si usado=1 pasar a 'Verificado', si expiró pasar a 'Expirado'
UPDATE codigos_verificacion SET estado = 'Verificado' WHERE estado = 'Verificado' AND fecha_expiracion > NOW();
UPDATE codigos_verificacion SET estado = 'Expirado' WHERE estado = 'Pendiente' AND fecha_expiracion <= NOW();
-- Nota: estado se inicializa como 'Pendiente' al insertar, los registros anteriores
-- pueden tener valores numéricos (0/1) que MySQL convertirá automáticamente a '' o 'Pendiente'
-- Ejecutar esto para limpiar:
UPDATE codigos_verificacion SET estado = 'Pendiente' WHERE estado NOT IN ('Pendiente','Verificado','Expirado');

-- ============================================
-- Si es una instalación NUEVA, usar esta definición:
-- ============================================
-- CREATE TABLE IF NOT EXISTS `codigos_verificacion` (
--   `id` int(11) NOT NULL AUTO_INCREMENT,
--   `correo` varchar(100) NOT NULL,
--   `codigo` int(11) NOT NULL,
--   `estado` enum('Pendiente','Verificado','Expirado') NOT NULL DEFAULT 'Pendiente',
--   `fecha_generacion` datetime NOT NULL DEFAULT current_timestamp(),
--   `fecha_expiracion` datetime NOT NULL,
--   PRIMARY KEY (`id`),
--   KEY `correo` (`correo`),
--   KEY `idx_expiracion` (`fecha_expiracion`)
-- ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
