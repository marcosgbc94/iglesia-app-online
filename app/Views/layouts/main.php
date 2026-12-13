<?php
$scriptDir  = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? ''));
$baseUrl    = ($scriptDir !== '/' && $scriptDir !== '.') ? rtrim($scriptDir, '/') : '';
$fullName   = trim(($user['nombres'] ?? '') . ' ' . ($user['paterno'] ?? '')) ?: ($user['usuario'] ?? 'Usuario');
$currentUri = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
if ($baseUrl !== '' && str_starts_with($currentUri, $baseUrl)) {
    $currentUri = substr($currentUri, strlen($baseUrl)) ?: '/';
}
$isNavActive = static fn(string $prefix): bool => $currentUri === $prefix || str_starts_with($currentUri, $prefix . '/');
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex, nofollow, noarchive">
    <title><?= htmlspecialchars($title ?? 'Himnario', ENT_QUOTES, 'UTF-8') ?></title>
    <?php $faviconFile = $isNavActive('/biblia') ? '/bible-icon.ico' : '/hymnal-icon.ico'; ?>
    <link rel="icon" type="image/x-icon" href="<?= htmlspecialchars($baseUrl . $faviconFile, ENT_QUOTES, 'UTF-8') ?>">
    <link rel="shortcut icon" type="image/x-icon" href="<?= htmlspecialchars($baseUrl . $faviconFile, ENT_QUOTES, 'UTF-8') ?>">
    <link rel="manifest" href="<?= htmlspecialchars($baseUrl . '/manifest.json', ENT_QUOTES, 'UTF-8') ?>">
    <link rel="apple-touch-icon" href="<?= htmlspecialchars($baseUrl . '/assets/img/icon-192.png', ENT_QUOTES, 'UTF-8') ?>">
    <meta name="theme-color" content="#4f46e5">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="default">
    <meta name="apple-mobile-web-app-title" content="Himnario">
    <script>
        (() => {
            const key = 'himnario_theme_u<?= (int) (\App\Core\Auth::id() ?? 0) ?>';
            let pref = 'system';
            try { pref = localStorage.getItem(key) || 'system'; } catch {}
            if (!['light', 'dark', 'system'].includes(pref)) pref = 'system';
            const resolved = pref === 'system'
                ? (window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light')
                : pref;
            document.documentElement.setAttribute('data-bs-theme', resolved);
            document.documentElement.dataset.themeMode = pref;
        })();
    </script>
    <link rel="stylesheet" href="<?= htmlspecialchars($baseUrl . '/assets/css/bootstrap.min.css', ENT_QUOTES, 'UTF-8') ?>">
    <link rel="stylesheet" href="<?= htmlspecialchars($baseUrl . '/assets/css/bootstrap-icons.min.css', ENT_QUOTES, 'UTF-8') ?>">
    <?php $cssVersion = @filemtime(dirname(__DIR__, 3) . '/public/assets/css/app.css') ?: '1'; ?>
    <link rel="stylesheet" href="<?= htmlspecialchars($baseUrl . '/assets/css/app.css?v=' . $cssVersion, ENT_QUOTES, 'UTF-8') ?>">
</head>
<body class="min-vh-100 d-flex flex-column">
<div id="hmTopProgressBar" class="hm-top-progress" aria-hidden="true"></div>

<nav class="navbar navbar-expand-xl hm-navbar sticky-top mb-4">
    <div class="container">
        <a class="navbar-brand flex-shrink-0" href="<?= htmlspecialchars($baseUrl . \App\Core\Auth::homePath(), ENT_QUOTES, 'UTF-8') ?>">
            <span class="hm-brand-icon">
                <img src="<?= htmlspecialchars($baseUrl . '/hymnal-32.png', ENT_QUOTES, 'UTF-8') ?>" alt="Himnario" width="22" height="22" style="object-fit: contain;">
            </span>
            <span>Himnario</span>
        </a>

        <button class="navbar-toggler border-0 shadow-none" type="button"
                data-bs-toggle="collapse"
                data-bs-target="#mainNavbar"
                aria-controls="mainNavbar"
                aria-expanded="false"
                aria-label="Abrir menú">
            <span class="navbar-toggler-icon"></span>
        </button>

        <div class="collapse navbar-collapse" id="mainNavbar">
            <ul class="navbar-nav me-auto gap-1 my-2 my-xl-0">
                <?php if (!\App\Core\Auth::isSuperAdmin()): ?>
                    <li class="nav-item">
                        <a class="nav-link <?= $isNavActive('/songs') ? 'active' : '' ?>"
                           href="<?= htmlspecialchars($baseUrl . '/songs', ENT_QUOTES, 'UTF-8') ?>"
                           <?= $isNavActive('/biblia') ? 'target="himnario_canciones_tab"' : '' ?>>
                            <i class="bi bi-music-note-list me-1"></i>Canciones
                        </a>
                    </li>

                    <?php if (\App\Core\Auth::hasRole(['Administrador', 'Editor'])): ?>
                        <li class="nav-item">
                            <a class="nav-link <?= $isNavActive('/authors') ? 'active' : '' ?>" href="<?= htmlspecialchars($baseUrl . '/authors', ENT_QUOTES, 'UTF-8') ?>">
                                <i class="bi bi-mic me-1"></i>Autores / Intérpretes
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link <?= $isNavActive('/tags') ? 'active' : '' ?>" href="<?= htmlspecialchars($baseUrl . '/tags', ENT_QUOTES, 'UTF-8') ?>">
                                <i class="bi bi-hash me-1"></i>Tags
                            </a>
                        </li>
                    <?php endif; ?>
                <?php endif; ?>

                <?php if (\App\Core\Auth::isSuperAdmin()): ?>
                    <li class="nav-item">
                        <a class="nav-link <?= $isNavActive('/song-types') ? 'active' : '' ?>" href="<?= htmlspecialchars($baseUrl . '/song-types', ENT_QUOTES, 'UTF-8') ?>">
                            <i class="bi bi-tags me-1"></i>Tipos
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link <?= $isNavActive('/languages') ? 'active' : '' ?>" href="<?= htmlspecialchars($baseUrl . '/languages', ENT_QUOTES, 'UTF-8') ?>">
                            <i class="bi bi-translate me-1"></i>Idiomas
                        </a>
                    </li>
                <?php endif; ?>

                <?php if (\App\Core\Auth::hasRole(['Administrador', 'Editor', 'Visualizador', 'Visitante'])): ?>
                    <li class="nav-item">
                        <a class="nav-link <?= ($isNavActive('/estadisticas') || $isNavActive('/backup')) ? 'active' : '' ?>" href="<?= htmlspecialchars($baseUrl . '/estadisticas', ENT_QUOTES, 'UTF-8') ?>">
                            <i class="bi bi-bar-chart-line me-1"></i>Estadísticas
                        </a>
                    </li>
                <?php endif; ?>
            </ul>

            <div class="d-flex flex-nowrap align-items-center justify-content-between justify-content-xl-end gap-2 pt-2 pt-xl-0 mt-2 mt-xl-0 flex-shrink-0">
                <div class="d-flex align-items-center gap-1 gap-sm-2 flex-shrink-0">
                    <button type="button" id="btnOpenShortcutsGuide"
                            class="hm-back-btn flex-shrink-0 d-none d-lg-inline-flex"
                            data-bs-toggle="modal"
                            data-bs-target="#hmShortcutsGuideModal"
                            title="Atajos de teclado (?)"
                            aria-label="Ver atajos de teclado">
                        <i class="bi bi-keyboard"></i>
                    </button>
                    <div class="dropdown flex-shrink-0">
                        <button type="button" id="hmThemeDropdownBtn"
                                class="hm-back-btn flex-shrink-0"
                                data-bs-toggle="dropdown" aria-expanded="false"
                                title="Cambiar tema (Claro / Oscuro / Sistema)" aria-label="Cambiar tema">
                            <i id="hmThemeIcon" class="bi bi-circle-half"></i>
                        </button>
                        <ul class="dropdown-menu dropdown-menu-start dropdown-menu-xl-end shadow-sm" aria-labelledby="hmThemeDropdownBtn">
                            <li>
                                <button type="button" class="dropdown-item d-flex align-items-center justify-content-between gap-3 hm-theme-option" data-theme-value="light">
                                    <span><i class="bi bi-sun-fill me-2 text-warning"></i>Claro</span>
                                    <i class="bi bi-check2 hm-theme-check d-none"></i>
                                </button>
                            </li>
                            <li>
                                <button type="button" class="dropdown-item d-flex align-items-center justify-content-between gap-3 hm-theme-option" data-theme-value="dark">
                                    <span><i class="bi bi-moon-stars-fill me-2 text-primary"></i>Oscuro</span>
                                    <i class="bi bi-check2 hm-theme-check d-none"></i>
                                </button>
                            </li>
                            <li>
                                <button type="button" class="dropdown-item d-flex align-items-center justify-content-between gap-3 hm-theme-option" data-theme-value="system">
                                    <span><i class="bi bi-circle-half me-2 text-secondary"></i>Sistema</span>
                                    <i class="bi bi-check2 hm-theme-check d-none"></i>
                                </button>
                            </li>
                        </ul>
                    </div>

                    <?php if (!\App\Core\Auth::isSuperAdmin()): ?>
                        <a href="<?= htmlspecialchars($baseUrl . '/biblia', ENT_QUOTES, 'UTF-8') ?>"
                           <?= !$isNavActive('/biblia') ? 'target="himnario_biblia_tab"' : '' ?>
                           class="hm-back-btn flex-shrink-0 <?= $isNavActive('/biblia') ? 'active' : '' ?>"
                           title="Biblia" aria-label="Biblia">
                            <img src="<?= htmlspecialchars($baseUrl . '/bible-32.png', ENT_QUOTES, 'UTF-8') ?>" alt="Biblia" width="18" height="18" style="object-fit: contain;">
                        </a>

                        <button type="button" id="hmNavOpenProjector"
                                class="hm-back-btn d-none d-md-inline-flex flex-shrink-0"
                                title="Abrir pantalla externa (Salvapantallas)" aria-label="Abrir pantalla externa">
                            <i class="bi bi-display"></i>
                        </button>

                        <button type="button" id="hmNavOpenStage"
                                class="hm-back-btn d-none d-lg-inline-flex flex-shrink-0"
                                title="Abrir pantalla de retorno (Escenario)" aria-label="Abrir pantalla de retorno">
                            <i class="bi bi-person-video3"></i>
                        </button>

                        <a href="<?= htmlspecialchars($baseUrl . '/control', ENT_QUOTES, 'UTF-8') ?>"
                           class="hm-back-btn d-inline-flex d-lg-none flex-shrink-0 <?= $isNavActive('/control') ? 'active' : '' ?>"
                           title="Control remoto móvil" aria-label="Control remoto móvil">
                            <i class="bi bi-phone"></i>
                        </a>
                    <?php endif; ?>

                    <?php if (\App\Core\Auth::hasRole(['Administrador'])): ?>
                        <a href="<?= htmlspecialchars($baseUrl . '/configuraciones', ENT_QUOTES, 'UTF-8') ?>"
                           class="hm-back-btn flex-shrink-0 <?= ($isNavActive('/configuraciones') || $isNavActive('/users')) ? 'active' : '' ?>"
                           title="Configuraciones" aria-label="Configuraciones">
                            <i class="bi bi-gear"></i>
                        </a>
                    <?php endif; ?>
                </div>

                <?php
                $isSuperAdmin     = \App\Core\Auth::isSuperAdmin();
                $isPersonal       = \App\Core\Auth::isPersonal();
                $activeChurchName = \App\Core\Auth::activeChurchName();
                $userProfilesList = (\App\Core\Auth::id() !== null)
                    ? (new \App\Repositories\UserProfileRepository())->findActiveByUser((int) \App\Core\Auth::id())
                    : [];
                if (isset($_SESSION['user']) && is_array($_SESSION['user'])) {
                    $_SESSION['user']['profiles_count'] = count($userProfilesList);
                }
                $roleShortLabel = $isSuperAdmin ? 'Super Admin' : ($isPersonal ? 'Personal' : ($user['rol_nombre'] ?? 'Usuario'));
                $pillIcon       = $isSuperAdmin ? 'bi-shield-lock-fill text-primary' : ($isPersonal ? 'bi-person-fill text-success' : 'bi-person-circle');
                $contextLabel   = $isSuperAdmin ? 'Sistema Global' : ($isPersonal ? 'Mi Espacio Personal' : ($activeChurchName ?? 'Iglesia'));
                ?>
                <div class="d-flex align-items-center gap-1 min-w-0">
                    <?php if (count($userProfilesList) > 1): ?>
                        <div class="dropdown min-w-0">
                            <button type="button"
                                    class="hm-user-pill border-0 min-w-0 dropdown-toggle <?= $isNavActive('/profile') ? 'active' : '' ?>"
                                    data-bs-toggle="dropdown" aria-expanded="false"
                                    title="<?= htmlspecialchars($fullName . ' · ' . $contextLabel, ENT_QUOTES, 'UTF-8') ?>">
                                <i class="bi <?= $pillIcon ?> flex-shrink-0"></i>
                                <span class="text-truncate"><?= htmlspecialchars($roleShortLabel, ENT_QUOTES, 'UTF-8') ?></span>
                            </button>
                            <?php
                            $nameParts = preg_split('/\s+/', trim($fullName)) ?: [];
                            $avatarInitials = '';
                            foreach (array_slice($nameParts, 0, 2) as $np) {
                                if ($np !== '') {
                                    $avatarInitials .= mb_strtoupper(mb_substr($np, 0, 1, 'UTF-8'), 'UTF-8');
                                }
                            }
                            if ($avatarInitials === '') {
                                $avatarInitials = 'U';
                            }
                            ?>
                            <ul class="dropdown-menu dropdown-menu-end hm-profile-dropdown">
                                <li>
                                    <a class="dropdown-item hm-profile-dd-head" href="<?= htmlspecialchars($baseUrl . '/profile', ENT_QUOTES, 'UTF-8') ?>" title="Ir a Mi Cuenta">
                                        <span class="hm-profile-avatar" aria-hidden="true"><?= htmlspecialchars($avatarInitials, ENT_QUOTES, 'UTF-8') ?></span>
                                        <div class="min-w-0 flex-grow-1">
                                            <div class="hm-profile-dd-name text-truncate"><?= htmlspecialchars($fullName, ENT_QUOTES, 'UTF-8') ?></div>
                                            <div class="hm-profile-dd-context text-truncate"><?= htmlspecialchars($contextLabel, ENT_QUOTES, 'UTF-8') ?></div>
                                        </div>
                                        <i class="bi bi-chevron-right hm-profile-account-chevron flex-shrink-0" aria-hidden="true"></i>
                                    </a>
                                </li>
                                <li><hr class="dropdown-divider my-2"></li>
                                <li class="hm-profile-dd-section">
                                    <span>Cambiar perfil</span>
                                    <span class="badge hm-badge-count"><?= count($userProfilesList) ?></span>
                                </li>
                                <li class="hm-profile-options-list">
                                    <?php $prevProfileGroup = null; ?>
                                    <?php foreach ($userProfilesList as $up): ?>
                                        <?php
                                        $upScope           = strtoupper((string) ($up['rol_ambito'] ?? 'IGLESIA'));
                                        $upGlobal          = $upScope === 'GLOBAL';
                                        $upPersonal        = $upScope === 'PERSONAL';
                                        $upCurrent         = (int) $up['id'] === (int) (\App\Core\Auth::activeProfileId() ?? 0);
                                        $upTitle           = $upGlobal ? 'Sistema Global' : ($upPersonal ? 'Mi Espacio Personal' : (string) ($up['iglesia_nombre'] ?? 'Iglesia'));
                                        $upIcon            = $upGlobal ? 'bi-shield-lock-fill' : ($upPersonal ? 'bi-person-fill' : 'bi-buildings');
                                        $upTone            = $upGlobal ? 'is-global' : ($upPersonal ? 'is-personal' : 'is-church');
                                        $upGroup           = $upGlobal ? 'GLOBAL' : ($upPersonal ? 'PERSONAL' : 'CHURCH:' . (int) ($up['id_iglesia'] ?? 0));
                                        $showChurchDivider = $prevProfileGroup !== null
                                            && $upGroup !== $prevProfileGroup
                                            && str_starts_with($upGroup, 'CHURCH:');
                                        $prevProfileGroup  = $upGroup;
                                        ?>
                                        <?php if ($showChurchDivider): ?>
                                            <hr class="dropdown-divider my-1">
                                        <?php endif; ?>
                                        <form action="<?= htmlspecialchars($baseUrl . '/switch-profile', ENT_QUOTES, 'UTF-8') ?>" method="POST" class="m-0">
                                            <?= \App\Core\Csrf::field() ?>
                                            <input type="hidden" name="profile_id" value="<?= (int) $up['id'] ?>">
                                            <input type="hidden" name="return_to" value="<?= htmlspecialchars($currentUri, ENT_QUOTES, 'UTF-8') ?>">
                                            <button type="submit" class="dropdown-item hm-profile-option <?= $upCurrent ? 'is-active' : '' ?>">
                                                <span class="hm-profile-option-icon <?= $upTone ?>" aria-hidden="true">
                                                    <i class="bi <?= $upIcon ?>"></i>
                                                </span>
                                                <span class="hm-profile-option-body min-w-0">
                                                    <span class="hm-profile-option-role text-truncate"><?= htmlspecialchars((string) $up['rol_nombre'], ENT_QUOTES, 'UTF-8') ?></span>
                                                    <span class="hm-profile-option-place text-truncate"><?= htmlspecialchars($upTitle, ENT_QUOTES, 'UTF-8') ?></span>
                                                </span>
                                                <?php if ($upCurrent): ?>
                                                    <i class="bi bi-check-circle-fill hm-profile-option-check flex-shrink-0" aria-label="Perfil activo"></i>
                                                <?php endif; ?>
                                            </button>
                                        </form>
                                    <?php endforeach; ?>
                                </li>
                            </ul>
                        </div>
                    <?php else: ?>
                        <a href="<?= htmlspecialchars($baseUrl . '/profile', ENT_QUOTES, 'UTF-8') ?>"
                           class="hm-user-pill text-decoration-none min-w-0 <?= $isNavActive('/profile') ? 'active' : '' ?>"
                           title="<?= htmlspecialchars($fullName . ' · ' . $contextLabel, ENT_QUOTES, 'UTF-8') ?>">
                            <i class="bi <?= $pillIcon ?> flex-shrink-0"></i>
                            <span class="text-truncate"><?= htmlspecialchars($roleShortLabel, ENT_QUOTES, 'UTF-8') ?></span>
                        </a>
                    <?php endif; ?>

                    <span class="hm-nav-divider" aria-hidden="true"></span>

                    <form action="<?= htmlspecialchars($baseUrl . '/logout', ENT_QUOTES, 'UTF-8') ?>" method="POST" class="m-0 flex-shrink-0">
                        <?= \App\Core\Csrf::field() ?>
                        <button type="submit" class="hm-back-btn" title="Cerrar sesión" aria-label="Cerrar sesión">
                            <i class="bi bi-box-arrow-right"></i>
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</nav>

<?php if (\App\Core\Auth::isSuperAdmin() && !$isNavActive('/profile')): ?>
    <?php
    $scopeChurches         = (new \App\Repositories\ChurchRepository())->findAllActive();
    $superScopeMode        = \App\Core\Auth::superScopeMode();
    $selectedScopeChurchId = \App\Core\Auth::activeChurchId();
    $scopeStatusLabel      = match ($superScopeMode) {
        'personal' => 'Filtrado a Espacios Personales',
        'church'   => 'Filtrado a una iglesia',
        default    => 'Viendo todos (iglesias y personales)',
    };
    ?>
    <div class="container mb-3">
        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 px-3 py-2 rounded-3 border bg-primary-subtle bg-opacity-50 small">
            <div class="d-flex align-items-center gap-2">
                <i class="bi bi-shield-lock-fill text-primary"></i>
                <span class="fw-semibold">Super Administrador</span>
                <span class="text-muted d-none d-sm-inline">&middot;</span>
                <span class="text-muted"><?= htmlspecialchars($scopeStatusLabel, ENT_QUOTES, 'UTF-8') ?></span>
            </div>
            <form action="<?= htmlspecialchars($baseUrl . '/switch-church-scope', ENT_QUOTES, 'UTF-8') ?>" method="POST" class="d-flex align-items-center gap-2 m-0">
                <?= \App\Core\Csrf::field() ?>
                <input type="hidden" name="return_to" value="<?= htmlspecialchars($currentUri, ENT_QUOTES, 'UTF-8') ?>">
                <label for="hmSuperChurchScope" class="visually-hidden">Filtrar ámbito</label>
                <div class="hm-church-select" style="min-width: 230px; width: auto;">
                    <i class="bi bi-buildings hm-church-select-icon" aria-hidden="true"></i>
                    <select id="hmSuperChurchScope" name="church_id" class="form-select form-select-sm" onchange="this.form.submit()">
                        <option value="0" <?= $superScopeMode === 'all' ? 'selected' : '' ?>>Todos (Global)</option>
                        <option value="personal" <?= $superScopeMode === 'personal' ? 'selected' : '' ?>>Espacios Personales</option>
                        <?php if (!empty($scopeChurches)): ?>
                            <optgroup label="Iglesias">
                                <?php foreach ($scopeChurches as $sc): ?>
                                    <option value="<?= (int) $sc['id'] ?>" <?= ($superScopeMode === 'church' && $selectedScopeChurchId === (int) $sc['id']) ? 'selected' : '' ?>>
                                        <?= htmlspecialchars((string) $sc['nombre'], ENT_QUOTES, 'UTF-8') ?>
                                    </option>
                                <?php endforeach; ?>
                            </optgroup>
                        <?php endif; ?>
                    </select>
                </div>
            </form>
        </div>
    </div>
<?php elseif (\App\Core\Auth::isPersonal()): ?>
    <div class="container mb-2">
        <div class="d-flex align-items-center gap-1 small text-muted">
            <i class="bi bi-person-fill text-success"></i>
            <span>Mi Espacio Personal</span>
        </div>
    </div>
<?php elseif (\App\Core\Auth::activeChurchName() !== null): ?>
    <div class="container mb-2">
        <div class="d-flex align-items-center gap-1 small text-muted">
            <i class="bi bi-buildings text-primary"></i>
            <span><?= htmlspecialchars((string) \App\Core\Auth::activeChurchName(), ENT_QUOTES, 'UTF-8') ?></span>
        </div>
    </div>
<?php endif; ?>

<?php
if (!isset($breadcrumbs) || !is_array($breadcrumbs)) {
    $breadcrumbs = [];
    if ($currentUri === '/songs' && !empty($_GET['eliminadas'])) {
        $breadcrumbs = [
            ['label' => 'Canciones', 'url' => $baseUrl . '/songs'],
            ['label' => 'Eliminadas', 'url' => null],
        ];
    } elseif ($currentUri === '/songs' && !empty($_GET['borradores'])) {
        $breadcrumbs = [
            ['label' => 'Canciones', 'url' => $baseUrl . '/songs'],
            ['label' => 'Borradores', 'url' => null],
        ];
    }
}
if (!isset($backUrl) && count($breadcrumbs) >= 2) {
    for ($bIdx = count($breadcrumbs) - 2; $bIdx >= 0; $bIdx--) {
        if (!empty($breadcrumbs[$bIdx]['url'])) {
            $backUrl = (string) $breadcrumbs[$bIdx]['url'];
            if (!isset($backTitle)) {
                $backTitle = 'Volver a ' . (string) ($breadcrumbs[$bIdx]['label'] ?? '');
            }
            break;
        }
    }
}
?>
<main class="container pb-5 flex-grow-1 position-relative">
    <div id="hmPageSkeleton" class="hm-page-skeleton d-none" aria-hidden="true">
        <div class="placeholder-glow mb-4">
            <span class="placeholder col-4 rounded-2" style="height: 1.75rem;"></span>
            <span class="placeholder col-2 rounded-2 float-end" style="height: 1.75rem;"></span>
        </div>
        <div class="row g-3 mb-4 placeholder-glow">
            <div class="col-6 col-md-3"><div class="hm-skeleton-card"><span class="placeholder col-6 mb-2 rounded-1"></span><span class="placeholder col-9 rounded-1" style="height: 1.4rem;"></span></div></div>
            <div class="col-6 col-md-3"><div class="hm-skeleton-card"><span class="placeholder col-5 mb-2 rounded-1"></span><span class="placeholder col-8 rounded-1" style="height: 1.4rem;"></span></div></div>
            <div class="col-6 col-md-3"><div class="hm-skeleton-card"><span class="placeholder col-7 mb-2 rounded-1"></span><span class="placeholder col-8 rounded-1" style="height: 1.4rem;"></span></div></div>
            <div class="col-6 col-md-3"><div class="hm-skeleton-card"><span class="placeholder col-5 mb-2 rounded-1"></span><span class="placeholder col-7 rounded-1" style="height: 1.4rem;"></span></div></div>
        </div>
        <div class="hm-skeleton-card placeholder-glow">
            <span class="placeholder col-12 mb-3 rounded-1" style="height: 2rem;"></span>
            <span class="placeholder col-11 mb-2 rounded-1"></span>
            <span class="placeholder col-10 mb-2 rounded-1"></span>
            <span class="placeholder col-12 mb-2 rounded-1"></span>
            <span class="placeholder col-9 mb-2 rounded-1"></span>
            <span class="placeholder col-8 rounded-1"></span>
        </div>
    </div>
    <?php if (!empty($breadcrumbs) || !empty($backUrl)): ?>
        <div class="d-flex align-items-center gap-2 mb-3">
            <?php if (!empty($backUrl)): ?>
                <a href="<?= htmlspecialchars((string) $backUrl, ENT_QUOTES, 'UTF-8') ?>"
                   class="hm-back-btn flex-shrink-0"
                   title="<?= htmlspecialchars((string) ($backTitle ?? 'Volver'), ENT_QUOTES, 'UTF-8') ?>"
                   aria-label="<?= htmlspecialchars((string) ($backTitle ?? 'Volver'), ENT_QUOTES, 'UTF-8') ?>">
                    <i class="bi bi-arrow-left"></i>
                </a>
            <?php endif; ?>
            <?php if (!empty($breadcrumbs)): ?>
                <nav aria-label="breadcrumb" class="min-w-0">
                    <ol class="breadcrumb small mb-0">
                        <?php $lastCrumbIdx = count($breadcrumbs) - 1; ?>
                        <?php foreach ($breadcrumbs as $cIdx => $crumb): ?>
                            <?php $isLastCrumb = $cIdx === $lastCrumbIdx || empty($crumb['url']); ?>
                            <?php if ($isLastCrumb): ?>
                                <li class="breadcrumb-item active text-truncate" style="max-width: 320px;" aria-current="page">
                                    <?= htmlspecialchars((string) ($crumb['label'] ?? ''), ENT_QUOTES, 'UTF-8') ?>
                                </li>
                            <?php else: ?>
                                <li class="breadcrumb-item">
                                    <a href="<?= htmlspecialchars((string) $crumb['url'], ENT_QUOTES, 'UTF-8') ?>"
                                       <?= !empty($crumb['target']) ? 'target="' . htmlspecialchars((string) $crumb['target'], ENT_QUOTES, 'UTF-8') . '"' : '' ?>
                                       class="text-decoration-none">
                                        <?= htmlspecialchars((string) ($crumb['label'] ?? ''), ENT_QUOTES, 'UTF-8') ?>
                                    </a>
                                </li>
                            <?php endif; ?>
                        <?php endforeach; ?>
                    </ol>
                </nav>
            <?php endif; ?>
        </div>
    <?php endif; ?>
    <?= $content ?? '' ?>
</main>

<footer class="hm-footer mt-auto">
    <div class="container py-4">
        <div class="d-flex justify-content-between align-items-center gap-3">
            <div class="min-w-0">
                <div class="small fw-semibold d-flex align-items-center flex-wrap gap-1">
                    <img src="<?= htmlspecialchars($baseUrl . '/hymnal-32.png', ENT_QUOTES, 'UTF-8') ?>" alt="Himnario" width="18" height="18" class="flex-shrink-0" style="object-fit: contain;">
                    <span>Himnario &middot; Desarrollado por <strong>Marcos Bustos Castillo</strong></span>
                </div>
                <div class="small text-muted mt-1 d-flex flex-wrap align-items-center gap-2">
                    <span>&copy; <?= date('Y') ?> Todos los derechos reservados.</span>
                    <span aria-hidden="true">&middot;</span>
                    <button type="button" class="btn btn-link btn-sm p-0 align-baseline text-decoration-none" data-bs-toggle="modal" data-bs-target="#hmAboutSystemModal">
                        <i class="bi bi-info-circle me-1"></i>Acerca del sistema
                    </button>
                </div>
            </div>
            <button type="button" id="hmFooterScrollTop" class="hm-footer-top-btn flex-shrink-0" title="Subir al inicio" aria-label="Subir al inicio">
                <i class="bi bi-arrow-up"></i>
            </button>
        </div>
        <p class="hm-footer-disclaimer small text-muted mb-0 mt-3 pt-3">
            <i class="bi bi-info-circle me-1"></i>Herramienta técnica de apoyo ministerial entregada <strong>sin repertorio precargado</strong> y sin fines de lucro. Cada iglesia o usuario es exclusivamente responsable de las letras y materiales que sube o proyecta, así como de contar con sus propias licencias (ej. CCLI).
            <button type="button" class="btn btn-link btn-sm p-0 ms-1 align-baseline text-decoration-none" data-bs-toggle="modal" data-bs-target="#hmUsagePolicyModal">Términos de uso y derechos de autor</button>
        </p>
    </div>
</footer>

<!-- Modal: Acerca del sistema -->
<div class="modal fade" id="hmAboutSystemModal" tabindex="-1" aria-labelledby="hmAboutSystemModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable" style="max-width: 580px;">
        <div class="modal-content border-0 shadow-lg rounded-4">
            <div class="modal-header border-bottom pb-2 pt-3 px-4">
                <div class="d-flex align-items-center gap-2">
                    <span class="d-inline-flex align-items-center justify-content-center rounded-3 bg-primary-subtle" style="width: 36px; height: 36px;">
                        <img src="<?= htmlspecialchars($baseUrl . '/hymnal-32.png', ENT_QUOTES, 'UTF-8') ?>" alt="Himnario" width="22" height="22" style="object-fit: contain;">
                    </span>
                    <div>
                        <h5 class="modal-title h6 fw-bold mb-0" id="hmAboutSystemModalLabel">Acerca de Himnario</h5>
                        <div class="text-muted" style="font-size: 0.74rem;">Gestión y proyección ministerial de canciones y Biblia</div>
                    </div>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>
            <div class="modal-body py-3 px-4 small">
                <p class="text-muted mb-3">
                    <strong>Himnario</strong> es una plataforma web gratuita y sin fines de lucro pensada para apoyar a iglesias, ministerios de alabanza y usuarios individuales en la organización de su repertorio y la proyección en vivo durante cultos y ensayos.
                </p>

                <div class="row g-2 mb-3">
                    <div class="col-12 col-sm-6">
                        <div class="px-3 py-2 rounded-3 border bg-body-tertiary h-100">
                            <div class="fw-semibold mb-1 d-flex align-items-center gap-1">
                                <i class="bi bi-music-note-list text-primary"></i>
                                <span>Repertorio y Mixes</span>
                            </div>
                            <div class="text-muted" style="font-size: 0.78rem;">
                                Canciones por iglesia o espacio personal, autores, tags, favoritos, notas y búsqueda por título, código o letra.
                            </div>
                        </div>
                    </div>
                    <div class="col-12 col-sm-6">
                        <div class="px-3 py-2 rounded-3 border bg-body-tertiary h-100">
                            <div class="fw-semibold mb-1 d-flex align-items-center gap-1">
                                <i class="bi bi-display text-primary"></i>
                                <span>Proyección y Retorno</span>
                            </div>
                            <div class="text-muted" style="font-size: 0.78rem;">
                                Pantalla externa personalizable con fondos y salvapantallas, más Pantalla de Retorno con avisos privados al escenario.
                            </div>
                        </div>
                    </div>
                    <div class="col-12 col-sm-6">
                        <div class="px-3 py-2 rounded-3 border bg-body-tertiary h-100">
                            <div class="fw-semibold mb-1 d-flex align-items-center gap-1">
                                <i class="bi bi-book text-primary"></i>
                                <span>Biblia Integrada</span>
                            </div>
                            <div class="text-muted" style="font-size: 0.78rem;">
                                Consulta y proyección de versículos en paralelo con el himnario, con soporte para múltiples pestañas y lectura continua.
                            </div>
                        </div>
                    </div>
                    <div class="col-12 col-sm-6">
                        <div class="px-3 py-2 rounded-3 border bg-body-tertiary h-100">
                            <div class="fw-semibold mb-1 d-flex align-items-center gap-1">
                                <i class="bi bi-phone text-primary"></i>
                                <span>Control Remoto y Listas</span>
                            </div>
                            <div class="text-muted" style="font-size: 0.78rem;">
                                Control desde el teléfono, planificador de listas de culto/ensayo, atajos de teclado, estadísticas y respaldos.
                            </div>
                        </div>
                    </div>
                </div>

                <div class="p-3 rounded-3 border bg-body-tertiary">
                    <div class="d-flex flex-column gap-1">
                        <div>
                            <i class="bi bi-code-slash text-primary me-1"></i>
                            <strong>Desarrollado por:</strong> Marcos Bustos Castillo
                        </div>
                        <div>
                            <i class="bi bi-envelope text-primary me-1"></i>
                            <strong>Contacto:</strong>
                            <a href="mailto:marcos.bustos.castillo@gmail.com" class="text-decoration-none">marcos.bustos.castillo@gmail.com</a>
                        </div>
                        <div class="text-muted mt-1" style="font-size: 0.76rem;">
                            <i class="bi bi-heart text-danger me-1"></i>Proyecto independiente de uso ministerial, entregado sin repertorio precargado.
                        </div>
                    </div>
                </div>
            </div>
            <div class="modal-footer border-top py-2 px-4 d-flex justify-content-between align-items-center">
                <button type="button" class="btn btn-link btn-sm p-0 text-decoration-none" data-bs-toggle="modal" data-bs-target="#hmUsagePolicyModal">
                    <i class="bi bi-shield-check me-1"></i>Términos de uso
                </button>
                <button type="button" class="btn btn-primary btn-sm px-3" data-bs-dismiss="modal">Cerrar</button>
            </div>
        </div>
    </div>
</div>

<!-- Modal: Términos de Uso y Política de Derechos de Autor -->
<div class="modal fade" id="hmUsagePolicyModal" tabindex="-1" aria-labelledby="hmUsagePolicyModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content border-0 shadow-lg rounded-4">
            <div class="modal-header border-bottom pb-2 pt-3 px-4">
                <div class="d-flex align-items-center gap-2">
                    <span class="d-inline-flex align-items-center justify-content-center rounded-3 bg-primary-subtle text-primary" style="width: 34px; height: 34px;">
                        <i class="bi bi-shield-check"></i>
                    </span>
                    <div>
                        <h5 class="modal-title h6 fw-bold mb-0" id="hmUsagePolicyModalLabel">Términos de Uso y Política de Derechos de Autor</h5>
                        <div class="text-muted" style="font-size: 0.74rem;">Versión <?= htmlspecialchars(\App\Controllers\AuthController::TERMS_VERSION, ENT_QUOTES, 'UTF-8') ?> · Condiciones generales de uso</div>
                    </div>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>
            <div class="modal-body py-3 px-4 small">
                <?php require dirname(__DIR__) . '/legal/terms_content.php'; ?>
            </div>
            <div class="modal-footer border-top py-2 px-4 d-flex justify-content-between align-items-center">
                <a href="<?= htmlspecialchars($baseUrl . '/terminos', ENT_QUOTES, 'UTF-8') ?>" target="_blank" rel="noopener" class="btn btn-link btn-sm p-0 text-decoration-none">
                    <i class="bi bi-box-arrow-up-right me-1"></i>Abrir en página completa
                </a>
                <button type="button" class="btn btn-primary btn-sm px-3" data-bs-dismiss="modal">Entendido</button>
            </div>
        </div>
    </div>
</div>

<?php if (!\App\Core\Auth::isSuperAdmin()): ?>
<!-- Reproductor inferior Dark (estilo Tidal): estado en vivo de la Pantalla Externa -->
<div id="hmLiveDock" class="hm-live-dock d-none" role="region" aria-label="Control de pantalla externa en vivo">
    <div class="container py-2">
        <div class="hm-live-dock-inner">
            <!-- Info de lo que se está proyectando -->
            <div class="hm-dock-info d-flex align-items-center gap-2 min-w-0">
                <span class="hm-live-dot" title="En pantalla externa"></span>
                <div class="min-w-0 flex-grow-1">
                    <div class="d-flex align-items-center gap-2 min-w-0">
                        <span id="hmDockSourceBadge" class="badge rounded-pill text-bg-success flex-shrink-0" style="font-size: 0.65rem;">EN VIVO</span>
                        <span id="hmDockTitle" class="fw-semibold small text-truncate"></span>
                    </div>
                    <div id="hmDockSubtitle" class="text-secondary text-truncate" style="font-size: 0.74rem;"></div>
                </div>
            </div>

            <!-- Controles centrales y acciones agrupados por temática -->
            <div class="hm-dock-controls">
                <!-- Navegación de diapositivas -->
                <div class="d-flex align-items-center gap-1 gap-sm-2 flex-shrink-0">
                    <button type="button" id="hmDockPrev" class="hm-dock-btn" title="Diapositiva anterior en pantalla externa" aria-label="Anterior">
                        <i class="bi bi-chevron-left"></i>
                    </button>
                    <span id="hmDockCounter" class="small font-monospace text-light opacity-75 d-none d-sm-inline" style="min-width: 46px; text-align: center;"></span>
                    <button type="button" id="hmDockNext" class="hm-dock-btn" title="Siguiente diapositiva en pantalla externa" aria-label="Siguiente">
                        <i class="bi bi-chevron-right"></i>
                    </button>
                </div>

                <span class="hm-dock-divider" aria-hidden="true"></span>

                <div class="d-flex align-items-center gap-1 gap-sm-2 flex-shrink-0">
                    <!-- Desplazamiento vertical (Biblia) -->
                    <div id="hmDockScrollGroup" class="d-none align-items-center gap-1">
                        <button type="button" id="hmDockScrollUp" class="hm-dock-btn" title="Subir texto en pantalla externa" aria-label="Subir texto en pantalla externa">
                            <i class="bi bi-chevron-up"></i>
                        </button>
                        <button type="button" id="hmDockScrollDown" class="hm-dock-btn" title="Bajar texto en pantalla externa" aria-label="Bajar texto en pantalla externa">
                            <i class="bi bi-chevron-down"></i>
                        </button>
                    </div>
                    <span id="hmDockDivScroll" class="hm-dock-divider d-none" aria-hidden="true"></span>

                    <!-- Tamaño de fuente -->
                    <div id="hmDockFontGroup" class="d-flex align-items-center gap-1">
                        <button type="button" id="hmDockFontDown" class="hm-dock-btn" title="Reducir tamaño de letra en pantalla externa" aria-label="Reducir tamaño de letra en pantalla externa">
                            <i class="bi bi-dash-lg"></i>
                        </button>
                        <span id="hmDockFontLabel" class="small font-monospace text-light opacity-75 d-none d-xl-inline" style="min-width: 40px; text-align: center;"></span>
                        <button type="button" id="hmDockFontUp" class="hm-dock-btn" title="Aumentar tamaño de letra en pantalla externa" aria-label="Aumentar tamaño de letra en pantalla externa">
                            <i class="bi bi-plus-lg"></i>
                        </button>
                    </div>
                    <span id="hmDockDivFont" class="hm-dock-divider" aria-hidden="true"></span>

                    <!-- Escena: fondo, texto suelto, aviso escenario y salvapantallas -->
                    <div class="d-flex align-items-center gap-1">
                        <button type="button" id="hmDockBgMedia" class="hm-dock-btn" data-bs-toggle="modal" data-bs-target="#hmBgMediaModal" title="Fondo animado o imagen en pantalla externa" aria-label="Fondo animado">
                            <i class="bi bi-film"></i>
                        </button>
                        <button type="button" id="hmDockCustomText" class="hm-dock-btn" data-bs-toggle="modal" data-bs-target="#hmCustomSlideModal" title="Publicar texto personalizado en pantalla externa" aria-label="Texto personalizado">
                            <i class="bi bi-chat-square-text"></i>
                        </button>
                        <button type="button" id="hmDockStageAlert" class="hm-dock-btn" data-bs-toggle="modal" data-bs-target="#hmStageAlertModal" title="Enviar aviso privado al escenario (solo Pantalla de Retorno)" aria-label="Aviso al escenario">
                            <i class="bi bi-megaphone"></i>
                        </button>
                        <button type="button" id="hmDockClear" class="hm-dock-btn" title="Mostrar salvapantallas en pantalla externa" aria-label="Salvapantallas">
                            <i class="bi bi-image"></i>
                        </button>
                    </div>
                    <span class="hm-dock-divider" aria-hidden="true"></span>

                    <!-- Ventanas -->
                    <div class="d-flex align-items-center gap-1">
                        <a id="hmDockGoSource" href="#" class="hm-dock-btn text-decoration-none d-none d-md-inline-flex" title="Ir al visor origen">
                            <i class="bi bi-box-arrow-up-right"></i>
                        </a>
                        <button type="button" id="hmDockRemoteBtn" class="hm-dock-btn d-none d-sm-inline-flex" data-bs-toggle="modal" data-bs-target="#hmRemoteControlModal" title="Control remoto móvil (/control)" aria-label="Control remoto móvil">
                            <i class="bi bi-phone"></i>
                        </button>
                        <button type="button" id="hmDockOpenStage" class="hm-dock-btn d-none d-lg-inline-flex" title="Abrir o enfocar Pantalla de Retorno (Escenario)" aria-label="Pantalla de Retorno">
                            <i class="bi bi-person-video3"></i>
                        </button>
                        <button type="button" id="hmDockOpenExternal" class="hm-dock-btn hm-dock-btn-live" title="Abrir o enfocar Pantalla Externa" aria-label="Pantalla Externa">
                            <i class="bi bi-display"></i>
                        </button>
                        <button type="button" id="hmDockCloseExternal" class="hm-dock-btn hm-dock-btn-danger" title="Cerrar Pantalla Externa" aria-label="Cerrar Pantalla Externa">
                            <i class="bi bi-x-lg"></i>
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php
$canManageMedia      = !\App\Core\Auth::isSuperAdmin() && (\App\Core\Auth::isPersonal() || \App\Core\Auth::hasRole(['Administrador']));
$mediaChurchId       = \App\Core\Auth::activeChurchId();
$mediaPersonalUserId = $mediaChurchId === null ? \App\Core\Auth::personalOwnerId() : null;
$mediaIsPersonal     = $mediaChurchId === null && $mediaPersonalUserId !== null;
$mediaMaxImgMb       = (int) round(\App\Services\ProjectorMediaService::getMaxImageBytes($mediaChurchId, $mediaIsPersonal) / (1024 * 1024));
$mediaMaxVidMb       = (int) round(\App\Services\ProjectorMediaService::getMaxVideoBytes($mediaChurchId, $mediaIsPersonal) / (1024 * 1024));
$bgMediaItems        = \App\Services\ProjectorMediaService::listBackgrounds($baseUrl, $mediaChurchId, $mediaPersonalUserId);
$screensaverItems    = \App\Services\ProjectorMediaService::listScreensavers($baseUrl, $mediaChurchId, $mediaPersonalUserId);
$configuredSsVal     = trim((string) (new \App\Repositories\ParameterRepository())->getValue('PROYECTOR_SALVAPANTALLAS', 'salvapantallas.svg'));
$activeScreensaver   = \App\Services\ProjectorMediaService::resolveScreensaverAsset($configuredSsVal, $baseUrl);
?>
<!-- Modal para elegir o subir fondo y salvapantallas del visor externo -->
<div class="modal fade" id="hmBgMediaModal" tabindex="-1" aria-labelledby="hmBgMediaModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered hm-media-modal-dialog">
        <div class="modal-content border-0 shadow-lg rounded-4 overflow-hidden">
            <div class="modal-header border-bottom-0 pb-2 pt-3 px-4">
                <div class="d-flex align-items-center gap-2">
                    <span class="d-inline-flex align-items-center justify-content-center rounded-3 bg-primary-subtle text-primary" style="width: 34px; height: 34px;">
                        <i class="bi bi-film"></i>
                    </span>
                    <div>
                        <h5 class="modal-title h6 fw-bold mb-0" id="hmBgMediaModalLabel">Fondo y salvapantallas</h5>
                        <div class="text-muted" style="font-size: 0.74rem;">Personaliza el aspecto del visor externo</div>
                    </div>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>
            <div class="modal-body pt-2 pb-3 px-4">
                <ul class="nav nav-pills nav-fill small mb-3 hm-media-tabs" id="hmMediaTabs" role="tablist">
                    <li class="nav-item" role="presentation">
                        <button class="nav-link active fw-semibold" id="hmTabBgBtn" data-bs-toggle="tab" data-bs-target="#hmTabBgPane" type="button" role="tab">
                            <i class="bi bi-image me-1"></i>Fondo de diapositivas
                        </button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link fw-semibold" id="hmTabSsBtn" data-bs-toggle="tab" data-bs-target="#hmTabSsPane" type="button" role="tab">
                            <i class="bi bi-tv me-1"></i>Salvapantallas
                        </button>
                    </li>
                </ul>

                <div class="tab-content">
                    <!-- Pestaña 1: Fondo detrás de las letras -->
                    <div class="tab-pane fade show active" id="hmTabBgPane" role="tabpanel">
                        <div class="hm-media-controls-box mb-3">
                            <div class="row g-3 align-items-stretch">
                                <div class="col-12 col-sm-6 d-flex flex-column justify-content-between">
                                    <div class="d-flex justify-content-between align-items-center gap-2 mb-2" style="min-height: 1.75rem;">
                                        <label for="hmBgOverlayRange" class="form-label small fw-semibold mb-0">Opacidad (legibilidad)</label>
                                        <div class="d-flex align-items-center gap-2">
                                            <input type="color" id="hmBgOverlayColor" class="form-control form-control-color form-control-sm"
                                                   style="width: 2.1rem; height: 1.65rem; padding: 0.15rem;"
                                                   value="#020617" title="Elegir color de la opacidad sobre el fondo" aria-label="Color de opacidad sobre el fondo">
                                            <span id="hmBgOverlayLabel" class="small font-monospace text-muted" style="min-width: 2.3rem; text-align: right;">35%</span>
                                        </div>
                                    </div>
                                    <input type="range" id="hmBgOverlayRange" class="form-range mb-0" min="0" max="80" step="5" value="35">
                                </div>
                                <div class="col-12 col-sm-6 d-flex flex-column justify-content-between">
                                    <div class="d-flex justify-content-between align-items-center gap-2 mb-2" style="min-height: 1.75rem;">
                                        <label for="hmBgBlurRange" class="form-label small fw-semibold mb-0">Difuminado (blur)</label>
                                        <span id="hmBgBlurLabel" class="small font-monospace text-muted">0px</span>
                                    </div>
                                    <input type="range" id="hmBgBlurRange" class="form-range mb-0" min="0" max="20" step="1" value="0">
                                </div>
                            </div>
                        </div>

                        <?php if ($canManageMedia): ?>
                            <form id="hmBgUploadForm" class="hm-media-upload-box mb-3">
                                <div class="d-flex align-items-center gap-2">
                                    <input type="file" id="hmBgUploadInput" name="media_file" class="form-control form-control-sm"
                                           accept="image/jpeg,image/png,image/webp,image/gif,video/mp4,video/webm" required>
                                    <button type="submit" id="hmBgUploadBtn" class="btn btn-primary btn-sm text-nowrap px-3">
                                        <i class="bi bi-upload me-1"></i>Subir
                                    </button>
                                </div>
                                <div class="form-text mt-1 mb-0" style="font-size: 0.74rem;">Máx. 1 archivo propio a la vez · Foto (máx. <?= $mediaMaxImgMb ?> MB) o video corto MP4/WEBM (máx. <?= $mediaMaxVidMb ?> MB).</div>
                                <div id="hmBgUploadError" class="small text-danger mt-1 d-none"></div>
                            </form>
                        <?php endif; ?>

                        <div class="hm-media-grid" id="hmBgMediaList">
                            <button type="button" class="hm-media-card hm-bg-media-option"
                                    data-bg-file="" data-bg-value="" data-bg-type="" data-bg-url="">
                                <div class="hm-media-thumb hm-media-thumb-none">
                                    <i class="bi bi-slash-circle fs-4"></i>
                                    <span style="font-size: 0.7rem; font-weight: 600;">Color sólido</span>
                                    <span class="hm-media-check-badge hm-bg-media-check d-none"><i class="bi bi-check-lg"></i></span>
                                </div>
                                <div class="hm-media-card-footer">
                                    <span class="hm-media-card-title" title="Sin fondo (usar color sólido)">Sin fondo</span>
                                </div>
                            </button>
                            <?php foreach ($bgMediaItems as $bgItem): ?>
                                <div class="hm-media-card hm-bg-media-option"
                                     role="button" tabindex="0"
                                     data-bg-file="<?= htmlspecialchars($bgItem['file'], ENT_QUOTES, 'UTF-8') ?>"
                                     data-bg-value="<?= htmlspecialchars($bgItem['value'], ENT_QUOTES, 'UTF-8') ?>"
                                     data-bg-type="<?= htmlspecialchars($bgItem['type'], ENT_QUOTES, 'UTF-8') ?>"
                                     data-bg-url="<?= htmlspecialchars($bgItem['url'], ENT_QUOTES, 'UTF-8') ?>">
                                    <div class="hm-media-thumb <?= $bgItem['type'] === 'video' ? 'hm-media-thumb-video' : '' ?>">
                                        <?php if ($bgItem['type'] === 'video'): ?>
                                            <i class="bi bi-play-circle-fill"></i>
                                            <span style="font-size: 0.68rem; opacity: 0.85;">Video animado</span>
                                        <?php else: ?>
                                            <img src="<?= htmlspecialchars($bgItem['url'], ENT_QUOTES, 'UTF-8') ?>" alt="<?= htmlspecialchars($bgItem['file'], ENT_QUOTES, 'UTF-8') ?>" loading="lazy">
                                        <?php endif; ?>
                                        <span class="hm-media-badges">
                                            <span class="hm-media-badge"><?= htmlspecialchars($bgItem['ext'], ENT_QUOTES, 'UTF-8') ?></span>
                                            <?php if ($bgItem['scope'] === 'custom'): ?>
                                                <span class="hm-media-badge hm-media-badge-custom">Propio</span>
                                            <?php endif; ?>
                                        </span>
                                        <span class="hm-media-check-badge hm-bg-media-check d-none"><i class="bi bi-check-lg"></i></span>
                                    </div>
                                    <div class="hm-media-card-footer">
                                        <span class="hm-media-card-title" title="<?= htmlspecialchars($bgItem['file'], ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($bgItem['file'], ENT_QUOTES, 'UTF-8') ?></span>
                                        <?php if ($canManageMedia && !empty($bgItem['deletable'])): ?>
                                            <button type="button" class="btn btn-outline-danger btn-sm hm-media-delete-btn hm-bg-delete-btn"
                                                    data-delete-file="<?= htmlspecialchars($bgItem['file'], ENT_QUOTES, 'UTF-8') ?>"
                                                    title="Eliminar archivo subido" aria-label="Eliminar">
                                                <i class="bi bi-trash" style="font-size: 0.78rem;"></i>
                                            </button>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>

                    <!-- Pestaña 2: Salvapantallas -->
                    <div class="tab-pane fade" id="hmTabSsPane" role="tabpanel">
                        <?php if ($canManageMedia): ?>
                            <form id="hmSsUploadForm" class="hm-media-upload-box mb-3">
                                <div class="d-flex align-items-center gap-2">
                                    <input type="file" id="hmSsUploadInput" name="media_file" class="form-control form-control-sm"
                                           accept="image/jpeg,image/png,image/webp,image/gif,video/mp4,video/webm" required>
                                    <button type="submit" id="hmSsUploadBtn" class="btn btn-primary btn-sm text-nowrap px-3">
                                        <i class="bi bi-upload me-1"></i>Subir
                                    </button>
                                </div>
                                <div class="form-text mt-1 mb-0" style="font-size: 0.74rem;">Máx. 1 archivo propio a la vez · Foto (máx. <?= $mediaMaxImgMb ?> MB) o video corto MP4/WEBM (máx. <?= $mediaMaxVidMb ?> MB).</div>
                                <div id="hmSsUploadError" class="small text-danger mt-1 d-none"></div>
                            </form>
                        <?php endif; ?>

                        <div class="hm-media-grid" id="hmScreensaverList">
                            <?php foreach ($screensaverItems as $ssItem): ?>
                                <div class="hm-media-card hm-ss-option"
                                     role="button" tabindex="0"
                                     data-ss-file="<?= htmlspecialchars($ssItem['file'], ENT_QUOTES, 'UTF-8') ?>"
                                     data-ss-value="<?= htmlspecialchars($ssItem['value'], ENT_QUOTES, 'UTF-8') ?>"
                                     data-ss-type="<?= htmlspecialchars($ssItem['type'], ENT_QUOTES, 'UTF-8') ?>"
                                     data-ss-url="<?= htmlspecialchars($ssItem['url'], ENT_QUOTES, 'UTF-8') ?>">
                                    <div class="hm-media-thumb <?= $ssItem['type'] === 'video' ? 'hm-media-thumb-video' : '' ?>">
                                        <?php if ($ssItem['type'] === 'video'): ?>
                                            <i class="bi bi-play-circle-fill"></i>
                                            <span style="font-size: 0.68rem; opacity: 0.85;">Video animado</span>
                                        <?php else: ?>
                                            <img src="<?= htmlspecialchars($ssItem['url'], ENT_QUOTES, 'UTF-8') ?>" alt="<?= htmlspecialchars($ssItem['file'], ENT_QUOTES, 'UTF-8') ?>" loading="lazy">
                                        <?php endif; ?>
                                        <span class="hm-media-badges">
                                            <span class="hm-media-badge"><?= htmlspecialchars($ssItem['ext'], ENT_QUOTES, 'UTF-8') ?></span>
                                            <?php if ($ssItem['scope'] === 'custom'): ?>
                                                <span class="hm-media-badge hm-media-badge-custom">Propio</span>
                                            <?php endif; ?>
                                        </span>
                                        <span class="hm-media-check-badge hm-ss-check d-none"><i class="bi bi-check-lg"></i></span>
                                    </div>
                                    <div class="hm-media-card-footer">
                                        <span class="hm-media-card-title" title="<?= htmlspecialchars($ssItem['file'], ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($ssItem['file'], ENT_QUOTES, 'UTF-8') ?></span>
                                        <?php if ($canManageMedia && !empty($ssItem['deletable'])): ?>
                                            <button type="button" class="btn btn-outline-danger btn-sm hm-media-delete-btn hm-ss-delete-btn"
                                                    data-delete-file="<?= htmlspecialchars($ssItem['file'], ENT_QUOTES, 'UTF-8') ?>"
                                                    title="Eliminar salvapantallas subido" aria-label="Eliminar">
                                                <i class="bi bi-trash" style="font-size: 0.78rem;"></i>
                                            </button>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>
            </div>
            <div class="modal-footer border-top-0 pt-0 pb-3 px-4">
                <button type="button" class="btn btn-outline-secondary btn-sm px-3" data-bs-dismiss="modal">Cerrar</button>
            </div>
        </div>
    </div>
</div>

<!-- Modal para proyectar un texto personalizado suelto en el visor externo -->
<div class="modal fade" id="hmCustomSlideModal" tabindex="-1" aria-labelledby="hmCustomSlideModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form id="hmCustomSlideForm" class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title h6 fw-bold" id="hmCustomSlideModalLabel">
                    <i class="bi bi-chat-square-text me-2 text-primary"></i>Texto personalizado en pantalla
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3">
                    <label for="hmCustomSlideHeading" class="form-label small fw-semibold">Título o encabezado (opcional)</label>
                    <input type="text" id="hmCustomSlideHeading" class="form-control form-control-sm" maxlength="80" placeholder="Ej: AVISO, BIENVENIDOS, RECORDATORIO">
                </div>
                <div class="mb-0">
                    <label for="hmCustomSlideBody" class="form-label small fw-semibold">Texto a proyectar *</label>
                    <textarea id="hmCustomSlideBody" class="form-control" rows="4" required placeholder="Escribe el mensaje que deseas mostrar en la pantalla externa..."></textarea>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary btn-sm" data-bs-dismiss="modal">Cancelar</button>
                <button type="submit" class="btn btn-primary btn-sm">
                    <i class="bi bi-broadcast me-1"></i>Publicar en pantalla
                </button>
            </div>
        </form>
    </div>
</div>

<!-- Modal para enviar un aviso privado solo a la Pantalla de Retorno (escenario) -->
<div class="modal fade" id="hmStageAlertModal" tabindex="-1" aria-labelledby="hmStageAlertModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form id="hmStageAlertForm" class="modal-content">
            <div class="modal-header">
                <div>
                    <h5 class="modal-title h6 fw-bold mb-0" id="hmStageAlertModalLabel">
                        <i class="bi bi-megaphone me-2 text-warning"></i>Aviso privado al escenario
                    </h5>
                    <div class="text-muted" style="font-size: 0.74rem;">Solo se muestra en la Pantalla de Retorno, nunca en el proyector.</div>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3">
                    <div class="form-label small fw-semibold mb-1">Mensajes rápidos</div>
                    <div class="d-flex flex-wrap gap-1">
                        <button type="button" class="btn btn-outline-secondary btn-sm hm-stage-preset-btn" data-preset="Repetir coro">Repetir coro</button>
                        <button type="button" class="btn btn-outline-secondary btn-sm hm-stage-preset-btn" data-preset="Última vuelta">Última vuelta</button>
                        <button type="button" class="btn btn-outline-secondary btn-sm hm-stage-preset-btn" data-preset="Pasar al puente">Pasar al puente</button>
                        <button type="button" class="btn btn-outline-secondary btn-sm hm-stage-preset-btn" data-preset="Subir intensidad">Subir intensidad</button>
                        <button type="button" class="btn btn-outline-secondary btn-sm hm-stage-preset-btn" data-preset="Bajar volumen">Bajar volumen</button>
                        <button type="button" class="btn btn-outline-secondary btn-sm hm-stage-preset-btn" data-preset="Finalizar suave">Finalizar suave</button>
                    </div>
                </div>
                <div class="mb-2">
                    <label for="hmStageAlertInput" class="form-label small fw-semibold">Mensaje para músicos / directores *</label>
                    <input type="text" id="hmStageAlertInput" class="form-control" maxlength="140" required placeholder="Ej: Repetimos coro 2 veces y terminamos suave">
                </div>
                <div id="hmStageAlertActiveBox" class="alert alert-warning py-2 px-3 small mb-0 d-none">
                    <strong>Activo ahora:</strong> <span id="hmStageAlertActiveText"></span>
                </div>
            </div>
            <div class="modal-footer d-flex justify-content-between">
                <button type="button" id="hmStageAlertClearBtn" class="btn btn-outline-danger btn-sm d-none">
                    <i class="bi bi-x-circle me-1"></i>Quitar aviso
                </button>
                <div class="d-flex gap-2 ms-auto">
                    <button type="button" class="btn btn-outline-secondary btn-sm" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-warning btn-sm fw-semibold">
                        <i class="bi bi-send me-1"></i>Enviar al escenario
                    </button>
                </div>
            </div>
        </form>
    </div>
</div>

<?php
$dockParamRepo      = new \App\Repositories\ParameterRepository();
$dockDefaultExtFont = max(20, min(140, $dockParamRepo->getInt('PROYECTOR_FONT_SIZE', 68)));
$dockDefaultBg      = trim((string) $dockParamRepo->getValue('PROYECTOR_BG_COLOR', '#0f172a'));
$dockDefaultText    = trim((string) $dockParamRepo->getValue('PROYECTOR_TEXT_COLOR', '#f8fafc'));
$dockDefaultAccent  = trim((string) $dockParamRepo->getValue('PROYECTOR_TEXT_TITLE_COLOR', '#fbbf24'));
if (!preg_match('/^#[0-9a-fA-F]{6}$/', $dockDefaultBg)) {
    $dockDefaultBg = '#0f172a';
}
if (!preg_match('/^#[0-9a-fA-F]{6}$/', $dockDefaultText)) {
    $dockDefaultText = '#f8fafc';
}
if (!preg_match('/^#[0-9a-fA-F]{6}$/', $dockDefaultAccent)) {
    $dockDefaultAccent = '#fbbf24';
}
$hmLiveDockConfig = [
    'isBiblePage'        => $isNavActive('/biblia'),
    'userId'             => (int) (\App\Core\Auth::id() ?? 0),
    'csrfToken'          => \App\Core\Csrf::token(),
    'isChurchContext'    => $mediaChurchId !== null,
    'canManageMedia'     => $canManageMedia,
    'defaultScreensaver' => $activeScreensaver,
    'mediaEndpoints'     => [
        'bgUpload' => $baseUrl . '/media/backgrounds/upload',
        'bgDelete' => $baseUrl . '/media/backgrounds/delete',
        'ssUpload' => $baseUrl . '/media/screensavers/upload',
        'ssSelect' => $baseUrl . '/media/screensavers/select',
        'ssDelete' => $baseUrl . '/media/screensavers/delete',
    ],
    'defaultExtFont'     => (int) $dockDefaultExtFont,
    'defaultBgColor'     => $dockDefaultBg,
    'defaultTextColor'   => $dockDefaultText,
    'defaultAccentColor' => $dockDefaultAccent,
    'projectorUrl'       => $baseUrl . '/proyector',
    'stageUrl'           => $baseUrl . '/retorno',
    'remoteUrl'          => $baseUrl . '/control',
    'remoteSyncUrl'      => $baseUrl . '/control/api/host-sync',
    'remoteSessionId'    => substr(hash('sha256', (string) session_id()), 0, 16),
    'songsUrl'           => $baseUrl . '/songs',
    'slidesUrlBase'      => $baseUrl . '/songs/slides/',
    'bibleUrl'           => $baseUrl . '/biblia',
];
$hmLiveDockVersion = @filemtime(dirname(__DIR__, 3) . '/public/assets/js/live-dock.js') ?: '1';
?>
<!-- Modal: Control remoto móvil (/control) -->
<div class="modal fade" id="hmRemoteControlModal" tabindex="-1" aria-labelledby="hmRemoteControlModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header py-2 px-3">
                <h5 class="modal-title h6 fw-bold mb-0" id="hmRemoteControlModalLabel">
                    <i class="bi bi-phone me-2 text-primary"></i>Control remoto móvil
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>
            <div class="modal-body">
                <div class="d-flex align-items-center justify-content-between gap-2 p-3 rounded border bg-body-tertiary mb-3">
                    <div>
                        <div class="fw-semibold small">Escuchar comandos desde teléfono</div>
                        <div id="hmRemoteStatusText" class="small text-muted">Apagado · sin consumo en segundo plano</div>
                    </div>
                    <div class="form-check form-switch m-0">
                        <input class="form-check-input" type="checkbox" role="switch" id="hmRemoteToggleSwitch" style="width: 2.6em; height: 1.35em; cursor: pointer;">
                    </div>
                </div>
                <p class="small text-muted mb-2">
                    Abre esta dirección en tu teléfono (con la misma sesión iniciada) para avanzar diapositivas, activar el salvapantallas o enviar avisos al escenario:
                </p>
                <div class="input-group input-group-sm mb-2">
                    <input type="text" id="hmRemoteUrlInput" class="form-control font-monospace" readonly value="">
                    <button type="button" id="hmRemoteCopyUrlBtn" class="btn btn-outline-primary">
                        <i class="bi bi-clipboard me-1"></i>Copiar
                    </button>
                    <a href="<?= htmlspecialchars($baseUrl . '/control', ENT_QUOTES, 'UTF-8') ?>" target="_blank" rel="noopener noreferrer" class="btn btn-outline-secondary" title="Abrir control remoto">
                        <i class="bi bi-box-arrow-up-right"></i>
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>
<script>window.HM_LIVE_DOCK_CONFIG = <?= json_encode($hmLiveDockConfig, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?>;</script>
<?php endif; ?>

<!-- Modal global de confirmación -->
<div class="modal fade hm-confirm-modal" id="hmConfirmModal" tabindex="-1" aria-labelledby="hmConfirmTitle" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" style="max-width: 400px;">
        <div class="modal-content hm-confirm-content border-0 shadow-lg">
            <div class="modal-body text-center px-4 pt-4 pb-3">
                <div id="hmConfirmIconWrap" class="hm-confirm-icon hm-confirm-icon-primary mx-auto mb-3">
                    <i id="hmConfirmIcon" class="bi bi-question-circle"></i>
                </div>
                <h5 class="modal-title h6 fw-bold mb-2" id="hmConfirmTitle">Confirmar acción</h5>
                <p id="hmConfirmMessage" class="small text-muted mb-0"></p>
            </div>
            <div class="modal-footer border-0 justify-content-center gap-2 px-4 pt-1 pb-4">
                <button type="button" id="hmConfirmCancelBtn" class="btn btn-outline-secondary btn-sm px-3" data-bs-dismiss="modal">Cancelar</button>
                <button type="button" id="hmConfirmOkBtn" class="btn btn-primary btn-sm px-4">Confirmar</button>
            </div>
        </div>
    </div>
</div>

<!-- Modal global: Guía rápida de atajos de teclado (?) -->
<div class="modal fade hm-guide-modal" id="hmShortcutsGuideModal" tabindex="-1" aria-labelledby="hmShortcutsGuideModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header border-0 pb-2">
                <div class="d-flex align-items-center gap-2">
                    <span class="hm-modal-title-icon">
                        <i class="bi bi-keyboard"></i>
                    </span>
                    <div>
                        <h5 class="modal-title mb-0 fw-bold fs-6" id="hmShortcutsGuideModalLabel">Atajos de teclado</h5>
                        <div class="text-muted" style="font-size: 0.76rem;">Controles rápidos activos en el sistema</div>
                    </div>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>
            <div class="modal-body pt-2" id="hmShortcutsGuideBody"></div>
            <div class="modal-footer border-0 pt-1 d-flex justify-content-between align-items-center">
                <div>
                    <?php if (\App\Core\Auth::isSuperAdmin()): ?>
                        <a href="<?= htmlspecialchars($baseUrl . '/configuraciones#hmKeyboardShortcutsCard', ENT_QUOTES, 'UTF-8') ?>" class="btn btn-outline-secondary btn-sm">
                            <i class="bi bi-sliders2 me-1"></i>Configurar atajos
                        </a>
                    <?php endif; ?>
                </div>
                <button type="button" class="btn btn-outline-secondary btn-sm px-3" data-bs-dismiss="modal">Cerrar</button>
            </div>
        </div>
    </div>
</div>

<!-- Contenedor global de notificaciones Toast -->
<div id="hmToastContainer" class="toast-container hm-toast-container position-fixed p-3" aria-live="polite" aria-atomic="true"></div>

<script src="<?= htmlspecialchars($baseUrl . '/assets/js/bootstrap.bundle.min.js', ENT_QUOTES, 'UTF-8') ?>"></script>
<?php
$hmShortcutsPayload = \App\Services\KeyboardShortcutService::getClientPayload();
$hmShortcutsVersion = @filemtime(dirname(__DIR__, 3) . '/public/assets/js/shortcuts.js') ?: '1';
$hmAudioPlayerVersion = @filemtime(dirname(__DIR__, 3) . '/public/assets/js/audio-player.js') ?: '1';
?>
<script>window.HM_SHORTCUTS = <?= json_encode($hmShortcutsPayload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?>;</script>
<script src="<?= htmlspecialchars($baseUrl . '/assets/js/shortcuts.js?v=' . $hmShortcutsVersion, ENT_QUOTES, 'UTF-8') ?>"></script>
<script src="<?= htmlspecialchars($baseUrl . '/assets/js/audio-player.js?v=' . $hmAudioPlayerVersion, ENT_QUOTES, 'UTF-8') ?>"></script>
<?php
$hmUiCoreVersion = @filemtime(dirname(__DIR__, 3) . '/public/assets/js/ui-core.js') ?: '1';
$hmUiConfig = [
    'userId'  => (int) (\App\Core\Auth::id() ?? 0),
    'baseUrl' => $baseUrl,
];
?>
<script>window.HM_UI_CONFIG = <?= json_encode($hmUiConfig, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?>;</script>
<script src="<?= htmlspecialchars($baseUrl . '/assets/js/ui-core.js?v=' . $hmUiCoreVersion, ENT_QUOTES, 'UTF-8') ?>"></script>
<?php if (!\App\Core\Auth::isSuperAdmin()): ?>
<script src="<?= htmlspecialchars($baseUrl . '/assets/js/live-dock.js?v=' . $hmLiveDockVersion, ENT_QUOTES, 'UTF-8') ?>"></script>
<?php endif; ?>
</body>
</html>
