<?php
$scriptDir = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? ''));
$baseUrl   = ($scriptDir !== '/' && $scriptDir !== '.') ? rtrim($scriptDir, '/') : '';
$old       = is_array($old ?? null) ? $old : [];
$tipoCuenta = ($old['tipo_cuenta'] ?? 'iglesia') === 'personal' ? 'personal' : 'iglesia';
$termsVersion = $termsVersion ?? \App\Controllers\AuthController::TERMS_VERSION;
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex, nofollow, noarchive">
    <title><?= htmlspecialchars($titulo ?? 'Crear Cuenta - Himnario', ENT_QUOTES, 'UTF-8') ?></title>
    <link rel="icon" type="image/x-icon" href="<?= htmlspecialchars($baseUrl . '/hymnal-icon.ico', ENT_QUOTES, 'UTF-8') ?>">
    <link rel="shortcut icon" type="image/x-icon" href="<?= htmlspecialchars($baseUrl . '/hymnal-icon.ico', ENT_QUOTES, 'UTF-8') ?>">
    <script>
        (() => {
            const key = 'himnario_theme';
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
<body class="hm-login-page py-4">

<div class="card hm-register-card p-3 p-sm-4">
    <div class="card-body">
        <div class="text-center mb-4">
            <div class="hm-login-logo">
                <img src="<?= htmlspecialchars($baseUrl . '/hymnal-32.png', ENT_QUOTES, 'UTF-8') ?>" alt="Himnario" width="32" height="32" style="object-fit: contain;">
            </div>
            <h1 class="h4 fw-bold text-dark mb-1">Crear cuenta en Himnario</h1>
            <p class="text-muted small mb-0">
                Registra tu iglesia o crea un espacio personal vacío listo para tu repertorio
            </p>
        </div>

        <?php if (!empty($error)): ?>
            <div class="alert alert-danger py-2 small d-flex align-items-start gap-2" role="alert">
                <i class="bi bi-exclamation-triangle-fill flex-shrink-0 mt-1"></i>
                <span><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></span>
            </div>
        <?php endif; ?>

        <form id="hmRegisterForm" action="<?= htmlspecialchars($baseUrl . '/register', ENT_QUOTES, 'UTF-8') ?>" method="POST" autocomplete="off" novalidate>
            <?= \App\Core\Csrf::field() ?>

            <!-- Paso 1: Tipo de cuenta -->
            <div class="mb-4">
                <div class="hm-form-section-title">
                    <i class="bi bi-grid"></i>
                    <span>1. Elige el tipo de espacio</span>
                </div>
                <div class="hm-account-type-grid" role="radiogroup" aria-label="Tipo de cuenta">
                    <label class="hm-account-type-card <?= $tipoCuenta === 'iglesia' ? 'is-selected' : '' ?>" for="tipo_iglesia">
                        <input type="radio" class="visually-hidden" name="tipo_cuenta" id="tipo_iglesia" value="iglesia" <?= $tipoCuenta === 'iglesia' ? 'checked' : '' ?>>
                        <span class="hm-account-type-icon is-church" aria-hidden="true">
                            <i class="bi bi-buildings"></i>
                        </span>
                        <span class="hm-account-type-body">
                            <span class="hm-account-type-title">Iglesia o Ministerio</span>
                            <span class="hm-account-type-desc">Espacio independiente para tu congregación con gestión de equipo y repertorio.</span>
                        </span>
                        <i class="bi bi-check-circle-fill hm-account-type-check" aria-hidden="true"></i>
                    </label>

                    <label class="hm-account-type-card <?= $tipoCuenta === 'personal' ? 'is-selected' : '' ?>" for="tipo_personal">
                        <input type="radio" class="visually-hidden" name="tipo_cuenta" id="tipo_personal" value="personal" <?= $tipoCuenta === 'personal' ? 'checked' : '' ?>>
                        <span class="hm-account-type-icon is-personal" aria-hidden="true">
                            <i class="bi bi-person-badge"></i>
                        </span>
                        <span class="hm-account-type-body">
                            <span class="hm-account-type-title">Persona individual</span>
                            <span class="hm-account-type-desc">Espacio personal privado para organizar y proyectar tus propias canciones.</span>
                        </span>
                        <i class="bi bi-check-circle-fill hm-account-type-check" aria-hidden="true"></i>
                    </label>
                </div>
            </div>

            <!-- Paso 2: Datos de la iglesia (solo si tipo_cuenta === iglesia) -->
            <div id="hmChurchFieldsSection" class="mb-4 <?= $tipoCuenta === 'personal' ? 'd-none' : '' ?>">
                <div class="hm-form-section-title">
                    <i class="bi bi-buildings"></i>
                    <span>2. Datos de la iglesia</span>
                </div>
                <div class="row g-3">
                    <div class="col-12">
                        <label for="iglesia_nombre" class="form-label small fw-semibold">Nombre de la iglesia *</label>
                        <input
                            type="text"
                            class="form-control"
                            id="iglesia_nombre"
                            name="iglesia_nombre"
                            maxlength="160"
                            placeholder="Ej: Iglesia Cristiana Central"
                            value="<?= htmlspecialchars((string) ($old['iglesia_nombre'] ?? ''), ENT_QUOTES, 'UTF-8') ?>"
                            <?= $tipoCuenta === 'iglesia' ? 'required' : '' ?>
                        >
                    </div>
                    <div class="col-sm-6">
                        <label for="iglesia_pastor" class="form-label small fw-semibold">Pastor o responsable <span class="text-muted fw-normal">(opcional)</span></label>
                        <input
                            type="text"
                            class="form-control"
                            id="iglesia_pastor"
                            name="iglesia_pastor"
                            maxlength="160"
                            placeholder="Ej: Pr. Juan Pérez"
                            value="<?= htmlspecialchars((string) ($old['iglesia_pastor'] ?? ''), ENT_QUOTES, 'UTF-8') ?>"
                        >
                    </div>
                    <div class="col-sm-6">
                        <label for="iglesia_direccion" class="form-label small fw-semibold">Ciudad o dirección <span class="text-muted fw-normal">(opcional)</span></label>
                        <input
                            type="text"
                            class="form-control"
                            id="iglesia_direccion"
                            name="iglesia_direccion"
                            maxlength="200"
                            placeholder="Ej: Coquimbo, Chile"
                            value="<?= htmlspecialchars((string) ($old['iglesia_direccion'] ?? ''), ENT_QUOTES, 'UTF-8') ?>"
                        >
                    </div>
                </div>
            </div>

            <!-- Paso 3: Datos del usuario -->
            <div class="mb-4">
                <div class="hm-form-section-title">
                    <i class="bi bi-person-vcard"></i>
                    <span id="hmUserSectionTitle"><?= $tipoCuenta === 'iglesia' ? '3. Datos del administrador' : '2. Tus datos de acceso' ?></span>
                </div>
                <div class="row g-3">
                    <div class="col-sm-6">
                        <label for="nombres" class="form-label small fw-semibold">Nombres *</label>
                        <input
                            type="text"
                            class="form-control"
                            id="nombres"
                            name="nombres"
                            required
                            maxlength="128"
                            value="<?= htmlspecialchars((string) ($old['nombres'] ?? ''), ENT_QUOTES, 'UTF-8') ?>"
                        >
                    </div>
                    <div class="col-sm-6">
                        <label for="paterno" class="form-label small fw-semibold">Apellido paterno *</label>
                        <input
                            type="text"
                            class="form-control"
                            id="paterno"
                            name="paterno"
                            required
                            maxlength="128"
                            value="<?= htmlspecialchars((string) ($old['paterno'] ?? ''), ENT_QUOTES, 'UTF-8') ?>"
                        >
                    </div>
                    <div class="col-sm-6">
                        <label for="materno" class="form-label small fw-semibold">Apellido materno <span class="text-muted fw-normal">(opcional)</span></label>
                        <input
                            type="text"
                            class="form-control"
                            id="materno"
                            name="materno"
                            maxlength="128"
                            value="<?= htmlspecialchars((string) ($old['materno'] ?? ''), ENT_QUOTES, 'UTF-8') ?>"
                        >
                    </div>
                    <div class="col-sm-6">
                        <label for="usuario" class="form-label small fw-semibold">Nombre de usuario *</label>
                        <input
                            type="text"
                            class="form-control"
                            id="usuario"
                            name="usuario"
                            required
                            minlength="3"
                            maxlength="32"
                            pattern="[A-Za-z0-9._-]+"
                            placeholder="Ej: jperez"
                            value="<?= htmlspecialchars((string) ($old['usuario'] ?? ''), ENT_QUOTES, 'UTF-8') ?>"
                        >
                        <div class="form-text" style="font-size: 0.72rem;">3 a 32 caracteres: letras, números, punto, guion o _.</div>
                    </div>
                    <div class="col-sm-6">
                        <label for="clave" class="form-label small fw-semibold">Contraseña *</label>
                        <div class="input-group">
                            <input
                                type="password"
                                class="form-control"
                                id="clave"
                                name="clave"
                                required
                                minlength="8"
                                autocomplete="new-password"
                            >
                            <button type="button" class="btn btn-outline-secondary hm-toggle-pass" data-target="clave" aria-label="Mostrar u ocultar contraseña" title="Mostrar u ocultar contraseña">
                                <i class="bi bi-eye"></i>
                            </button>
                        </div>
                        <div class="form-text" style="font-size: 0.72rem;">Mínimo 8 caracteres.</div>
                    </div>
                    <div class="col-sm-6">
                        <label for="clave_confirm" class="form-label small fw-semibold">Confirmar contraseña *</label>
                        <div class="input-group">
                            <input
                                type="password"
                                class="form-control"
                                id="clave_confirm"
                                name="clave_confirm"
                                required
                                minlength="8"
                                autocomplete="new-password"
                            >
                            <button type="button" class="btn btn-outline-secondary hm-toggle-pass" data-target="clave_confirm" aria-label="Mostrar u ocultar confirmación" title="Mostrar u ocultar confirmación">
                                <i class="bi bi-eye"></i>
                            </button>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Paso 4: Términos y responsabilidad legal -->
            <div class="mb-4">
                <div class="hm-form-section-title">
                    <i class="bi bi-shield-check"></i>
                    <span id="hmTermsSectionTitle"><?= $tipoCuenta === 'iglesia' ? '4. Términos y responsabilidad legal' : '3. Términos y responsabilidad legal' ?></span>
                </div>
                <div class="hm-terms-check-box">
                    <div class="form-check mb-2">
                        <input
                            class="form-check-input"
                            type="checkbox"
                            id="aceptar_terminos"
                            name="aceptar_terminos"
                            value="1"
                            required
                            <?= !empty($old['aceptar_terminos']) ? 'checked' : '' ?>
                        >
                        <label class="form-check-label small" for="aceptar_terminos">
                            He leído y acepto los <strong>Términos de Uso y la Política de Derechos de Autor (v<?= htmlspecialchars((string) $termsVersion, ENT_QUOTES, 'UTF-8') ?>)</strong>. Declaro comprender que Himnario es una herramienta técnica vacía y que <span id="hmTermsSubjectText"><?= $tipoCuenta === 'iglesia' ? 'mi iglesia y yo somos responsables' : 'soy responsable' ?></span> de contar con las licencias o permisos vigentes (como CCLI u otros) para todas las letras, traducciones y materiales que cargue, copie o proyecte.
                        </label>
                    </div>
                    <div class="d-flex flex-wrap align-items-center gap-3 ps-4 pt-1">
                        <button type="button" class="btn btn-link btn-sm p-0 text-decoration-none fw-semibold" style="font-size: 0.78rem;" data-bs-toggle="modal" data-bs-target="#hmUsagePolicyModal">
                            <i class="bi bi-file-earmark-text me-1"></i>Leer términos completos aquí
                        </button>
                        <a href="<?= htmlspecialchars($baseUrl . '/terminos', ENT_QUOTES, 'UTF-8') ?>" target="_blank" rel="noopener" class="small text-muted text-decoration-none" style="font-size: 0.76rem;">
                            <i class="bi bi-box-arrow-up-right me-1"></i>Abrir en pestaña nueva
                        </a>
                    </div>
                </div>
            </div>

            <div id="hmClientValidationAlert" class="alert alert-danger py-2 small d-none mb-3" role="alert"></div>

            <div class="d-grid">
                <button type="submit" id="hmRegisterSubmitBtn" class="btn btn-primary py-2">
                    <i class="bi bi-check2-circle me-1"></i>
                    <span id="hmRegisterSubmitLabel"><?= $tipoCuenta === 'iglesia' ? 'Registrar iglesia y comenzar' : 'Crear mi espacio personal' ?></span>
                </button>
            </div>
        </form>

        <div class="text-center mt-4 pt-3 border-top">
            <p class="text-muted small mb-0">
                ¿Ya tienes una cuenta?
                <a href="<?= htmlspecialchars($baseUrl . '/login', ENT_QUOTES, 'UTF-8') ?>" class="text-decoration-none fw-semibold">Iniciar sesión</a>
            </p>
        </div>
    </div>
</div>

<div class="modal fade" id="hmUsagePolicyModal" tabindex="-1" aria-labelledby="hmUsagePolicyModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content border-0 shadow-lg rounded-4">
            <div class="modal-header border-bottom-0 pb-2 pt-3 px-4">
                <div class="d-flex align-items-center gap-2">
                    <span class="d-inline-flex align-items-center justify-content-center rounded-3 bg-primary-subtle text-primary" style="width: 34px; height: 34px;">
                        <i class="bi bi-shield-check"></i>
                    </span>
                    <div>
                        <h5 class="modal-title h6 fw-bold mb-0" id="hmUsagePolicyModalLabel">Términos de Uso y Derechos de Autor</h5>
                        <div class="text-muted" style="font-size: 0.74rem;">Condiciones legales para iglesias y espacios personales</div>
                    </div>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>
            <div class="modal-body pt-2 pb-3 px-4 small">
                <?php require dirname(__DIR__) . '/legal/terms_content.php'; ?>
            </div>
            <div class="modal-footer border-top-0 pt-0 pb-3 px-4 d-flex justify-content-between align-items-center">
                <a href="<?= htmlspecialchars($baseUrl . '/terminos', ENT_QUOTES, 'UTF-8') ?>" target="_blank" rel="noopener" class="btn btn-outline-secondary btn-sm">
                    <i class="bi bi-box-arrow-up-right me-1"></i>Ver página completa
                </a>
                <button type="button" class="btn btn-primary btn-sm px-3" data-bs-dismiss="modal">Entendido</button>
            </div>
        </div>
    </div>
</div>

<script src="<?= htmlspecialchars($baseUrl . '/assets/js/bootstrap.bundle.min.js', ENT_QUOTES, 'UTF-8') ?>"></script>
<script>
(() => {
    const form              = document.getElementById('hmRegisterForm');
    const radios            = Array.from(document.querySelectorAll('input[name="tipo_cuenta"]'));
    const churchSection     = document.getElementById('hmChurchFieldsSection');
    const churchNameInput   = document.getElementById('iglesia_nombre');
    const userSectionTitle  = document.getElementById('hmUserSectionTitle');
    const termsSectionTitle = document.getElementById('hmTermsSectionTitle');
    const termsSubjectText  = document.getElementById('hmTermsSubjectText');
    const submitLabel       = document.getElementById('hmRegisterSubmitLabel');
    const clientAlert       = document.getElementById('hmClientValidationAlert');
    const passInput         = document.getElementById('clave');
    const confirmInput      = document.getElementById('clave_confirm');
    const termsCheckbox     = document.getElementById('aceptar_terminos');

    function syncAccountTypeUI() {
        const selected = radios.find(r => r.checked)?.value === 'personal' ? 'personal' : 'iglesia';
        const isChurch = selected === 'iglesia';

        radios.forEach(r => {
            r.closest('.hm-account-type-card')?.classList.toggle('is-selected', r.checked);
        });

        churchSection?.classList.toggle('d-none', !isChurch);
        if (churchNameInput) {
            churchNameInput.required = isChurch;
        }
        if (userSectionTitle) {
            userSectionTitle.textContent = isChurch ? '3. Datos del administrador' : '2. Tus datos de acceso';
        }
        if (termsSectionTitle) {
            termsSectionTitle.textContent = isChurch ? '4. Términos y responsabilidad legal' : '3. Términos y responsabilidad legal';
        }
        if (termsSubjectText) {
            termsSubjectText.textContent = isChurch ? 'mi iglesia y yo somos responsables' : 'soy responsable';
        }
        if (submitLabel) {
            submitLabel.textContent = isChurch ? 'Registrar iglesia y comenzar' : 'Crear mi espacio personal';
        }
    }

    radios.forEach(r => r.addEventListener('change', syncAccountTypeUI));
    syncAccountTypeUI();

    document.querySelectorAll('.hm-toggle-pass').forEach(btn => {
        btn.addEventListener('click', () => {
            const target = document.getElementById(btn.dataset.target || '');
            if (!target) return;
            const show = target.type === 'password';
            target.type = show ? 'text' : 'password';
            const icon = btn.querySelector('i');
            if (icon) icon.className = show ? 'bi bi-eye-slash' : 'bi bi-eye';
        });
    });

    function showClientError(msg) {
        if (!clientAlert) return;
        clientAlert.textContent = msg;
        clientAlert.classList.remove('d-none');
        clientAlert.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
    }

    form?.addEventListener('submit', (e) => {
        clientAlert?.classList.add('d-none');

        const selected = radios.find(r => r.checked)?.value === 'personal' ? 'personal' : 'iglesia';
        if (selected === 'iglesia' && churchNameInput && churchNameInput.value.trim().length < 2) {
            e.preventDefault();
            showClientError('Debes ingresar el nombre de la iglesia (mínimo 2 caracteres).');
            churchNameInput.focus();
            return;
        }

        if (!form.checkValidity()) {
            e.preventDefault();
            form.reportValidity();
            return;
        }

        if (passInput && confirmInput && passInput.value !== confirmInput.value) {
            e.preventDefault();
            showClientError('Las contraseñas no coinciden. Verifica ambos campos.');
            confirmInput.focus();
            return;
        }

        if (termsCheckbox && !termsCheckbox.checked) {
            e.preventDefault();
            showClientError('Debes aceptar los Términos de Uso y la Política de Derechos de Autor para continuar.');
            termsCheckbox.focus();
        }
    });
})();
</script>
</body>
</html>
