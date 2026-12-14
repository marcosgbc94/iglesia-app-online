<?php
$scriptDir = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? ''));
$baseUrl   = ($scriptDir !== '/' && $scriptDir !== '.') ? rtrim($scriptDir, '/') : '';
$user      = \App\Core\Auth::user() ?? [];
$fullName  = trim(($user['nombres'] ?? '') . ' ' . ($user['paterno'] ?? '')) ?: ($user['usuario'] ?? 'Usuario');
$activeProfileId = \App\Core\Auth::activeProfileId();
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex, nofollow, noarchive">
    <title><?= htmlspecialchars($titulo ?? 'Seleccionar Perfil - Himnario', ENT_QUOTES, 'UTF-8') ?></title>
    <link rel="icon" type="image/x-icon" href="<?= htmlspecialchars($baseUrl . '/hymnal-icon.ico', ENT_QUOTES, 'UTF-8') ?>">
    <link rel="shortcut icon" type="image/x-icon" href="<?= htmlspecialchars($baseUrl . '/hymnal-icon.ico', ENT_QUOTES, 'UTF-8') ?>">
    <script>
        (() => {
            const key = 'himnario_theme_u<?= (int) (\App\Core\Auth::id() ?? 0) ?>';
            let pref = 'system';
            try { pref = localStorage.getItem(key) || localStorage.getItem('himnario_theme') || 'system'; } catch {}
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
<body class="hm-login-page">

<div class="card hm-login-card p-3 p-sm-4" style="max-width: 480px; width: 100%;">
    <div class="card-body">
        <div class="text-center mb-4">
            <div class="hm-login-logo">
                <img src="<?= htmlspecialchars($baseUrl . '/hymnal-32.png', ENT_QUOTES, 'UTF-8') ?>" alt="Himnario" width="32" height="32" style="object-fit: contain;">
            </div>
            <h1 class="h5 fw-bold mb-1">Hola, <?= htmlspecialchars($fullName, ENT_QUOTES, 'UTF-8') ?></h1>
            <p class="text-muted small mb-0">Elige el perfil con el que deseas trabajar</p>
        </div>

        <?php if (!empty($error)): ?>
            <div class="alert alert-danger py-2 small" role="alert">
                <?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?>
            </div>
        <?php endif; ?>

        <?php
        $globalProfiles   = [];
        $personalProfiles = [];
        $churchProfiles   = [];
        foreach ($profiles as $p) {
            $scope = strtoupper((string) ($p['rol_ambito'] ?? 'IGLESIA'));
            if ($scope === 'GLOBAL') {
                $globalProfiles[] = $p;
            } elseif ($scope === 'PERSONAL') {
                $personalProfiles[] = $p;
            } else {
                $churchProfiles[] = $p;
            }
        }

        $renderProfileItem = static function (array $profile) use ($baseUrl, $activeProfileId): void {
            $scope       = strtoupper((string) ($profile['rol_ambito'] ?? 'IGLESIA'));
            $isGlobal    = $scope === 'GLOBAL';
            $isPersonal  = $scope === 'PERSONAL';
            $isCurrent   = $activeProfileId !== null && (int) $profile['id'] === $activeProfileId;
            $roleLabel   = (string) ($profile['rol_nombre'] ?? 'Usuario');
            $churchLabel = $isGlobal
                ? 'Sistema Global'
                : ($isPersonal ? 'Mi Espacio Personal' : (string) ($profile['iglesia_nombre'] ?? 'Iglesia'));
            $badgeCls    = match ($roleLabel) {
                'Super Administrador' => 'text-bg-primary',
                'Personal'            => 'bg-success-subtle text-success-emphasis border border-success-subtle',
                'Administrador'       => 'bg-dark-subtle text-dark-emphasis border border-dark-subtle',
                'Editor'              => 'bg-info-subtle text-info-emphasis border border-info-subtle',
                default               => 'bg-secondary-subtle text-secondary-emphasis border border-secondary-subtle',
            };
            $iconWrapCls = $isGlobal
                ? 'bg-primary text-white'
                : ($isPersonal ? 'bg-success-subtle text-success' : 'bg-primary-subtle text-primary');
            $iconCls = $isGlobal
                ? 'bi-shield-lock-fill'
                : ($isPersonal ? 'bi-person-fill' : 'bi-buildings');
            $btnClasses = 'hm-profile-choice'
                . ($isGlobal ? ' hm-profile-choice-global' : '')
                . ($isCurrent ? ' is-current' : '');
            ?>
            <form action="<?= htmlspecialchars($baseUrl . '/select-profile', ENT_QUOTES, 'UTF-8') ?>" method="POST" class="m-0 w-100 min-w-0">
                <?= \App\Core\Csrf::field() ?>
                <input type="hidden" name="profile_id" value="<?= (int) $profile['id'] ?>">
                <button type="submit" class="<?= $btnClasses ?>">
                    <span class="d-flex align-items-center gap-3 flex-grow-1 min-w-0">
                        <span class="d-inline-flex align-items-center justify-content-center rounded-circle flex-shrink-0 <?= $iconWrapCls ?>" style="width: 40px; height: 40px;">
                            <i class="bi <?= $iconCls ?>"></i>
                        </span>
                        <span class="flex-grow-1 min-w-0">
                            <span class="d-block fw-semibold lh-sm text-break"><?= htmlspecialchars($churchLabel, ENT_QUOTES, 'UTF-8') ?></span>
                            <span class="d-flex flex-wrap align-items-center gap-2 mt-1">
                                <span class="badge rounded-pill <?= $badgeCls ?>"><?= htmlspecialchars($roleLabel, ENT_QUOTES, 'UTF-8') ?></span>
                                <?php if ($isCurrent): ?>
                                    <span class="small text-primary fw-semibold">Actual</span>
                                <?php endif; ?>
                            </span>
                        </span>
                    </span>
                    <i class="bi bi-chevron-right hm-profile-chevron flex-shrink-0"></i>
                </button>
            </form>
            <?php
        };
        ?>

        <?php if (!empty($globalProfiles)): ?>
            <div class="mb-3">
                <div class="hm-profile-section-label">Administración del sistema</div>
                <div class="d-flex flex-column gap-2">
                    <?php foreach ($globalProfiles as $profile): ?>
                        <?php $renderProfileItem($profile); ?>
                    <?php endforeach; ?>
                </div>
            </div>
        <?php endif; ?>

        <?php if (!empty($personalProfiles)): ?>
            <div class="<?= !empty($globalProfiles) ? 'pt-3 border-top' : '' ?> <?= !empty($churchProfiles) ? 'mb-3' : '' ?>">
                <?php if (!empty($globalProfiles) || !empty($churchProfiles)): ?>
                    <div class="hm-profile-section-label">Espacio personal</div>
                <?php endif; ?>
                <div class="d-flex flex-column gap-2">
                    <?php foreach ($personalProfiles as $profile): ?>
                        <?php $renderProfileItem($profile); ?>
                    <?php endforeach; ?>
                </div>
            </div>
        <?php endif; ?>

        <?php if (!empty($churchProfiles)): ?>
            <div class="<?= (!empty($globalProfiles) || !empty($personalProfiles)) ? 'pt-3 border-top' : '' ?>">
                <?php if (!empty($globalProfiles) || !empty($personalProfiles)): ?>
                    <div class="hm-profile-section-label">Perfiles por iglesia</div>
                <?php endif; ?>
                <div class="d-flex flex-column gap-2">
                    <?php foreach ($churchProfiles as $profile): ?>
                        <?php $renderProfileItem($profile); ?>
                    <?php endforeach; ?>
                </div>
            </div>
        <?php endif; ?>

        <div class="d-flex justify-content-between align-items-center mt-4">
            <?php if ($activeProfileId !== null): ?>
                <a href="<?= htmlspecialchars($baseUrl . '/songs', ENT_QUOTES, 'UTF-8') ?>" class="btn btn-link btn-sm text-decoration-none px-0">
                    <i class="bi bi-arrow-left me-1"></i>Volver
                </a>
            <?php else: ?>
                <span></span>
            <?php endif; ?>
            <form action="<?= htmlspecialchars($baseUrl . '/logout', ENT_QUOTES, 'UTF-8') ?>" method="POST" class="m-0">
                <?= \App\Core\Csrf::field() ?>
                <button type="submit" class="btn btn-outline-secondary btn-sm">
                    <i class="bi bi-box-arrow-right me-1"></i>Cerrar sesión
                </button>
            </form>
        </div>
    </div>
</div>

</body>
</html>
