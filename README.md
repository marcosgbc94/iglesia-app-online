# Iglesia App Online — Himnario y Biblia Proyector

Aplicación web en **PHP puro + MySQL** (arquitectura MVC por capas, cero dependencias externas de Composer o npm) para gestionar repertorios de alabanzas, proyectar letras y pasajes bíblicos en vivo, coordinar listas de culto y operar en múltiples iglesias o en Espacio Personal.

## Características principales

- **Multi-iglesia y Espacio Personal**: perfiles independientes por iglesia (Super Administrador, Administrador, Editor, Visualizador) más Espacio Personal aislado por usuario.
- **Himnario y Proyección en Vivo**:
  - Visor externo limpio (`/proyector`) y pantalla de retorno para músicos (`/retorno`) sincronizados en tiempo real.
  - Barra flotante de control en vivo (`#hmLiveDock`), autoplay con grabación de tiempos por diapositiva, fondos animados y salvapantallas (imagen o video).
  - Modo de desborde configurable (auto-paginar en sub-diapositivas `1/2`, `2/2`, scroll sincronizado o autoajuste) y ajuste de línea por palabra.
  - Soporte opcional de acordes **ChordPro** (`[G]`, `[Sol]`, `[Am7/G]`) con transposición por semitonos en Vista Simple, Retorno, Impresión y Listas públicas (limpiados automáticamente en el Proyector Externo).
  - Importador rápido de letras (`.txt` o texto pegado), Mix/Popurrís, Notas, favoritos, audios opcionales con cuotas y video externo sincronizado.
- **Módulo de Biblia con Adaptadores (`app/Services/Bible/`)**:
  - Arquitectura extensible por adaptadores (`LegacyBooksAdapter`, `OnlyBibleFlatAdapter` para formato plano `only.bible` como Reina-Valera 1909 sin títulos, y `BibleAdapterRegistry`).
  - Múltiples lecturas abiertas simultáneamente, búsqueda rápida, versículos favoritos y atribución de derechos por versión.
  - Protección multicapa de archivos JSON (`.htaccess`, `index.php` 403, cabeceras `no-store`/`noindex`, validación de origen, descarga masiva restringida a dominio público y ruta configurable `BIBLES_PATH` fuera de `public_html/`).
- **Listas de Culto, Exportación y Control Remoto**:
  - Planificador de listas de culto con enlace público de ensayo de solo lectura (`/lista/{token}`), resumen para WhatsApp, exportación PDF/impresión y respaldo JS.
  - Control remoto móvil liviano (`/control`) basado en archivos temporales en `storage/remote/` (opt-in, sin tablas extra).
- **100% Offline-Ready en Assets**:
  - Tipografías autohospedadas en `public/assets/fonts/` (`Montserrat`, `Plus Jakarta Sans`, `Lato`, `Lora`, `Outfit`, `Dancing Script`, `Changa One`) + Bootstrap local + Service Worker (`public/sw.js`).
- **Mini API REST (`/api/v1/*`)**:
  - Autenticación por token HMAC (`Bearer`), sincronización incremental `pull`/`push` por UUID y gestión de audios, preparada para el cliente de escritorio offline-first (Tauri v2).

## Requisitos

- **PHP 8.1+** con extensiones `pdo_mysql`, `mbstring`, `json`, `fileinfo`.
- **MySQL 8.0+** o **MariaDB 10.5+**.
- **Apache** con `mod_rewrite` (o **Laravel Herd** / Nginx en desarrollo local).

## Instalación local (Laravel Herd / Apache)

1. Clona el repositorio en tu carpeta local (por ejemplo `~/Herd/iglesia-app-online`).
2. Copia el archivo de configuración de ejemplo:
   ```bash
   cp config/database.example.php config/database.php
   ```
3. Edita `config/database.php` con tus credenciales locales y establece `'APP_ENV' => 'local'`.
4. Importa el esquema de base de datos en MySQL y accede desde tu navegador (por ejemplo `https://iglesia-app-online.test`).

## Despliegue en cPanel (SFTP)

1. Configura tu `config/database.php` directamente en el servidor con `'APP_ENV' => 'production'`.
2. **(Recomendado para Biblias)** Crea una carpeta física fuera de `public_html/`, por ejemplo `/home/tu_usuario/himnario_bibles`, y agrégala en `config/database.php`:
   ```php
   'BIBLES_PATH' => '/home/tu_usuario/himnario_bibles',
   ```
3. En **MultiPHP INI Editor** (cPanel), asegúrate de tener `upload_max_filesize` y `post_max_size` al menos en `32M` si vas a subir archivos JSON de Biblias (~6–7 MB) o audios/videos.
4. En tu extensión SFTP de VS Code, ignora archivos locales y de entorno:
   ```json
   "ignore": [
     ".vscode",
     ".git",
     ".gitignore",
     ".DS_Store",
     "docs",
     "tests",
     "storage/logs",
     "storage/remote",
     "storage/bibles/*.json",
     "public/assets/uploads",
     "config/database.php",
     "config/database.example.php"
   ]
   ```

## Pruebas automáticas

El proyecto incluye una suite de pruebas en **PHP puro** (cero dependencias externas) que valida utilidades de núcleo (`TextFormat`, `ChordPro`, `Uuid`, `Csrf`, `ApiToken`), adaptadores de Biblia, validaciones de seguridad y auditoría estática (rutas, PSR-4 para Linux, formularios CSRF y capas de protección de Biblias).

Ejecútala desde la raíz del proyecto:

```bash
php tests/run.php
```

## Estructura del proyecto

```text
├── app/
│   ├── Controllers/        # Controladores HTTP y API (/api/v1/*)
│   ├── Core/               # Auth, Csrf, Router, Database, ChordPro, TextFormat, ApiToken
│   ├── Repositories/       # Consultas PDO parametrizadas por entidad
│   ├── Services/           # Lógica de negocio y adaptadores de Biblia (Services/Bible/)
│   └── Views/              # Plantillas PHP (layouts, songs, bible, settings, errors)
├── config/                 # database.example.php (database.php ignorado en Git)
├── public/                 # DocumentRoot (index.php, sw.js, assets, fonts, uploads)
├── storage/                # logs, remote y bibles (protegidos con .htaccess + 403)
└── tests/                  # Suite de pruebas automáticas en PHP puro (php tests/run.php)
```
