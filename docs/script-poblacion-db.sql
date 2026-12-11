-- --------------------------------------------------------
-- 1. Insertar Roles iniciales (Globales y por Iglesia)
-- --------------------------------------------------------
INSERT INTO `rol` (`id`, `nombre`, `ambito`, `activo`, `vigencia`) VALUES
(1, 'Administrador', 'IGLESIA', 1, 1),
(2, 'Editor', 'IGLESIA', 1, 1),
(3, 'Visualizador', 'IGLESIA', 1, 1),
(4, 'Super Administrador', 'GLOBAL', 1, 1),
(5, 'Personal', 'PERSONAL', 1, 1);

-- --------------------------------------------------------
-- 2. Insertar Usuario Administrativo por defecto
-- Usuario: admin
-- Contraseña: admin123
-- --------------------------------------------------------
INSERT INTO `usuario` (`id`, `uuid`, `id_rol`, `usuario`, `clave`, `nombres`, `paterno`, `materno`, `activo`, `vigencia`) VALUES
(1, LOWER(UUID()), 1, 'admin', '$2y$12$GEnMzSc4iEvgD6A/TwU7B.1uasDeDehwgO8Sj5mCT1On8cLgAKePq', 'Administrador', 'General', '', 1, 1);

-- --------------------------------------------------------
-- 3. Insertar Iglesia inicial y Perfiles del administrador
-- --------------------------------------------------------
INSERT INTO `iglesia` (`id`, `uuid`, `nombre`, `fecha_cre`, `usuario_cre`, `activo`, `vigencia`) VALUES
(1, LOWER(UUID()), 'Iglesia Principal', NOW(), 1, 1, 1);

INSERT INTO `usuario_perfil` (`id_usuario`, `id_rol`, `id_iglesia`, `fecha_cre`, `usuario_cre`, `activo`, `vigencia`) VALUES
(1, 4, NULL, NOW(), 1, 1, 1),
(1, 1, 1, NOW(), 1, 1, 1);

-- --------------------------------------------------------
-- 4. Insertar Tipos de Canción básicos (Globales)
-- --------------------------------------------------------
INSERT INTO `tipo_cancion` (`id`, `uuid`, `nombre`, `activo`, `vigencia`) VALUES
(1, LOWER(UUID()), 'Alabanza', 1, 1),
(2, LOWER(UUID()), 'Coro', 1, 1),
(3, LOWER(UUID()), 'Himno', 1, 1),
(4, LOWER(UUID()), 'Mix', 1, 1);

-- --------------------------------------------------------
-- 4b. Insertar Idioma por defecto (Global)
-- --------------------------------------------------------
INSERT INTO `idioma` (`id`, `uuid`, `nombre`, `fecha_cre`, `activo`, `vigencia`) VALUES
(1, LOWER(UUID()), 'Español', NOW(), 1, 1);

-- --------------------------------------------------------
-- 5. Insertar Parámetros del sistema para la Iglesia inicial
-- --------------------------------------------------------
INSERT INTO `parametro` (`uuid`, `id_iglesia`, `clave`, `valor`, `descripcion`, `activo`, `vigencia`) VALUES
(LOWER(UUID()), 1, 'MAX_CARACTERES_LINEA', '45', 'Máximo de caracteres permitidos por línea en cada diapositiva (0 = sin límite)', 1, 1),
(LOWER(UUID()), 1, 'PROYECTOR_BG_COLOR', '#0f172a', 'Color de fondo por defecto del proyector de diapositivas (hexadecimal)', 1, 1),
(LOWER(UUID()), 1, 'PROYECTOR_TEXT_COLOR', '#f8fafc', 'Color de texto por defecto del proyector de diapositivas (hexadecimal)', 1, 1),
(LOWER(UUID()), 1, 'PROYECTOR_TEXT_TITLE_COLOR', '#fbbf24', 'Color de títulos y secciones por defecto del proyector de diapositivas (hexadecimal)', 1, 1),
(LOWER(UUID()), 1, 'HIMNARIO_FONT_SIZE', '68', 'Tamaño base de letra (px) en el visor local del Himnario', 1, 1),
(LOWER(UUID()), 1, 'BIBLIA_FONT_SIZE', '52', 'Tamaño base de letra (px) en el visor local de Biblia', 1, 1),
(LOWER(UUID()), 1, 'BIBLIA_MAX_LECTURAS', '10', 'Lecturas de biblia máxima consecutivas (abiertas simultáneamente)', 1, 1),
(LOWER(UUID()), 1, 'PROYECTOR_FONT_SIZE', '68', 'Tamaño base de letra (px) en el proyector (visor externo)', 1, 1),
(LOWER(UUID()), 1, 'PROYECTOR_SALVAPANTALLAS', 'salvapantallas.svg', 'Nombre del archivo de imagen en public/assets/img/ para el salvapantallas del proyector externo', 1, 1);

-- --------------------------------------------------------
-- 6. Insertar Tonos musicales iniciales (Globales)
-- --------------------------------------------------------
INSERT INTO `tono` (`nombre`, `orden`, `activo`, `vigencia`) VALUES
('C', 1, 1, 1),
('Cm', 2, 1, 1),
('C#', 3, 1, 1),
('C#m', 4, 1, 1),
('D', 5, 1, 1),
('Dm', 6, 1, 1),
('Eb', 7, 1, 1),
('E', 8, 1, 1),
('Em', 9, 1, 1),
('F', 10, 1, 1),
('Fm', 11, 1, 1),
('F#', 12, 1, 1),
('F#m', 13, 1, 1),
('G', 14, 1, 1),
('Gm', 15, 1, 1),
('Ab', 16, 1, 1),
('A', 17, 1, 1),
('Am', 18, 1, 1),
('Bb', 19, 1, 1),
('B', 20, 1, 1),
('Bm', 21, 1, 1);

-- --------------------------------------------------------
-- 7. Insertar Biblias disponibles (Globales - archivos JSON en storage/bibles/)
-- --------------------------------------------------------
INSERT INTO `biblia` (`uuid`, `codigo`, `nombre`, `id_idioma`, `archivo`, `activo`, `vigencia`) VALUES
(LOWER(UUID()), 'rv1960', 'Reina-Valera 1960', 1, 'rv1960.json', 1, 1);
