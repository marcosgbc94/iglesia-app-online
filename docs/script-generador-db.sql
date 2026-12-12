-- Configuración inicial
SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS `biblia_favorito`;
DROP TABLE IF EXISTS `cancion_favorito`;
DROP TABLE IF EXISTS `cancion_tag`;
DROP TABLE IF EXISTS `tag`;
DROP TABLE IF EXISTS `cancion_mix`;
DROP TABLE IF EXISTS `autor_cancion`;
DROP TABLE IF EXISTS `cancion`;
DROP TABLE IF EXISTS `tono`;
DROP TABLE IF EXISTS `autor`;
DROP TABLE IF EXISTS `tipo_cancion`;
DROP TABLE IF EXISTS `biblia`;
DROP TABLE IF EXISTS `idioma`;
DROP TABLE IF EXISTS `parametro`;
DROP TABLE IF EXISTS `usuario_perfil`;
DROP TABLE IF EXISTS `iglesia`;
DROP TABLE IF EXISTS `usuario`;
DROP TABLE IF EXISTS `rol`;
SET FOREIGN_KEY_CHECKS = 1;

-- --------------------------------------------------------
-- 1. Tabla: rol (Global)
-- --------------------------------------------------------
CREATE TABLE `rol` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `nombre` VARCHAR(32) NOT NULL,
  `ambito` VARCHAR(16) NOT NULL DEFAULT 'IGLESIA',
  `activo` BOOLEAN NOT NULL DEFAULT TRUE,
  `vigencia` BOOLEAN NOT NULL DEFAULT TRUE,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- 2. Tabla: usuario (Identidad Global)
-- --------------------------------------------------------
CREATE TABLE `usuario` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `uuid` CHAR(36) DEFAULT NULL,
  `id_rol` INT DEFAULT NULL,
  `usuario` VARCHAR(32) NOT NULL,
  `clave` TEXT NOT NULL,
  `nombres` VARCHAR(128) DEFAULT NULL,
  `paterno` VARCHAR(128) DEFAULT NULL,
  `materno` VARCHAR(128) DEFAULT NULL,
  `obs` VARCHAR(200) DEFAULT NULL,
  `ingresos` INT NOT NULL DEFAULT 0,
  `cambios` INT NOT NULL DEFAULT 0,
  `ultimo_ingreso` DATETIME DEFAULT NULL,
  `terminos_version` VARCHAR(20) DEFAULT NULL,
  `terminos_aceptados_en` DATETIME DEFAULT NULL,
  `terminos_ip` VARCHAR(45) DEFAULT NULL,
  `fecha_cre` DATETIME DEFAULT NULL,
  `usuario_cre` INT DEFAULT NULL,
  `fecha_mod` DATETIME DEFAULT NULL,
  `usuario_mod` INT DEFAULT NULL,
  `activo` BOOLEAN NOT NULL DEFAULT TRUE,
  `vigencia` BOOLEAN DEFAULT TRUE,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_usuario_uuid` (`uuid`),
  KEY `fk_usuario_rol` (`id_rol`),
  KEY `fk_usuario_cre` (`usuario_cre`),
  KEY `fk_usuario_mod` (`usuario_mod`),
  CONSTRAINT `fk_usuario_rol` FOREIGN KEY (`id_rol`) REFERENCES `rol` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_usuario_cre` FOREIGN KEY (`usuario_cre`) REFERENCES `usuario` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_usuario_mod` FOREIGN KEY (`usuario_mod`) REFERENCES `usuario` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- 3. Tabla: iglesia (Tenants)
-- --------------------------------------------------------
CREATE TABLE `iglesia` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `uuid` CHAR(36) DEFAULT NULL,
  `nombre` VARCHAR(160) NOT NULL,
  `direccion` VARCHAR(200) DEFAULT NULL,
  `pastor` VARCHAR(160) DEFAULT NULL,
  `obs` VARCHAR(200) DEFAULT NULL,
  `fecha_cre` DATETIME DEFAULT NULL,
  `usuario_cre` INT DEFAULT NULL,
  `fecha_mod` DATETIME DEFAULT NULL,
  `usuario_mod` INT DEFAULT NULL,
  `activo` BOOLEAN NOT NULL DEFAULT TRUE,
  `vigencia` BOOLEAN NOT NULL DEFAULT TRUE,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_iglesia_uuid` (`uuid`),
  KEY `fk_iglesia_usuario_cre` (`usuario_cre`),
  KEY `fk_iglesia_usuario_mod` (`usuario_mod`),
  CONSTRAINT `fk_iglesia_usuario_cre` FOREIGN KEY (`usuario_cre`) REFERENCES `usuario` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_iglesia_usuario_mod` FOREIGN KEY (`usuario_mod`) REFERENCES `usuario` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- 4. Tabla: usuario_perfil (Perfiles de acceso: Global o por Iglesia)
-- --------------------------------------------------------
CREATE TABLE `usuario_perfil` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `id_usuario` INT NOT NULL,
  `id_rol` INT NOT NULL,
  `id_iglesia` INT DEFAULT NULL,
  `fecha_cre` DATETIME DEFAULT NULL,
  `usuario_cre` INT DEFAULT NULL,
  `fecha_mod` DATETIME DEFAULT NULL,
  `usuario_mod` INT DEFAULT NULL,
  `activo` BOOLEAN NOT NULL DEFAULT TRUE,
  `vigencia` BOOLEAN NOT NULL DEFAULT TRUE,
  PRIMARY KEY (`id`),
  KEY `fk_up_usuario` (`id_usuario`),
  KEY `fk_up_rol` (`id_rol`),
  KEY `fk_up_iglesia` (`id_iglesia`),
  KEY `fk_up_u_cre` (`usuario_cre`),
  KEY `fk_up_u_mod` (`usuario_mod`),
  CONSTRAINT `fk_up_usuario` FOREIGN KEY (`id_usuario`) REFERENCES `usuario` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_up_rol` FOREIGN KEY (`id_rol`) REFERENCES `rol` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `fk_up_iglesia` FOREIGN KEY (`id_iglesia`) REFERENCES `iglesia` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_up_u_cre` FOREIGN KEY (`usuario_cre`) REFERENCES `usuario` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_up_u_mod` FOREIGN KEY (`usuario_mod`) REFERENCES `usuario` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- 5. Tabla: tipo_cancion (Global)
-- --------------------------------------------------------
CREATE TABLE `tipo_cancion` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `uuid` CHAR(36) DEFAULT NULL,
  `nombre` VARCHAR(64) NOT NULL,
  `fecha_cre` DATETIME DEFAULT NULL,
  `usuario_cre` INT DEFAULT NULL,
  `fecha_mod` DATETIME DEFAULT NULL,
  `usuario_mod` INT DEFAULT NULL,
  `activo` BOOLEAN NOT NULL DEFAULT TRUE,
  `vigencia` BOOLEAN NOT NULL DEFAULT TRUE,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_tipo_cancion_uuid` (`uuid`),
  KEY `fk_tipo_cancion_usuario_cre` (`usuario_cre`),
  KEY `fk_tipo_cancion_usuario_mod` (`usuario_mod`),
  CONSTRAINT `fk_tipo_cancion_usuario_cre` FOREIGN KEY (`usuario_cre`) REFERENCES `usuario` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_tipo_cancion_usuario_mod` FOREIGN KEY (`usuario_mod`) REFERENCES `usuario` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- 5b. Tabla: idioma (Global)
-- --------------------------------------------------------
CREATE TABLE `idioma` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `uuid` CHAR(36) DEFAULT NULL,
  `nombre` VARCHAR(64) NOT NULL,
  `fecha_cre` DATETIME DEFAULT NULL,
  `usuario_cre` INT DEFAULT NULL,
  `fecha_mod` DATETIME DEFAULT NULL,
  `usuario_mod` INT DEFAULT NULL,
  `activo` BOOLEAN NOT NULL DEFAULT TRUE,
  `vigencia` BOOLEAN NOT NULL DEFAULT TRUE,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_idioma_uuid` (`uuid`),
  KEY `idx_idioma_nombre` (`nombre`),
  KEY `fk_idioma_usuario_cre` (`usuario_cre`),
  KEY `fk_idioma_usuario_mod` (`usuario_mod`),
  CONSTRAINT `fk_idioma_usuario_cre` FOREIGN KEY (`usuario_cre`) REFERENCES `usuario` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_idioma_usuario_mod` FOREIGN KEY (`usuario_mod`) REFERENCES `usuario` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- 6. Tabla: autor (Por Iglesia o Espacio Personal cuando id_iglesia IS NULL)
-- --------------------------------------------------------
CREATE TABLE `autor` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `uuid` CHAR(36) DEFAULT NULL,
  `id_iglesia` INT DEFAULT NULL,
  `nombre` VARCHAR(200) NOT NULL,
  `obs` VARCHAR(200) DEFAULT NULL,
  `fecha_cre` DATETIME DEFAULT NULL,
  `usuario_cre` INT DEFAULT NULL,
  `fecha_mod` DATETIME DEFAULT NULL,
  `usuario_mod` INT DEFAULT NULL,
  `activo` BOOLEAN NOT NULL DEFAULT TRUE,
  `vigencia` BOOLEAN NOT NULL DEFAULT TRUE,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_autor_uuid` (`uuid`),
  KEY `fk_autor_iglesia` (`id_iglesia`),
  KEY `fk_autor_usuario_cre` (`usuario_cre`),
  KEY `fk_autor_usuario_mod` (`usuario_mod`),
  CONSTRAINT `fk_autor_iglesia` FOREIGN KEY (`id_iglesia`) REFERENCES `iglesia` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `fk_autor_usuario_cre` FOREIGN KEY (`usuario_cre`) REFERENCES `usuario` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_autor_usuario_mod` FOREIGN KEY (`usuario_mod`) REFERENCES `usuario` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- 7. Tabla: tono (Global)
-- --------------------------------------------------------
CREATE TABLE `tono` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `nombre` VARCHAR(16) NOT NULL UNIQUE,
  `orden` INT NOT NULL DEFAULT 0,
  `fecha_cre` DATETIME DEFAULT NULL,
  `usuario_cre` INT DEFAULT NULL,
  `fecha_mod` DATETIME DEFAULT NULL,
  `usuario_mod` INT DEFAULT NULL,
  `activo` BOOLEAN NOT NULL DEFAULT TRUE,
  `vigencia` BOOLEAN NOT NULL DEFAULT TRUE,
  PRIMARY KEY (`id`),
  KEY `fk_tono_usuario_cre` (`usuario_cre`),
  KEY `fk_tono_usuario_mod` (`usuario_mod`),
  CONSTRAINT `fk_tono_usuario_cre` FOREIGN KEY (`usuario_cre`) REFERENCES `usuario` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_tono_usuario_mod` FOREIGN KEY (`usuario_mod`) REFERENCES `usuario` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- 8. Tabla: cancion (Por Iglesia o Espacio Personal cuando id_iglesia IS NULL)
-- --------------------------------------------------------
CREATE TABLE `cancion` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `uuid` CHAR(36) DEFAULT NULL,
  `id_iglesia` INT DEFAULT NULL,
  `id_tipo_cancion` INT NOT NULL,
  `id_tono` INT DEFAULT NULL,
  `id_idioma` INT DEFAULT NULL,
  `codigo` VARCHAR(5) NOT NULL,
  `titulo` VARCHAR(200) NOT NULL,
  `pagina` INT DEFAULT NULL,
  `numero` INT DEFAULT NULL,
  `obs` VARCHAR(200) DEFAULT NULL,
  `video_url` VARCHAR(500) DEFAULT NULL,
  `audio_path` VARCHAR(255) DEFAULT NULL,
  `audio_size` INT UNSIGNED DEFAULT NULL,
  `audio_sha256` CHAR(64) DEFAULT NULL,
  `dominio_publico` BOOLEAN NOT NULL DEFAULT FALSE,
  `copyright` VARCHAR(255) DEFAULT NULL,
  `ccli_cancion` VARCHAR(32) DEFAULT NULL,
  `contenido` TEXT NOT NULL,
  `version` INT NOT NULL DEFAULT 1,
  `vistas` INT NOT NULL DEFAULT 0,
  `fecha_cre` DATETIME DEFAULT NULL,
  `usuario_cre` INT DEFAULT NULL,
  `fecha_mod` DATETIME DEFAULT NULL,
  `usuario_mod` INT DEFAULT NULL,
  `activo` BOOLEAN NOT NULL DEFAULT TRUE,
  `vigencia` BOOLEAN NOT NULL DEFAULT TRUE,
  `editable` BOOLEAN NOT NULL DEFAULT TRUE,
  `eliminable` BOOLEAN NOT NULL DEFAULT FALSE,
  `borrador` BOOLEAN NOT NULL DEFAULT FALSE,
  `visible` BOOLEAN NOT NULL DEFAULT TRUE,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_cancion_uuid` (`uuid`),
  UNIQUE KEY `uk_cancion_iglesia_codigo` (`id_iglesia`, `codigo`),
  KEY `fk_cancion_iglesia` (`id_iglesia`),
  KEY `fk_cancion_tipo` (`id_tipo_cancion`),
  KEY `fk_cancion_tono` (`id_tono`),
  KEY `idx_cancion_idioma` (`id_idioma`),
  KEY `fk_cancion_usuario_cre` (`usuario_cre`),
  KEY `fk_cancion_usuario_mod` (`usuario_mod`),
  CONSTRAINT `fk_cancion_iglesia` FOREIGN KEY (`id_iglesia`) REFERENCES `iglesia` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `fk_cancion_tipo` FOREIGN KEY (`id_tipo_cancion`) REFERENCES `tipo_cancion` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `fk_cancion_tono` FOREIGN KEY (`id_tono`) REFERENCES `tono` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_cancion_idioma` FOREIGN KEY (`id_idioma`) REFERENCES `idioma` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_cancion_usuario_cre` FOREIGN KEY (`usuario_cre`) REFERENCES `usuario` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_cancion_usuario_mod` FOREIGN KEY (`usuario_mod`) REFERENCES `usuario` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- 9. Tabla: autor_cancion
-- --------------------------------------------------------
CREATE TABLE `autor_cancion` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `id_cancion` INT NOT NULL,
  `id_autor` INT NOT NULL,
  `fecha_cre` DATETIME DEFAULT NULL,
  `usuario_cre` INT DEFAULT NULL,
  `fecha_mod` DATETIME DEFAULT NULL,
  `usuario_mod` INT DEFAULT NULL,
  `activo` BOOLEAN NOT NULL DEFAULT TRUE,
  `vigencia` BOOLEAN NOT NULL DEFAULT TRUE,
  PRIMARY KEY (`id`),
  KEY `fk_autor_cancion_cancion` (`id_cancion`),
  KEY `fk_autor_cancion_autor` (`id_autor`),
  KEY `fk_autor_cancion_u_cre` (`usuario_cre`),
  KEY `fk_autor_cancion_u_mod` (`usuario_mod`),
  CONSTRAINT `fk_autor_cancion_cancion` FOREIGN KEY (`id_cancion`) REFERENCES `cancion` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_autor_cancion_autor` FOREIGN KEY (`id_autor`) REFERENCES `autor` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_autor_cancion_u_cre` FOREIGN KEY (`usuario_cre`) REFERENCES `usuario` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_autor_cancion_u_mod` FOREIGN KEY (`usuario_mod`) REFERENCES `usuario` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- 10. Tabla: cancion_mix
-- --------------------------------------------------------
CREATE TABLE `cancion_mix` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `uuid` CHAR(36) DEFAULT NULL,
  `id_cancion_mix` INT NOT NULL,
  `id_cancion` INT DEFAULT NULL,
  `titulo_custom` VARCHAR(200) DEFAULT NULL,
  `contenido_custom` TEXT DEFAULT NULL,
  `orden` INT NOT NULL DEFAULT 0,
  `fecha_cre` DATETIME DEFAULT NULL,
  `usuario_cre` INT DEFAULT NULL,
  `fecha_mod` DATETIME DEFAULT NULL,
  `usuario_mod` INT DEFAULT NULL,
  `activo` TINYINT NOT NULL DEFAULT 1,
  `vigencia` TINYINT NOT NULL DEFAULT 1,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_cancion_mix_uuid` (`uuid`),
  KEY `fk_mix_cancion_mix` (`id_cancion_mix`),
  KEY `fk_mix_cancion` (`id_cancion`),
  KEY `fk_mix_u_cre` (`usuario_cre`),
  KEY `fk_mix_u_mod` (`usuario_mod`),
  CONSTRAINT `fk_mix_cancion_mix` FOREIGN KEY (`id_cancion_mix`) REFERENCES `cancion` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_mix_cancion` FOREIGN KEY (`id_cancion`) REFERENCES `cancion` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_mix_u_cre` FOREIGN KEY (`usuario_cre`) REFERENCES `usuario` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_mix_u_mod` FOREIGN KEY (`usuario_mod`) REFERENCES `usuario` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- 11. Tabla: parametro (Por Iglesia o Espacio Personal cuando id_iglesia IS NULL)
-- --------------------------------------------------------
CREATE TABLE `parametro` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `uuid` CHAR(36) DEFAULT NULL,
  `id_iglesia` INT DEFAULT NULL,
  `clave` VARCHAR(64) NOT NULL,
  `valor` VARCHAR(255) NOT NULL,
  `descripcion` VARCHAR(200) DEFAULT NULL,
  `fecha_cre` DATETIME DEFAULT NULL,
  `usuario_cre` INT DEFAULT NULL,
  `fecha_mod` DATETIME DEFAULT NULL,
  `usuario_mod` INT DEFAULT NULL,
  `activo` BOOLEAN NOT NULL DEFAULT TRUE,
  `vigencia` BOOLEAN NOT NULL DEFAULT TRUE,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_parametro_uuid` (`uuid`),
  UNIQUE KEY `uk_parametro_iglesia_clave` (`id_iglesia`, `clave`),
  KEY `fk_parametro_iglesia` (`id_iglesia`),
  KEY `fk_parametro_usuario_cre` (`usuario_cre`),
  KEY `fk_parametro_usuario_mod` (`usuario_mod`),
  CONSTRAINT `fk_parametro_iglesia` FOREIGN KEY (`id_iglesia`) REFERENCES `iglesia` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `fk_parametro_usuario_cre` FOREIGN KEY (`usuario_cre`) REFERENCES `usuario` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_parametro_usuario_mod` FOREIGN KEY (`usuario_mod`) REFERENCES `usuario` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- 12. Tabla: biblia (Global)
-- --------------------------------------------------------
CREATE TABLE `biblia` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `uuid` CHAR(36) DEFAULT NULL,
  `codigo` VARCHAR(32) NOT NULL UNIQUE,
  `nombre` VARCHAR(128) NOT NULL,
  `id_idioma` INT DEFAULT NULL,
  `archivo` VARCHAR(128) NOT NULL,
  `fecha_cre` DATETIME DEFAULT NULL,
  `usuario_cre` INT DEFAULT NULL,
  `fecha_mod` DATETIME DEFAULT NULL,
  `usuario_mod` INT DEFAULT NULL,
  `activo` BOOLEAN NOT NULL DEFAULT TRUE,
  `vigencia` BOOLEAN NOT NULL DEFAULT TRUE,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_biblia_uuid` (`uuid`),
  KEY `idx_biblia_idioma` (`id_idioma`),
  KEY `fk_biblia_usuario_cre` (`usuario_cre`),
  KEY `fk_biblia_usuario_mod` (`usuario_mod`),
  CONSTRAINT `fk_biblia_idioma` FOREIGN KEY (`id_idioma`) REFERENCES `idioma` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_biblia_usuario_cre` FOREIGN KEY (`usuario_cre`) REFERENCES `usuario` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_biblia_usuario_mod` FOREIGN KEY (`usuario_mod`) REFERENCES `usuario` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- 13. Tabla: cancion_favorito
-- --------------------------------------------------------
CREATE TABLE `cancion_favorito` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `id_usuario` INT NOT NULL,
  `id_cancion` INT NOT NULL,
  `fecha_cre` DATETIME DEFAULT NULL,
  `usuario_cre` INT DEFAULT NULL,
  `fecha_mod` DATETIME DEFAULT NULL,
  `usuario_mod` INT DEFAULT NULL,
  `activo` BOOLEAN NOT NULL DEFAULT TRUE,
  `vigencia` BOOLEAN NOT NULL DEFAULT TRUE,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_favorito_usuario_cancion` (`id_usuario`, `id_cancion`),
  KEY `fk_favorito_usuario` (`id_usuario`),
  KEY `fk_favorito_cancion` (`id_cancion`),
  KEY `fk_favorito_u_cre` (`usuario_cre`),
  KEY `fk_favorito_u_mod` (`usuario_mod`),
  CONSTRAINT `fk_favorito_usuario` FOREIGN KEY (`id_usuario`) REFERENCES `usuario` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_favorito_cancion` FOREIGN KEY (`id_cancion`) REFERENCES `cancion` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_favorito_u_cre` FOREIGN KEY (`usuario_cre`) REFERENCES `usuario` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_favorito_u_mod` FOREIGN KEY (`usuario_mod`) REFERENCES `usuario` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- 14. Tabla: tag (Tópicos / Etiquetas de canciones - Por Iglesia o Espacio Personal)
-- --------------------------------------------------------
CREATE TABLE `tag` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `uuid` CHAR(36) DEFAULT NULL,
  `id_iglesia` INT DEFAULT NULL,
  `nombre` VARCHAR(64) NOT NULL,
  `color` VARCHAR(20) NOT NULL DEFAULT 'primary',
  `fecha_cre` DATETIME DEFAULT NULL,
  `usuario_cre` INT DEFAULT NULL,
  `fecha_mod` DATETIME DEFAULT NULL,
  `usuario_mod` INT DEFAULT NULL,
  `activo` BOOLEAN NOT NULL DEFAULT TRUE,
  `vigencia` BOOLEAN NOT NULL DEFAULT TRUE,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_tag_uuid` (`uuid`),
  KEY `fk_tag_iglesia` (`id_iglesia`),
  KEY `fk_tag_usuario_cre` (`usuario_cre`),
  KEY `fk_tag_usuario_mod` (`usuario_mod`),
  CONSTRAINT `fk_tag_iglesia` FOREIGN KEY (`id_iglesia`) REFERENCES `iglesia` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `fk_tag_usuario_cre` FOREIGN KEY (`usuario_cre`) REFERENCES `usuario` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_tag_usuario_mod` FOREIGN KEY (`usuario_mod`) REFERENCES `usuario` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- 15. Tabla: cancion_tag
-- --------------------------------------------------------
CREATE TABLE `cancion_tag` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `id_cancion` INT NOT NULL,
  `id_tag` INT NOT NULL,
  `fecha_cre` DATETIME DEFAULT NULL,
  `usuario_cre` INT DEFAULT NULL,
  `fecha_mod` DATETIME DEFAULT NULL,
  `usuario_mod` INT DEFAULT NULL,
  `activo` BOOLEAN NOT NULL DEFAULT TRUE,
  `vigencia` BOOLEAN NOT NULL DEFAULT TRUE,
  PRIMARY KEY (`id`),
  KEY `fk_cancion_tag_cancion` (`id_cancion`),
  KEY `fk_cancion_tag_tag` (`id_tag`),
  KEY `fk_cancion_tag_u_cre` (`usuario_cre`),
  KEY `fk_cancion_tag_u_mod` (`usuario_mod`),
  CONSTRAINT `fk_cancion_tag_cancion` FOREIGN KEY (`id_cancion`) REFERENCES `cancion` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_cancion_tag_tag` FOREIGN KEY (`id_tag`) REFERENCES `tag` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_cancion_tag_u_cre` FOREIGN KEY (`usuario_cre`) REFERENCES `usuario` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_cancion_tag_u_mod` FOREIGN KEY (`usuario_mod`) REFERENCES `usuario` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- 16. Tabla: biblia_favorito
-- --------------------------------------------------------
CREATE TABLE `biblia_favorito` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `uuid` CHAR(36) DEFAULT NULL,
  `id_usuario` INT NOT NULL,
  `biblia_codigo` VARCHAR(32) NOT NULL,
  `libro_index` SMALLINT NOT NULL,
  `libro_nombre` VARCHAR(80) NOT NULL,
  `capitulo_index` SMALLINT NOT NULL,
  `capitulo` SMALLINT NOT NULL,
  `versiculo_index` SMALLINT NOT NULL,
  `versiculo` SMALLINT NOT NULL,
  `extracto` VARCHAR(255) DEFAULT NULL,
  `fecha_cre` DATETIME DEFAULT NULL,
  `usuario_cre` INT DEFAULT NULL,
  `fecha_mod` DATETIME DEFAULT NULL,
  `usuario_mod` INT DEFAULT NULL,
  `activo` BOOLEAN NOT NULL DEFAULT TRUE,
  `vigencia` BOOLEAN NOT NULL DEFAULT TRUE,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_biblia_favorito_uuid` (`uuid`),
  UNIQUE KEY `uk_biblia_fav_usuario_verso` (`id_usuario`, `biblia_codigo`, `libro_index`, `capitulo_index`, `versiculo_index`),
  KEY `fk_biblia_fav_usuario` (`id_usuario`),
  KEY `fk_biblia_fav_u_cre` (`usuario_cre`),
  KEY `fk_biblia_fav_u_mod` (`usuario_mod`),
  CONSTRAINT `fk_biblia_fav_usuario` FOREIGN KEY (`id_usuario`) REFERENCES `usuario` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_biblia_fav_u_cre` FOREIGN KEY (`usuario_cre`) REFERENCES `usuario` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_biblia_fav_u_mod` FOREIGN KEY (`usuario_mod`) REFERENCES `usuario` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
