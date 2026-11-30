-- --------------------------------------------------------
-- 1. Insertar Roles iniciales
-- --------------------------------------------------------
INSERT INTO `rol` (`id`, `nombre`, `activo`, `vigencia`) VALUES
(1, 'Administrador', 1, 1),
(2, 'Editor', 1, 1);

-- --------------------------------------------------------
-- 2. Insertar Usuario Administrativo por defecto
-- Usuario: admin 
-- Contraseña: admin123
-- --------------------------------------------------------
INSERT INTO `usuario` (`id`, `id_rol`, `usuario`, `clave`, `nombres`, `paterno`, `materno`, `activo`, `vigencia`) VALUES
(1, 1, 'admin', '$2y$12$GEnMzSc4iEvgD6A/TwU7B.1uasDeDehwgO8Sj5mCT1On8cLgAKePq', 'Administrador', 'General', '', 1, 1);

-- --------------------------------------------------------
-- 3. Insertar Tipos de Canción básicos
-- --------------------------------------------------------
INSERT INTO `tipo_cancion` (`id`, `nombre`, `activo`, `vigencia`) VALUES
(1, 'Alabanza', 1, 1),
(2, 'Coro', 1, 1),
(3, 'Himno', 1, 1),
(4, 'Mix', 1, 1);
