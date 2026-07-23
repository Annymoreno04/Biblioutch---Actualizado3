-- ============================================
-- MIGRACIÓN: Autenticación con verificación
-- ============================================

-- 1. Tabla de personal autorizado
CREATE TABLE IF NOT EXISTS `personal_autorizado` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `nombre_completo` varchar(150) NOT NULL,
  `correo_institucional` varchar(100) NOT NULL,
  `tipo_usuario` enum('Administrador','Suplente') NOT NULL,
  `estado` enum('Activo','Inactivo') DEFAULT 'Activo',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `correo_institucional` (`correo_institucional`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- 2. Tabla de códigos de verificación (estructura actualizada)
CREATE TABLE IF NOT EXISTS `codigos_verificacion` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `correo` varchar(100) NOT NULL,
  `codigo` int(11) NOT NULL,
  `estado` enum('Pendiente','Verificado','Expirado') NOT NULL DEFAULT 'Pendiente',
  `fecha_generacion` datetime NOT NULL DEFAULT current_timestamp(),
  `fecha_expiracion` datetime NOT NULL,
  PRIMARY KEY (`id`),
  KEY `correo` (`correo`),
  KEY `idx_expiracion` (`fecha_expiracion`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- 3. Tabla de auditoría
CREATE TABLE IF NOT EXISTS `auditoria` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `usuario_nombre` varchar(150) NOT NULL,
  `tipo_usuario` varchar(50) NOT NULL,
  `accion` varchar(255) NOT NULL,
  `detalle` text DEFAULT NULL,
  `fecha` date NOT NULL,
  `hora` time NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `fecha` (`fecha`),
  KEY `usuario_nombre` (`usuario_nombre`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Datos de prueba: personal autorizado
INSERT INTO `personal_autorizado` (`nombre_completo`, `correo_institucional`, `tipo_usuario`, `estado`) VALUES
('Juan Pérez', 'juan.perez@utch.edu.co', 'Administrador', 'Activo'),
('María López', 'maria.lopez@utch.edu.co', 'Suplente', 'Activo');
