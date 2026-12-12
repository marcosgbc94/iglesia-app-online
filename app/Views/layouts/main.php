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

                <?php if (\App\Core\Auth::hasRole(['Administrador', 'Editor'])): ?>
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
                $isSuperAdmin      = \App\Core\Auth::isSuperAdmin();
                $isPersonal        = \App\Core\Auth::isPersonal();
                $activeChurchName  = \App\Core\Auth::activeChurchName();
                $userProfilesCount = (int) ($user['profiles_count'] ?? 1);
                $userProfilesList  = ($userProfilesCount > 1 && \App\Core\Auth::id() !== null)
                    ? (new \App\Repositories\UserProfileRepository())->findActiveByUser((int) \App\Core\Auth::id())
                    : [];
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
                                <li class="hm-profile-dd-head">
                                    <span class="hm-profile-avatar" aria-hidden="true"><?= htmlspecialchars($avatarInitials, ENT_QUOTES, 'UTF-8') ?></span>
                                    <div class="min-w-0 flex-grow-1">
                                        <div class="hm-profile-dd-name text-truncate"><?= htmlspecialchars($fullName, ENT_QUOTES, 'UTF-8') ?></div>
                                        <div class="hm-profile-dd-context text-truncate"><?= htmlspecialchars($contextLabel, ENT_QUOTES, 'UTF-8') ?></div>
                                    </div>
                                </li>
                                <li>
                                    <a class="dropdown-item hm-profile-account-link" href="<?= htmlspecialchars($baseUrl . '/profile', ENT_QUOTES, 'UTF-8') ?>">
                                        <span class="d-inline-flex align-items-center gap-2">
                                            <i class="bi bi-person-gear text-muted"></i>
                                            <span>Mi Cuenta</span>
                                        </span>
                                        <i class="bi bi-chevron-right hm-profile-account-chevron" aria-hidden="true"></i>
                                    </a>
                                </li>
                                <li><hr class="dropdown-divider my-2"></li>
                                <li class="hm-profile-dd-section">
                                    <span>Cambiar perfil</span>
                                    <span class="badge hm-badge-count"><?= count($userProfilesList) ?></span>
                                </li>
                                <li class="hm-profile-options-list">
                                    <?php foreach ($userProfilesList as $up): ?>
                                        <?php
                                        $upScope    = strtoupper((string) ($up['rol_ambito'] ?? 'IGLESIA'));
                                        $upGlobal   = $upScope === 'GLOBAL';
                                        $upPersonal = $upScope === 'PERSONAL';
                                        $upCurrent  = (int) $up['id'] === (int) (\App\Core\Auth::activeProfileId() ?? 0);
                                        $upTitle    = $upGlobal ? 'Sistema Global' : ($upPersonal ? 'Mi Espacio Personal' : (string) ($up['iglesia_nombre'] ?? 'Iglesia'));
                                        $upIcon     = $upGlobal ? 'bi-shield-lock-fill' : ($upPersonal ? 'bi-person-fill' : 'bi-buildings');
                                        $upTone     = $upGlobal ? 'is-global' : ($upPersonal ? 'is-personal' : 'is-church');
                                        ?>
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
                <div class="small text-muted mt-1">
                    &copy; <?= date('Y') ?> Todos los derechos reservados.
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

                    <!-- Escena: fondo, texto suelto y salvapantallas -->
                    <div class="d-flex align-items-center gap-1">
                        <button type="button" id="hmDockBgMedia" class="hm-dock-btn" data-bs-toggle="modal" data-bs-target="#hmBgMediaModal" title="Fondo animado o imagen en pantalla externa" aria-label="Fondo animado">
                            <i class="bi bi-film"></i>
                        </button>
                        <button type="button" id="hmDockCustomText" class="hm-dock-btn" data-bs-toggle="modal" data-bs-target="#hmCustomSlideModal" title="Publicar texto personalizado en pantalla externa" aria-label="Texto personalizado">
                            <i class="bi bi-chat-square-text"></i>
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

<script>
(() => {
    const IS_BIBLE_PAGE      = <?= json_encode($isNavActive('/biblia')) ?>;
    if (!window.name || window.name === 'himnario_canciones_tab' || window.name === 'himnario_biblia_tab') {
        window.name = IS_BIBLE_PAGE ? 'himnario_biblia_tab' : 'himnario_canciones_tab';
    }

    const CURRENT_USER_ID    = <?= (int) (\App\Core\Auth::id() ?? 0) ?>;
    const CHANNEL_NAME       = 'himnario_proyector_sync';
    const LIVE_STATE_KEY     = 'himnario_projector_live_state';
    const SLIDES_LIST_KEY    = 'himnario_projector_slides_list';
    const PROJECTOR_OPEN_KEY = 'himnario_projector_open';
    const PREFS_STORAGE_KEY  = `himnario_projector_prefs_u${CURRENT_USER_ID}`;
    const EXT_SONG_FONT_KEY  = `himnario_external_song_font_size_u${CURRENT_USER_ID}`;
    const EXT_BIBLE_FONT_KEY  = `himnario_external_bible_font_size_u${CURRENT_USER_ID}`;
    const EXT_BG_MEDIA_KEY    = `himnario_external_bg_media_u${CURRENT_USER_ID}`;
    const EXT_SCREENSAVER_KEY = `himnario_external_screensaver_u${CURRENT_USER_ID}`;
    const SCROLL_CMD_KEY      = 'himnario_projector_scroll_cmd';
    const CLOSE_CMD_KEY       = 'himnario_projector_close_cmd';
    const MEDIA_CSRF_TOKEN    = <?= json_encode(\App\Core\Csrf::token()) ?>;
    const IS_CHURCH_CONTEXT   = <?= $mediaChurchId !== null ? 'true' : 'false' ?>;
    const CAN_MANAGE_MEDIA    = <?= $canManageMedia ? 'true' : 'false' ?>;
    const DEFAULT_SCREENSAVER = <?= json_encode($activeScreensaver, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?>;
    const MEDIA_ENDPOINTS     = {
        bgUpload: <?= json_encode($baseUrl . '/media/backgrounds/upload', JSON_UNESCAPED_SLASHES) ?>,
        bgDelete: <?= json_encode($baseUrl . '/media/backgrounds/delete', JSON_UNESCAPED_SLASHES) ?>,
        ssUpload: <?= json_encode($baseUrl . '/media/screensavers/upload', JSON_UNESCAPED_SLASHES) ?>,
        ssSelect: <?= json_encode($baseUrl . '/media/screensavers/select', JSON_UNESCAPED_SLASHES) ?>,
        ssDelete: <?= json_encode($baseUrl . '/media/screensavers/delete', JSON_UNESCAPED_SLASHES) ?>,
    };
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
?>
    const DEFAULT_EXT_FONT     = <?= (int) $dockDefaultExtFont ?>;
    const DEFAULT_BG_COLOR     = <?= json_encode($dockDefaultBg) ?>;
    const DEFAULT_TEXT_COLOR   = <?= json_encode($dockDefaultText) ?>;
    const DEFAULT_ACCENT_COLOR = <?= json_encode($dockDefaultAccent) ?>;
    const PROJECTOR_URL        = <?= json_encode($baseUrl . '/proyector', JSON_UNESCAPED_SLASHES) ?>;

    const dock          = document.getElementById('hmLiveDock');
    const badgeEl       = document.getElementById('hmDockSourceBadge');
    const titleEl       = document.getElementById('hmDockTitle');
    const subtitleEl    = document.getElementById('hmDockSubtitle');
    const counterEl     = document.getElementById('hmDockCounter');
    const btnPrev       = document.getElementById('hmDockPrev');
    const btnNext       = document.getElementById('hmDockNext');
    const scrollGroup   = document.getElementById('hmDockScrollGroup');
    const divScroll     = document.getElementById('hmDockDivScroll');
    const btnScrollUp   = document.getElementById('hmDockScrollUp');
    const btnScrollDown = document.getElementById('hmDockScrollDown');
    const fontGroup     = document.getElementById('hmDockFontGroup');
    const divFont       = document.getElementById('hmDockDivFont');
    const btnFontDown = document.getElementById('hmDockFontDown');
    const btnFontUp   = document.getElementById('hmDockFontUp');
    const fontLabelEl = document.getElementById('hmDockFontLabel');
    const btnNavOpenExternal = document.getElementById('hmNavOpenProjector');
    const btnClear           = document.getElementById('hmDockClear');
    const linkSource         = document.getElementById('hmDockGoSource');
    const btnExternal        = document.getElementById('hmDockOpenExternal');
    const btnCloseExternal   = document.getElementById('hmDockCloseExternal');
    const customSlideModalEl = document.getElementById('hmCustomSlideModal');
    const customSlideForm    = document.getElementById('hmCustomSlideForm');
    const customSlideHeading = document.getElementById('hmCustomSlideHeading');
    const customSlideBody    = document.getElementById('hmCustomSlideBody');

    if (!dock) return;

    const dockChannel = (typeof BroadcastChannel !== 'undefined')
        ? new BroadcastChannel(CHANNEL_NAME)
        : null;

    let currentLivePayload = null;
    let projectorIsOpen    = false;

    function checkProjectorStorage() {
        try {
            const ts = Number(localStorage.getItem(PROJECTOR_OPEN_KEY) || 0);
            return ts > 0 && (Date.now() - ts) < 18000;
        } catch {
            return false;
        }
    }

    function syncNavProjectorBtn() {
        if (!btnNavOpenExternal) return;
        btnNavOpenExternal.classList.toggle('is-projector-open', projectorIsOpen);
        btnNavOpenExternal.title = projectorIsOpen
            ? 'Pantalla externa abierta · Clic para ir a ella'
            : 'Abrir pantalla externa (Salvapantallas)';
        btnNavOpenExternal.setAttribute('aria-label', projectorIsOpen ? 'Ir a pantalla externa' : 'Abrir pantalla externa');
    }

    function hideDock() {
        dock.classList.add('d-none');
        document.body.classList.remove('has-live-dock');
        syncNavProjectorBtn();
    }

    function renderDock(payload) {
        if (payload !== undefined) {
            currentLivePayload = payload;
        }
        syncNavProjectorBtn();
        if (!projectorIsOpen) {
            hideDock();
            return;
        }

        // Pantalla externa abierta pero sin diapositiva activa: mostrar estado Salvapantallas
        if (!currentLivePayload || currentLivePayload.type !== 'SLIDE_STATE' || !currentLivePayload.slide) {
            badgeEl.textContent    = 'SALVAPANTALLAS';
            badgeEl.className      = 'badge rounded-pill text-bg-secondary';
            titleEl.textContent    = 'Pantalla en espera';
            subtitleEl.textContent = 'Mostrando imagen de salvapantallas';
            counterEl.textContent  = '';
            btnPrev.disabled = true;
            btnNext.disabled = true;
            if (scrollGroup) {
                scrollGroup.classList.add('d-none');
                scrollGroup.classList.remove('d-flex');
            }
            if (divScroll) divScroll.classList.add('d-none');
            if (fontGroup) fontGroup.classList.add('d-none');
            if (divFont) divFont.classList.add('d-none');
            if (btnClear) btnClear.classList.add('d-none');
            if (linkSource) {
                linkSource.classList.add('d-none');
                linkSource.classList.remove('d-md-inline-flex');
            }
            dock.classList.remove('d-none');
            document.body.classList.add('has-live-dock');
            return;
        }

        const source   = currentLivePayload.source || (currentLivePayload.slide.kind === 'verse' ? 'bible' : 'song');
        const meta     = currentLivePayload.meta || {};
        const slide    = currentLivePayload.slide;
        const isBible  = source === 'bible';
        const isCustom = source === 'custom';

        badgeEl.textContent = isBible ? 'BIBLIA EN VIVO' : (isCustom ? 'TEXTO EN VIVO' : 'CANCIÓN EN VIVO');
        badgeEl.className   = 'badge rounded-pill text-bg-success';

        const displayTitle = meta.title
            || slide.referencia
            || slide.titulo
            || 'Proyectando';
        const displaySub = meta.subtitle
            || (slide.seccion ? slide.seccion : (slide.subtitulo || ''));

        titleEl.textContent    = displayTitle;
        subtitleEl.textContent = displaySub;

        if (!isCustom && meta.current && meta.total) {
            counterEl.textContent = `${meta.current} / ${meta.total}`;
            btnPrev.disabled = !meta.can_prev;
            btnNext.disabled = !meta.can_next;
        } else {
            counterEl.textContent = '';
            btnPrev.disabled = true;
            btnNext.disabled = true;
        }

        if (scrollGroup) {
            scrollGroup.classList.toggle('d-none', !isBible);
            scrollGroup.classList.toggle('d-flex', isBible);
        }
        if (divScroll) divScroll.classList.toggle('d-none', !isBible);
        if (fontGroup) fontGroup.classList.remove('d-none');
        if (divFont) divFont.classList.remove('d-none');
        if (fontLabelEl) {
            fontLabelEl.textContent = `${getExternalFontSize(isBible ? 'bible' : 'song')}px`;
        }
        if (btnClear) btnClear.classList.remove('d-none');
        if (linkSource) {
            let isAlreadyOnSource = false;
            if (meta.url) {
                try {
                    const targetPath  = new URL(meta.url, window.location.origin).pathname.replace(/\/+$/, '');
                    const currentPath = window.location.pathname.replace(/\/+$/, '');
                    isAlreadyOnSource = targetPath === currentPath;
                } catch {}
            }
            if (meta.url && !isAlreadyOnSource) {
                linkSource.href = meta.url;
                const targetTab = isBible ? 'himnario_biblia_tab' : 'himnario_canciones_tab';
                if (window.name === targetTab) {
                    linkSource.removeAttribute('target');
                } else {
                    linkSource.target = targetTab;
                }
                linkSource.classList.remove('d-none');
                linkSource.classList.add('d-md-inline-flex');
            } else {
                linkSource.classList.add('d-none');
                linkSource.classList.remove('d-md-inline-flex');
            }
        }

        dock.classList.remove('d-none');
        document.body.classList.add('has-live-dock');
    }

    function clearToScreensaver() {
        currentLivePayload = null;
        try { localStorage.removeItem(LIVE_STATE_KEY); } catch {}
        try { dockChannel?.postMessage({ type: 'CLEAR_SCREEN', timestamp: Date.now() }); } catch {}
        window.dispatchEvent(new CustomEvent('himnario:clear-screen'));
        renderDock(null);
    }

    // Avanza o retrocede directamente desde el estado vivo compartido (funciona desde cualquier página)
    function stepLiveSlide(delta) {
        let payload = currentLivePayload;
        try {
            const raw = localStorage.getItem(LIVE_STATE_KEY);
            if (raw) payload = JSON.parse(raw);
        } catch {}

        if (!payload || typeof payload.current_index !== 'number') {
            return;
        }

        let slidesList = Array.isArray(payload.slides_list) ? payload.slides_list : null;
        if (!slidesList) {
            try {
                const storedList = JSON.parse(localStorage.getItem(SLIDES_LIST_KEY) || 'null');
                if (storedList && storedList.uid_prefix === payload.uid_prefix && Array.isArray(storedList.slides_list)) {
                    slidesList = storedList.slides_list;
                }
            } catch {}
        }
        if (!slidesList) return;

        const total   = slidesList.length;
        const nextIdx = payload.current_index + delta;
        if (nextIdx < 0 || nextIdx >= total) return;

        const nextSlide = slidesList[nextIdx];
        const isBible   = payload.source === 'bible';
        const nextUid   = isBible
            ? `${payload.uid_prefix || 'bible'}:${nextIdx}`
            : `${payload.uid_prefix || 'song'}:${nextIdx}`;

        let nextTitle = payload.meta?.title || '';
        let nextSub   = '';

        if (isBible) {
            nextTitle = nextSlide.referencia || nextTitle;
            nextSub   = `${nextSlide.version || ''}${nextSlide.subtitulo ? ' · ' + nextSlide.subtitulo : ''}`;
        } else {
            nextTitle = nextSlide.titulo || nextTitle;
            nextSub   = nextSlide.kind === 'intro'
                ? 'Portada inicial'
                : (nextSlide.kind === 'outro' ? 'Fin' : ((nextSlide.seccion || '').trim() || `Diapositiva ${nextIdx + 1}`));
        }

        const updated = {
            ...payload,
            timestamp: Date.now(),
            from_dock: true,
            current_index: nextIdx,
            slide_uid: nextUid,
            slide: nextSlide,
            meta: {
                ...(payload.meta || {}),
                title: nextTitle,
                subtitle: nextSub,
                current: nextIdx + 1,
                total: total,
                can_prev: nextIdx > 0,
                can_next: nextIdx < total - 1,
            },
        };

        currentLivePayload = updated;
        try { localStorage.setItem(LIVE_STATE_KEY, JSON.stringify(updated)); } catch {}
        try { dockChannel?.postMessage(updated); } catch {}
        window.dispatchEvent(new CustomEvent('himnario:live-state', { detail: updated }));
        renderDock(updated);
    }

    function getExternalFontSize(source) {
        const isBible = source === 'bible';
        const key = isBible ? EXT_BIBLE_FONT_KEY : EXT_SONG_FONT_KEY;
        const fallback = DEFAULT_EXT_FONT || 68;
        const min = isBible ? 20 : 24;
        try {
            const parsed = Number(localStorage.getItem(key) || 0);
            if (parsed >= min && parsed <= 140) return parsed;
        } catch {}
        return fallback;
    }

    function changeExternalFontSize(delta) {
        if (!currentLivePayload || !currentLivePayload.slide) return;
        const source  = (currentLivePayload.source === 'bible' || currentLivePayload.slide.kind === 'verse') ? 'bible' : 'song';
        const isBible = source === 'bible';
        const key     = isBible ? EXT_BIBLE_FONT_KEY : EXT_SONG_FONT_KEY;
        const min     = isBible ? 20 : 24;
        const next    = Math.max(min, Math.min(140, getExternalFontSize(source) + delta));
        try { localStorage.setItem(key, String(next)); } catch {}
        if (fontLabelEl) fontLabelEl.textContent = `${next}px`;
        try { dockChannel?.postMessage({ type: 'EXTERNAL_FONT_SIZE', source, font_size: next, timestamp: Date.now() }); } catch {}
    }

    function scrollExternalProjector(direction) {
        if (!currentLivePayload || !currentLivePayload.slide) return;
        const source = (currentLivePayload.source === 'bible' || currentLivePayload.slide.kind === 'verse') ? 'bible' : 'song';
        if (source !== 'bible') return;
        const cmd = {
            type: 'SCROLL_STEP',
            direction: direction > 0 ? 1 : -1,
            cmd_id: `${Date.now()}-${Math.random().toString(36).slice(2, 7)}`,
            timestamp: Date.now(),
        };
        try { localStorage.setItem(SCROLL_CMD_KEY, JSON.stringify(cmd)); } catch {}
        try { dockChannel?.postMessage(cmd); } catch {}
    }

    btnPrev?.addEventListener('click', () => stepLiveSlide(-1));
    btnNext?.addEventListener('click', () => stepLiveSlide(1));
    btnScrollUp?.addEventListener('click', () => scrollExternalProjector(-1));
    btnScrollDown?.addEventListener('click', () => scrollExternalProjector(1));
    btnFontDown?.addEventListener('click', () => changeExternalFontSize(-4));
    btnFontUp?.addEventListener('click', () => changeExternalFontSize(4));
    function computeDockAccent(textHex) {
        const clean = String(textHex || '').replace('#', '');
        if (clean.length !== 6) return '#e2e8f0';
        const r = parseInt(clean.slice(0, 2), 16);
        const g = parseInt(clean.slice(2, 4), 16);
        const b = parseInt(clean.slice(4, 6), 16);
        const lum = (0.299 * r + 0.587 * g + 0.114 * b) / 255;
        const rn = r / 255, gn = g / 255, bn = b / 255;
        const max = Math.max(rn, gn, bn), min = Math.min(rn, gn, bn);
        let h = 0, s = 0;
        const l = ((max + min) / 2) * 100;
        if (max !== min) {
            const d = max - min;
            s = (l > 50 ? d / (2 - max - min) : d / (max + min)) * 100;
            if (max === rn) h = ((gn - bn) / d + (gn < bn ? 6 : 0)) * 60;
            else if (max === gn) h = ((bn - rn) / d + 2) * 60;
            else h = ((rn - gn) / d + 4) * 60;
        }
        const isDark = lum < 0.5;
        if (s > 20) {
            const nextL = isDark ? Math.max(8, l - 12) : Math.min(95, l + 12);
            return `hsl(${Math.round(h)}, ${Math.round(Math.min(100, s + 6))}%, ${Math.round(nextL)}%)`;
        }
        if (isDark) {
            return l <= 15 ? '#1e293b' : `hsl(222, 20%, ${Math.round(Math.max(8, l - 12))}%)`;
        }
        return l >= 94 ? '#e2e8f0' : `hsl(210, 20%, ${Math.round(Math.min(96, l + 12))}%)`;
    }

    function publishCustomSlide(heading, body) {
        let prefs = null;
        try { prefs = JSON.parse(localStorage.getItem(PREFS_STORAGE_KEY) || 'null'); } catch {}
        const bgColor     = prefs?.bg_color || DEFAULT_BG_COLOR || '#0f172a';
        const textColor   = prefs?.text_color || DEFAULT_TEXT_COLOR || '#f8fafc';
        const accentColor = /^#[0-9a-f]{6}$/i.test(prefs?.accent_color || '')
            ? prefs.accent_color
            : (/^#[0-9a-f]{6}$/i.test(DEFAULT_ACCENT_COLOR || '') ? DEFAULT_ACCENT_COLOR : computeDockAccent(textColor));
        const fontFamily      = prefs?.font_family || 'system';
        const textShadow      = Boolean(prefs?.text_shadow);
        const textShadowColor = /^#[0-9a-f]{6}$/i.test(prefs?.text_shadow_color || '') ? prefs.text_shadow_color : '#000000';
        const textStroke      = Boolean(prefs?.text_stroke);
        const textStrokeColor = /^#[0-9a-f]{6}$/i.test(prefs?.text_stroke_color || '') ? prefs.text_stroke_color : '#000000';
        const rawStrokeW      = Number(prefs?.text_stroke_width);
        const textStrokeWidth = (Number.isFinite(rawStrokeW) && rawStrokeW >= 1 && rawStrokeW <= 8) ? Math.round(rawStrokeW) : 2;
        const textBold        = prefs?.text_bold !== false;
        const firstLine   = body.split(/\r?\n/).map(l => l.trim()).find(Boolean) || '';
        const uid         = `custom:${Date.now()}`;

        const payload = {
            type: 'SLIDE_STATE',
            timestamp: Date.now(),
            source: 'custom',
            uid_prefix: 'custom',
            current_index: 0,
            slide_uid: uid,
            meta: {
                title: heading || 'Texto personalizado',
                subtitle: firstLine,
                current: 1,
                total: 1,
                can_prev: false,
                can_next: false,
                url: '',
            },
            slide: {
                kind: 'lyric',
                seccion: heading,
                texto: body,
                titulo: heading || 'Texto personalizado',
            },
            style: {
                bg_color: bgColor,
                text_color: textColor,
                font_size: getExternalFontSize('song'),
                font_family: fontFamily,
                accent_color: accentColor,
                text_shadow: textShadow,
                text_shadow_color: textShadowColor,
                text_stroke: textStroke,
                text_stroke_color: textStrokeColor,
                text_stroke_width: textStrokeWidth,
                text_bold: textBold,
            },
        };

        currentLivePayload = payload;
        try { localStorage.setItem(LIVE_STATE_KEY, JSON.stringify(payload)); } catch {}
        try { dockChannel?.postMessage(payload); } catch {}
        window.dispatchEvent(new CustomEvent('himnario:live-state', { detail: payload }));
        renderDock(payload);
    }

    customSlideModalEl?.addEventListener('shown.bs.modal', () => {
        customSlideBody?.focus();
    });

    customSlideForm?.addEventListener('submit', (e) => {
        e.preventDefault();
        const heading = (customSlideHeading?.value || '').trim();
        const body    = (customSlideBody?.value || '').trim();
        if (!body) return;
        publishCustomSlide(heading, body);
        if (typeof bootstrap !== 'undefined' && customSlideModalEl) {
            bootstrap.Modal.getInstance(customSlideModalEl)?.hide();
        }
    });

    let navExternalWin = null;
    function openOrFocusExternalProjector(clearIfOpening = false) {
        const alreadyOpen = checkProjectorStorage();
        if (navExternalWin && !navExternalWin.closed) {
            navExternalWin.focus();
            return;
        }
        if (alreadyOpen) {
            const existing = window.open('', 'himnario_proyector_externo');
            if (existing) {
                navExternalWin = existing;
                try {
                    if (!existing.location.href || existing.location.href === 'about:blank') {
                        existing.location.href = PROJECTOR_URL;
                    }
                } catch {}
                existing.focus();
                return;
            }
        }
        if (clearIfOpening && !alreadyOpen) {
            currentLivePayload = null;
            try { localStorage.removeItem(LIVE_STATE_KEY); } catch {}
            window.dispatchEvent(new CustomEvent('himnario:clear-screen'));
        }
        const win = window.open(PROJECTOR_URL, 'himnario_proyector_externo', 'width=1280,height=720,menubar=no,toolbar=no,location=no,status=no');
        if (!win) {
            window.hmToast?.('El navegador bloqueó la ventana del proyector externo. Permite las ventanas emergentes para este sitio e inténtalo de nuevo.', 'warning');
            return;
        }
        navExternalWin = win;
        win.focus();
        projectorIsOpen = true;
        renderDock(alreadyOpen ? currentLivePayload : null);
    }

    const bgOverlayRange  = document.getElementById('hmBgOverlayRange');
    const bgOverlayColor  = document.getElementById('hmBgOverlayColor');
    const bgOverlayLabel  = document.getElementById('hmBgOverlayLabel');
    const bgBlurRange     = document.getElementById('hmBgBlurRange');
    const bgBlurLabel     = document.getElementById('hmBgBlurLabel');
    const bgMediaList     = document.getElementById('hmBgMediaList');
    const bgUploadForm    = document.getElementById('hmBgUploadForm');
    const bgUploadInput   = document.getElementById('hmBgUploadInput');
    const bgUploadBtn     = document.getElementById('hmBgUploadBtn');
    const bgUploadError   = document.getElementById('hmBgUploadError');
    const screensaverList = document.getElementById('hmScreensaverList');
    const ssUploadForm    = document.getElementById('hmSsUploadForm');
    const ssUploadInput   = document.getElementById('hmSsUploadInput');
    const ssUploadBtn     = document.getElementById('hmSsUploadBtn');
    const ssUploadError   = document.getElementById('hmSsUploadError');

    function escMediaHtml(str) {
        const d = document.createElement('div');
        d.textContent = String(str ?? '');
        return d.innerHTML;
    }

    function loadExternalBgMedia() {
        try {
            const raw = localStorage.getItem(EXT_BG_MEDIA_KEY);
            return raw ? JSON.parse(raw) : null;
        } catch {
            return null;
        }
    }

    function loadExternalScreensaver() {
        try {
            const raw = localStorage.getItem(EXT_SCREENSAVER_KEY);
            const parsed = raw ? JSON.parse(raw) : null;
            if (parsed && parsed.value && parsed.url) return parsed;
        } catch {}
        return DEFAULT_SCREENSAVER || null;
    }

    function syncBgMediaModalUI() {
        const current         = loadExternalBgMedia();
        const activeVal       = current?.value || current?.file || '';
        const overlayVal      = typeof current?.overlay === 'number' ? current.overlay : 35;
        const overlayColorVal = /^#[0-9a-f]{6}$/i.test(current?.overlay_color || '') ? current.overlay_color : '#020617';
        const blurVal         = typeof current?.blur === 'number' ? current.blur : 0;
        if (bgOverlayRange) bgOverlayRange.value = String(overlayVal);
        if (bgOverlayColor) bgOverlayColor.value = overlayColorVal;
        if (bgOverlayLabel) bgOverlayLabel.textContent = `${overlayVal}%`;
        if (bgBlurRange) bgBlurRange.value = String(blurVal);
        if (bgBlurLabel) bgBlurLabel.textContent = `${blurVal}px`;
        bgMediaList?.querySelectorAll('.hm-bg-media-option').forEach(el => {
            const optVal = el.dataset.bgValue || el.dataset.bgFile || '';
            const isSelected = optVal === activeVal;
            el.classList.toggle('active', isSelected);
            el.querySelector('.hm-bg-media-check')?.classList.toggle('d-none', !isSelected);
        });

        const activeSs    = loadExternalScreensaver();
        const activeSsVal = activeSs?.value || '';
        screensaverList?.querySelectorAll('.hm-ss-option').forEach(el => {
            const isSelected = (el.dataset.ssValue || '') === activeSsVal;
            el.classList.toggle('active', isSelected);
            el.querySelector('.hm-ss-check')?.classList.toggle('d-none', !isSelected);
        });
    }

    function saveAndBroadcastBgMedia(media) {
        try {
            if (media && media.url) {
                localStorage.setItem(EXT_BG_MEDIA_KEY, JSON.stringify(media));
            } else {
                localStorage.removeItem(EXT_BG_MEDIA_KEY);
            }
        } catch {}
        try { dockChannel?.postMessage({ type: 'EXTERNAL_BG_MEDIA', media: media || null, timestamp: Date.now() }); } catch {}
        syncBgMediaModalUI();
    }

    function saveAndBroadcastScreensaver(asset) {
        try {
            if (asset && asset.url) {
                localStorage.setItem(EXT_SCREENSAVER_KEY, JSON.stringify(asset));
            } else {
                localStorage.removeItem(EXT_SCREENSAVER_KEY);
            }
        } catch {}
        try { dockChannel?.postMessage({ type: 'EXTERNAL_SCREENSAVER', asset: asset || null, timestamp: Date.now() }); } catch {}
        syncBgMediaModalUI();
    }

    function buildMediaOptionNode(item, kind) {
        const isBg = kind === 'bg';
        const row  = document.createElement('div');
        row.className = `hm-media-card ${isBg ? 'hm-bg-media-option' : 'hm-ss-option'}`;
        row.setAttribute('role', 'button');
        row.setAttribute('tabindex', '0');
        if (isBg) {
            row.dataset.bgFile  = item.file;
            row.dataset.bgValue = item.value;
            row.dataset.bgType  = item.type;
            row.dataset.bgUrl   = item.url;
        } else {
            row.dataset.ssFile  = item.file;
            row.dataset.ssValue = item.value;
            row.dataset.ssType  = item.type;
            row.dataset.ssUrl   = item.url;
        }
        const isVideo   = item.type === 'video';
        const thumbBody = isVideo
            ? `<i class="bi bi-play-circle-fill"></i><span style="font-size: 0.68rem; opacity: 0.85;">Video animado</span>`
            : `<img src="${escMediaHtml(item.url)}" alt="${escMediaHtml(item.file)}" loading="lazy">`;
        row.innerHTML = `
            <div class="hm-media-thumb ${isVideo ? 'hm-media-thumb-video' : ''}">
                ${thumbBody}
                <span class="hm-media-badges">
                    <span class="hm-media-badge">${escMediaHtml(item.ext)}</span>
                    <span class="hm-media-badge hm-media-badge-custom">Propio</span>
                </span>
                <span class="hm-media-check-badge ${isBg ? 'hm-bg-media-check' : 'hm-ss-check'} d-none"><i class="bi bi-check-lg"></i></span>
            </div>
            <div class="hm-media-card-footer">
                <span class="hm-media-card-title" title="${escMediaHtml(item.file)}">${escMediaHtml(item.file)}</span>
                <button type="button" class="btn btn-outline-danger btn-sm hm-media-delete-btn ${isBg ? 'hm-bg-delete-btn' : 'hm-ss-delete-btn'}"
                        data-delete-file="${escMediaHtml(item.file)}" title="Eliminar archivo subido" aria-label="Eliminar">
                    <i class="bi bi-trash" style="font-size: 0.78rem;"></i>
                </button>
            </div>
        `;
        return row;
    }

    bgMediaList?.addEventListener('click', async (e) => {
        const delBtn = e.target.closest('.hm-bg-delete-btn');
        if (delBtn) {
            e.stopPropagation();
            const file = delBtn.dataset.deleteFile || '';
            if (!file) return;
            const row = delBtn.closest('.hm-bg-media-option');
            delBtn.disabled = true;
            try {
                const fd = new FormData();
                fd.append('_token', MEDIA_CSRF_TOKEN);
                fd.append('file', file);
                const res  = await fetch(MEDIA_ENDPOINTS.bgDelete, { method: 'POST', headers: { 'X-CSRF-Token': MEDIA_CSRF_TOKEN }, body: fd });
                const data = await res.json();
                if (!res.ok || !data.ok) throw new Error(data.error || 'No se pudo eliminar.');
                const cur = loadExternalBgMedia();
                if (cur && (cur.file === file || cur.value === row?.dataset.bgValue)) {
                    saveAndBroadcastBgMedia(null);
                }
                row?.remove();
                window.hmToast?.('Fondo eliminado.', 'success');
            } catch (err) {
                delBtn.disabled = false;
                window.hmToast?.(err.message || 'No se pudo eliminar el fondo.', 'danger');
            }
            return;
        }

        const opt = e.target.closest('.hm-bg-media-option');
        if (!opt) return;
        const file  = opt.dataset.bgFile || '';
        const value = opt.dataset.bgValue || file;
        const type  = opt.dataset.bgType || '';
        const url   = opt.dataset.bgUrl || '';
        if (!file || !url) {
            saveAndBroadcastBgMedia(null);
            return;
        }
        const overlay       = Number(bgOverlayRange?.value ?? 35);
        const overlay_color = /^#[0-9a-f]{6}$/i.test(bgOverlayColor?.value || '') ? bgOverlayColor.value : '#020617';
        const blur          = Number(bgBlurRange?.value ?? 0);
        saveAndBroadcastBgMedia({ file, value, type, url, overlay, overlay_color, blur });
    });

    bgUploadForm?.addEventListener('submit', async (e) => {
        e.preventDefault();
        const file = bgUploadInput?.files?.[0];
        if (!file) return;
        bgUploadError?.classList.add('d-none');
        if (bgUploadBtn) bgUploadBtn.disabled = true;
        try {
            const fd = new FormData();
            fd.append('_token', MEDIA_CSRF_TOKEN);
            fd.append('media_file', file);
            const res  = await fetch(MEDIA_ENDPOINTS.bgUpload, { method: 'POST', headers: { 'X-CSRF-Token': MEDIA_CSRF_TOKEN }, body: fd });
            const data = await res.json();
            if (!res.ok || !data.ok || !data.item) throw new Error(data.error || 'No se pudo subir el archivo.');
            const node = buildMediaOptionNode(data.item, 'bg');
            const firstStatic = bgMediaList?.querySelector('.hm-bg-media-option');
            if (firstStatic && firstStatic.nextSibling) {
                bgMediaList.insertBefore(node, firstStatic.nextSibling);
            } else {
                bgMediaList?.appendChild(node);
            }
            bgUploadForm.reset();
            const overlay       = Number(bgOverlayRange?.value ?? 35);
            const overlay_color = /^#[0-9a-f]{6}$/i.test(bgOverlayColor?.value || '') ? bgOverlayColor.value : '#020617';
            const blur          = Number(bgBlurRange?.value ?? 0);
            saveAndBroadcastBgMedia({ file: data.item.file, value: data.item.value, type: data.item.type, url: data.item.url, overlay, overlay_color, blur });
            window.hmToast?.('Fondo subido y aplicado.', 'success');
        } catch (err) {
            if (bgUploadError) {
                bgUploadError.textContent = err.message || 'No se pudo subir el archivo.';
                bgUploadError.classList.remove('d-none');
            }
        } finally {
            if (bgUploadBtn) bgUploadBtn.disabled = false;
        }
    });

    screensaverList?.addEventListener('click', async (e) => {
        const delBtn = e.target.closest('.hm-ss-delete-btn');
        if (delBtn) {
            e.stopPropagation();
            const file = delBtn.dataset.deleteFile || '';
            if (!file) return;
            const row = delBtn.closest('.hm-ss-option');
            delBtn.disabled = true;
            try {
                const fd = new FormData();
                fd.append('_token', MEDIA_CSRF_TOKEN);
                fd.append('file', file);
                const res  = await fetch(MEDIA_ENDPOINTS.ssDelete, { method: 'POST', headers: { 'X-CSRF-Token': MEDIA_CSRF_TOKEN }, body: fd });
                const data = await res.json();
                if (!res.ok || !data.ok) throw new Error(data.error || 'No se pudo eliminar.');
                const cur = loadExternalScreensaver();
                if (cur && cur.value === (row?.dataset.ssValue || '')) {
                    saveAndBroadcastScreensaver(data.fallback_asset || DEFAULT_SCREENSAVER);
                }
                row?.remove();
                window.hmToast?.('Salvapantallas eliminado.', 'success');
            } catch (err) {
                delBtn.disabled = false;
                window.hmToast?.(err.message || 'No se pudo eliminar el salvapantallas.', 'danger');
            }
            return;
        }

        const opt = e.target.closest('.hm-ss-option');
        if (!opt) return;
        const value = opt.dataset.ssValue || '';
        const type  = opt.dataset.ssType || 'image';
        const url   = opt.dataset.ssUrl || '';
        if (!value || !url) return;
        saveAndBroadcastScreensaver({ value, type, url });
        if (CAN_MANAGE_MEDIA && IS_CHURCH_CONTEXT) {
            try {
                const fd = new FormData();
                fd.append('_token', MEDIA_CSRF_TOKEN);
                fd.append('value', value);
                await fetch(MEDIA_ENDPOINTS.ssSelect, { method: 'POST', headers: { 'X-CSRF-Token': MEDIA_CSRF_TOKEN }, body: fd });
            } catch {}
        }
        window.hmToast?.('Salvapantallas actualizado.', 'success');
    });

    ssUploadForm?.addEventListener('submit', async (e) => {
        e.preventDefault();
        const file = ssUploadInput?.files?.[0];
        if (!file) return;
        ssUploadError?.classList.add('d-none');
        if (ssUploadBtn) ssUploadBtn.disabled = true;
        try {
            const fd = new FormData();
            fd.append('_token', MEDIA_CSRF_TOKEN);
            fd.append('media_file', file);
            const res  = await fetch(MEDIA_ENDPOINTS.ssUpload, { method: 'POST', headers: { 'X-CSRF-Token': MEDIA_CSRF_TOKEN }, body: fd });
            const data = await res.json();
            if (!res.ok || !data.ok || !data.item) throw new Error(data.error || 'No se pudo subir el salvapantallas.');
            const node = buildMediaOptionNode(data.item, 'ss');
            screensaverList?.prepend(node);
            ssUploadForm.reset();
            saveAndBroadcastScreensaver({ value: data.item.value, type: data.item.type, url: data.item.url });
            window.hmToast?.('Salvapantallas subido y activado.', 'success');
        } catch (err) {
            if (ssUploadError) {
                ssUploadError.textContent = err.message || 'No se pudo subir el salvapantallas.';
                ssUploadError.classList.remove('d-none');
            }
        } finally {
            if (ssUploadBtn) ssUploadBtn.disabled = false;
        }
    });

    bgOverlayRange?.addEventListener('input', () => {
        const overlay = Number(bgOverlayRange.value || 0);
        if (bgOverlayLabel) bgOverlayLabel.textContent = `${overlay}%`;
        const current = loadExternalBgMedia();
        if (current && current.url) {
            saveAndBroadcastBgMedia({ ...current, overlay });
        }
    });

    bgOverlayColor?.addEventListener('input', () => {
        const overlay_color = /^#[0-9a-f]{6}$/i.test(bgOverlayColor.value || '') ? bgOverlayColor.value : '#020617';
        const current = loadExternalBgMedia();
        if (current && current.url) {
            saveAndBroadcastBgMedia({ ...current, overlay_color });
        }
    });

    bgBlurRange?.addEventListener('input', () => {
        const blur = Number(bgBlurRange.value || 0);
        if (bgBlurLabel) bgBlurLabel.textContent = `${blur}px`;
        const current = loadExternalBgMedia();
        if (current && current.url) {
            saveAndBroadcastBgMedia({ ...current, blur });
        }
    });

    document.getElementById('hmBgMediaModal')?.addEventListener('show.bs.modal', syncBgMediaModalUI);
    syncBgMediaModalUI();

    function closeExternalProjector() {
        const stamp = Date.now();
        try { dockChannel?.postMessage({ type: 'CLOSE_PROJECTOR', timestamp: stamp }); } catch {}
        try { localStorage.setItem(CLOSE_CMD_KEY, String(stamp)); } catch {}
        if (navExternalWin && !navExternalWin.closed) {
            try { navExternalWin.close(); } catch {}
        }
        navExternalWin = null;
        markClosedLocally();
    }

    btnNavOpenExternal?.addEventListener('click', () => openOrFocusExternalProjector(true));
    btnClear?.addEventListener('click', clearToScreensaver);
    btnExternal?.addEventListener('click', () => openOrFocusExternalProjector(false));
    btnCloseExternal?.addEventListener('click', closeExternalProjector);

    let pingTimeoutId = null;

    function markClosedLocally() {
        if (pingTimeoutId) {
            clearTimeout(pingTimeoutId);
            pingTimeoutId = null;
        }
        projectorIsOpen = false;
        try { localStorage.removeItem(PROJECTOR_OPEN_KEY); } catch {}
        window.dispatchEvent(new CustomEvent('himnario:projector-status', { detail: { open: false } }));
        renderDock(currentLivePayload);
    }

    function verifyProjectorAlive(forcePing = false) {
        if (navExternalWin && navExternalWin.closed) {
            navExternalWin = null;
            markClosedLocally();
            return;
        }
        if (!projectorIsOpen) return;
        if (!checkProjectorStorage()) {
            markClosedLocally();
            return;
        }
        if (forcePing && dockChannel) {
            if (pingTimeoutId) clearTimeout(pingTimeoutId);
            try { dockChannel.postMessage({ type: 'PING_PROJECTOR' }); } catch {}
            pingTimeoutId = setTimeout(() => {
                pingTimeoutId = null;
                if (projectorIsOpen) markClosedLocally();
            }, 1200);
        }
    }

    if (dockChannel) {
        dockChannel.onmessage = (event) => {
            if (!event.data) return;
            if (event.data.type === 'PROJECTOR_STATUS') {
                if (pingTimeoutId) {
                    clearTimeout(pingTimeoutId);
                    pingTimeoutId = null;
                }
                projectorIsOpen = Boolean(event.data.open);
                if (!projectorIsOpen) {
                    navExternalWin = null;
                }
                window.dispatchEvent(new CustomEvent('himnario:projector-status', { detail: { open: projectorIsOpen } }));
                renderDock(currentLivePayload);
            } else if (event.data.type === 'SLIDE_STATE') {
                projectorIsOpen = projectorIsOpen || checkProjectorStorage();
                renderDock(event.data);
            } else if (event.data.type === 'CLEAR_SCREEN') {
                renderDock(null);
            } else if (event.data.type === 'EXTERNAL_FONT_SIZE') {
                renderDock(currentLivePayload);
            }
        };
    }

    window.addEventListener('storage', (event) => {
        if (event.key === PROJECTOR_OPEN_KEY) {
            projectorIsOpen = checkProjectorStorage();
            if (!projectorIsOpen && pingTimeoutId) {
                clearTimeout(pingTimeoutId);
                pingTimeoutId = null;
            }
            window.dispatchEvent(new CustomEvent('himnario:projector-status', { detail: { open: projectorIsOpen } }));
            renderDock(currentLivePayload);
        } else if (event.key === EXT_SONG_FONT_KEY || event.key === EXT_BIBLE_FONT_KEY) {
            renderDock(currentLivePayload);
        } else if (event.key === LIVE_STATE_KEY) {
            projectorIsOpen = checkProjectorStorage();
            if (!event.newValue) {
                renderDock(null);
                return;
            }
            try {
                renderDock(JSON.parse(event.newValue));
            } catch {
                renderDock(null);
            }
        }
    });

    window.addEventListener('himnario:live-state', (event) => {
        if (event.detail) {
            projectorIsOpen = projectorIsOpen || checkProjectorStorage();
            renderDock(event.detail);
        }
    });

    window.addEventListener('himnario:clear-screen', () => {
        renderDock(null);
    });

    window.addEventListener('focus', () => verifyProjectorAlive(true));
    window.addEventListener('pageshow', () => verifyProjectorAlive(true));
    document.addEventListener('visibilitychange', () => {
        if (document.visibilityState === 'visible') {
            verifyProjectorAlive(true);
        }
    });
    setInterval(() => {
        if (projectorIsOpen) verifyProjectorAlive(false);
    }, 4000);

    // Estado inicial: solo mostrar el dock si la pantalla externa realmente está abierta
    projectorIsOpen = checkProjectorStorage();
    try {
        const saved = localStorage.getItem(LIVE_STATE_KEY);
        if (saved) currentLivePayload = JSON.parse(saved);
    } catch {}
    renderDock(currentLivePayload);

    if (projectorIsOpen) {
        verifyProjectorAlive(true);
    } else {
        try { dockChannel?.postMessage({ type: 'PING_PROJECTOR' }); } catch {}
    }
})();
</script>
<?php endif; ?>

<script>
(() => {
    const THEME_KEY  = 'himnario_theme_u<?= (int) (\App\Core\Auth::id() ?? 0) ?>';
    const mediaQuery = window.matchMedia ? window.matchMedia('(prefers-color-scheme: dark)') : null;
    const iconEl     = document.getElementById('hmThemeIcon');
    const labelEl    = document.getElementById('hmThemeLabel');
    const options    = document.querySelectorAll('.hm-theme-option');

    const META = {
        light:  { icon: 'bi-sun-fill',        label: 'Tema: Claro' },
        dark:   { icon: 'bi-moon-stars-fill', label: 'Tema: Oscuro' },
        system: { icon: 'bi-circle-half',     label: 'Tema: Sistema' },
    };

    function getSavedMode() {
        try {
            const val = localStorage.getItem(THEME_KEY);
            if (val === 'light' || val === 'dark' || val === 'system') return val;
        } catch {}
        return 'system';
    }

    function applyTheme(mode, persist = false) {
        const safeMode = (mode === 'light' || mode === 'dark' || mode === 'system') ? mode : 'system';
        if (persist) {
            try { localStorage.setItem(THEME_KEY, safeMode); } catch {}
        }

        const resolved = safeMode === 'system'
            ? (mediaQuery && mediaQuery.matches ? 'dark' : 'light')
            : safeMode;

        document.documentElement.setAttribute('data-bs-theme', resolved);
        document.documentElement.dataset.themeMode = safeMode;

        const info = META[safeMode] || META.system;
        if (iconEl) iconEl.className = `bi ${info.icon}`;
        if (labelEl) labelEl.textContent = info.label;

        options.forEach(btn => {
            const isActive = btn.dataset.themeValue === safeMode;
            btn.classList.toggle('active', isActive);
            btn.querySelector('.hm-theme-check')?.classList.toggle('d-none', !isActive);
        });
    }

    options.forEach(btn => {
        btn.addEventListener('click', () => {
            applyTheme(btn.dataset.themeValue || 'system', true);
        });
    });

    if (mediaQuery && mediaQuery.addEventListener) {
        mediaQuery.addEventListener('change', () => {
            if (getSavedMode() === 'system') {
                applyTheme('system', false);
            }
        });
    }

    window.addEventListener('storage', (event) => {
        if (event.key === THEME_KEY) {
            applyTheme(getSavedMode(), false);
        }
    });

    applyTheme(getSavedMode(), false);

    document.getElementById('hmFooterScrollTop')?.addEventListener('click', () => {
        window.scrollTo({ top: 0, behavior: 'smooth' });
    });
})();
</script>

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
<script>
(() => {
    if (typeof bootstrap !== 'undefined' && typeof bootstrap.Tooltip === 'function') {
        document.querySelectorAll('[data-bs-toggle="tooltip"]').forEach((el) => {
            bootstrap.Tooltip.getOrCreateInstance(el);
        });
    }

    const toastContainer = document.getElementById('hmToastContainer');
    const TOAST_META = {
        success: { icon: 'bi-check-circle-fill',        cls: 'hm-toast-success', title: 'Listo' },
        danger:  { icon: 'bi-exclamation-triangle-fill', cls: 'hm-toast-danger',  title: 'Error' },
        error:   { icon: 'bi-exclamation-triangle-fill', cls: 'hm-toast-danger',  title: 'Error' },
        warning: { icon: 'bi-exclamation-circle-fill',  cls: 'hm-toast-warning', title: 'Atención' },
        info:    { icon: 'bi-info-circle-fill',         cls: 'hm-toast-info',    title: 'Información' },
    };

    window.hmToast = function (message, type = 'success', options = {}) {
        if (!toastContainer || !message) return null;
        const meta  = TOAST_META[type] || TOAST_META.info;
        const delay = typeof options.delay === 'number' ? options.delay : (type === 'danger' || type === 'error' ? 5500 : 4000);

        const toastEl = document.createElement('div');
        toastEl.className = `toast hm-toast ${meta.cls} border-0`;
        toastEl.setAttribute('role', 'status');
        toastEl.setAttribute('aria-live', 'polite');
        toastEl.setAttribute('aria-atomic', 'true');

        const bodyWrap = document.createElement('div');
        bodyWrap.className = 'd-flex align-items-center gap-2 p-3';

        const iconEl = document.createElement('i');
        iconEl.className = `bi ${meta.icon} hm-toast-icon flex-shrink-0`;

        const textEl = document.createElement('div');
        textEl.className = 'small fw-medium flex-grow-1 min-w-0';
        textEl.textContent = String(message);

        const closeBtn = document.createElement('button');
        closeBtn.type = 'button';
        closeBtn.className = 'btn-close ms-2 flex-shrink-0';
        closeBtn.setAttribute('data-bs-dismiss', 'toast');
        closeBtn.setAttribute('aria-label', 'Cerrar');

        bodyWrap.appendChild(iconEl);
        bodyWrap.appendChild(textEl);
        bodyWrap.appendChild(closeBtn);
        toastEl.appendChild(bodyWrap);
        toastContainer.appendChild(toastEl);

        toastEl.addEventListener('hidden.bs.toast', () => toastEl.remove());

        if (typeof bootstrap !== 'undefined' && bootstrap.Toast) {
            const inst = new bootstrap.Toast(toastEl, { autohide: true, delay });
            inst.show();
            return inst;
        }
        toastEl.classList.add('show');
        setTimeout(() => toastEl.remove(), delay);
        return null;
    };

    // Convertir alertas flash principales de página en notificaciones Toast
    document.querySelectorAll('main > .alert.alert-success, main > .alert.alert-danger').forEach(alertEl => {
        if (alertEl.classList.contains('d-none')) return;
        const msg = (alertEl.textContent || '').trim();
        if (!msg) return;
        const isError = alertEl.classList.contains('alert-danger');
        alertEl.classList.add('d-none');
        window.hmToast(msg, isError ? 'danger' : 'success');
    });

    // Modal global de confirmación (reemplaza confirm() del navegador)
    const confirmModalEl = document.getElementById('hmConfirmModal');
    const confirmTitleEl = document.getElementById('hmConfirmTitle');
    const confirmMsgEl   = document.getElementById('hmConfirmMessage');
    const confirmIconEl  = document.getElementById('hmConfirmIcon');
    const confirmWrapEl  = document.getElementById('hmConfirmIconWrap');
    const confirmOkBtn   = document.getElementById('hmConfirmOkBtn');
    const confirmCancel  = document.getElementById('hmConfirmCancelBtn');

    const CONFIRM_META = {
        danger:  { btn: 'btn-danger',  icon: 'bi-trash3',                  wrap: 'hm-confirm-icon-danger',  ok: 'Eliminar',   title: 'Confirmar eliminación' },
        warning: { btn: 'btn-warning', icon: 'bi-exclamation-triangle',    wrap: 'hm-confirm-icon-warning', ok: 'Continuar',  title: 'Confirmar acción' },
        success: { btn: 'btn-success', icon: 'bi-arrow-counterclockwise',  wrap: 'hm-confirm-icon-success', ok: 'Restablecer',title: 'Confirmar acción' },
        primary: { btn: 'btn-primary', icon: 'bi-check2-circle',           wrap: 'hm-confirm-icon-primary', ok: 'Guardar',    title: 'Confirmar guardado' },
    };

    window.hmConfirm = function (opts = {}) {
        const config = typeof opts === 'string' ? { message: opts } : (opts || {});
        const variant = CONFIRM_META[config.variant] ? config.variant : 'primary';
        const meta    = CONFIRM_META[variant];

        if (!confirmModalEl || typeof bootstrap === 'undefined' || !bootstrap.Modal) {
            return Promise.resolve(window.confirm(config.message || '¿Confirmas esta acción?'));
        }

        confirmTitleEl.textContent = config.title || meta.title;
        confirmMsgEl.textContent   = config.message || '¿Deseas continuar con esta acción?';
        confirmOkBtn.textContent   = config.confirmText || meta.ok;
        confirmCancel.textContent  = config.cancelText || 'Cancelar';
        confirmOkBtn.className     = `btn ${meta.btn} btn-sm px-4`;
        confirmWrapEl.className    = `hm-confirm-icon ${meta.wrap} mx-auto mb-3`;
        confirmIconEl.className    = `bi ${config.icon || meta.icon}`;

        return new Promise((resolve) => {
            let resolved = false;
            const modal = bootstrap.Modal.getOrCreateInstance(confirmModalEl);

            const cleanup = () => {
                confirmOkBtn.removeEventListener('click', onConfirm);
                confirmModalEl.removeEventListener('hidden.bs.modal', onHidden);
                confirmModalEl.removeEventListener('shown.bs.modal', onShown);
            };
            const onShown = () => {
                // Si hay otro modal abierto debajo, elevar el backdrop de este confirmador
                const backdrops = document.querySelectorAll('.modal-backdrop');
                if (backdrops.length > 1) {
                    backdrops[backdrops.length - 1].style.zIndex = '1080';
                }
                confirmOkBtn.focus();
            };
            const onConfirm = () => {
                resolved = true;
                cleanup();
                modal.hide();
                resolve(true);
            };
            const onHidden = () => {
                if (!resolved) {
                    cleanup();
                    resolve(false);
                }
            };

            confirmOkBtn.addEventListener('click', onConfirm);
            confirmModalEl.addEventListener('hidden.bs.modal', onHidden);
            confirmModalEl.addEventListener('shown.bs.modal', onShown);
            modal.show();
        });
    };

    // Interceptar botones submit con data-confirm (incluidos los que usan form="...")
    document.addEventListener('click', (e) => {
        const btn = e.target.closest('button[data-confirm], input[type="submit"][data-confirm]');
        if (!btn) return;
        if (btn.dataset.hmConfirmed === '1') {
            delete btn.dataset.hmConfirmed;
            return;
        }
        const form = btn.form || btn.closest('form');
        if (!form) return;

        e.preventDefault();
        e.stopPropagation();

        if (typeof form.reportValidity === 'function' && !form.reportValidity()) {
            return;
        }

        window.hmConfirm({
            title: btn.dataset.confirmTitle || '',
            message: btn.dataset.confirm || '',
            confirmText: btn.dataset.confirmOk || '',
            variant: btn.dataset.confirmVariant || 'danger',
        }).then((confirmed) => {
            if (!confirmed) return;
            btn.dataset.hmConfirmed = '1';
            form.dataset.hmConfirmed = '1';
            if (typeof form.requestSubmit === 'function') {
                form.requestSubmit(btn);
            } else {
                form.submit();
            }
        });
    }, true);

    // Interceptar formularios con data-confirm
    document.addEventListener('submit', (e) => {
        const form = e.target;
        if (!(form instanceof HTMLFormElement)) return;
        if (form.dataset.hmConfirmed === '1') {
            delete form.dataset.hmConfirmed;
            return;
        }
        if (!form.dataset.confirm) return;

        // Si el submitter tiene su propio data-confirm, ya fue manejado por el listener de click
        if (e.submitter && e.submitter.dataset && e.submitter.dataset.confirm) return;

        e.preventDefault();
        e.stopImmediatePropagation();

        if (typeof form.reportValidity === 'function' && !form.reportValidity()) {
            return;
        }

        const submitter = e.submitter || null;
        window.hmConfirm({
            title: form.dataset.confirmTitle || '',
            message: form.dataset.confirm || '',
            confirmText: form.dataset.confirmOk || '',
            variant: form.dataset.confirmVariant || 'primary',
        }).then((confirmed) => {
            if (!confirmed) return;
            form.dataset.hmConfirmed = '1';
            if (submitter && typeof form.requestSubmit === 'function') {
                form.requestSubmit(submitter);
            } else {
                form.submit();
            }
        });
    }, true);

    // Barra de progreso superior y skeleton de navegación
    const topProgressBar = document.getElementById('hmTopProgressBar');
    const pageSkeleton   = document.getElementById('hmPageSkeleton');
    let loaderActive     = false;
    let loaderProgress   = 0;
    let progressTimer    = null;
    let skeletonTimer    = null;

    function clearLoaderTimers() {
        if (progressTimer) {
            clearInterval(progressTimer);
            progressTimer = null;
        }
        if (skeletonTimer) {
            clearTimeout(skeletonTimer);
            skeletonTimer = null;
        }
    }

    function startLoader(showSkeleton = true) {
        clearLoaderTimers();
        loaderActive = true;
        loaderProgress = 18;
        if (topProgressBar) {
            topProgressBar.classList.add('is-active');
            topProgressBar.style.width = `${loaderProgress}%`;
        }
        progressTimer = setInterval(() => {
            if (!loaderActive) return;
            const step = loaderProgress < 55 ? 9 : (loaderProgress < 80 ? 4 : 1.5);
            loaderProgress = Math.min(90, loaderProgress + step);
            if (topProgressBar) {
                topProgressBar.style.width = `${loaderProgress}%`;
            }
        }, 260);

        if (showSkeleton && pageSkeleton) {
            skeletonTimer = setTimeout(() => {
                if (loaderActive) {
                    pageSkeleton.classList.remove('d-none');
                }
            }, 220);
        }
    }

    function doneLoader() {
        clearLoaderTimers();
        loaderActive = false;
        if (pageSkeleton) {
            pageSkeleton.classList.add('d-none');
        }
        if (topProgressBar) {
            topProgressBar.style.width = '100%';
            setTimeout(() => {
                if (!loaderActive) {
                    topProgressBar.classList.remove('is-active');
                    topProgressBar.style.width = '0%';
                }
            }, 220);
        }
    }

    function isDownloadPath(urlStr) {
        return /\/(reporte-ccli|backup\/download|export)\b/i.test(String(urlStr || ''));
    }

    window.hmLoader = { start: startLoader, done: doneLoader };

    document.addEventListener('click', (e) => {
        if (e.defaultPrevented || e.button !== 0 || e.metaKey || e.ctrlKey || e.shiftKey || e.altKey) return;
        const link = e.target.closest('a[href]');
        if (!link) return;
        if (link.dataset.noLoader === '1' || link.hasAttribute('download')) return;
        const target = (link.getAttribute('target') || '').trim();
        if (target !== '' && target !== '_self') return;
        const href = (link.getAttribute('href') || '').trim();
        if (!href || href.startsWith('#') || /^(mailto:|tel:|javascript:)/i.test(href)) return;
        if (isDownloadPath(href)) return;

        try {
            const dest = new URL(link.href, window.location.href);
            if (dest.origin !== window.location.origin) return;
            if (dest.pathname === window.location.pathname && dest.search === window.location.search && dest.hash) return;
        } catch {
            return;
        }
        startLoader(true);
    }, false);

    document.addEventListener('submit', (e) => {
        if (e.defaultPrevented) return;
        const form = e.target;
        if (!(form instanceof HTMLFormElement)) return;
        if (form.dataset.noLoader === '1') return;
        const target = (form.getAttribute('target') || '').trim();
        if (target !== '' && target !== '_self') return;
        if (isDownloadPath(form.getAttribute('action') || '')) return;
        startLoader(true);
    }, false);

    window.addEventListener('pageshow', () => {
        clearLoaderTimers();
        loaderActive = false;
        if (pageSkeleton) pageSkeleton.classList.add('d-none');
        if (topProgressBar) {
            topProgressBar.classList.remove('is-active');
            topProgressBar.style.width = '0%';
        }
    });
})();
</script>
</body>
</html>
