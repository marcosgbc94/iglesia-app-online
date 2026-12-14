<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\Logger;
use App\Repositories\LanguageRepository;
use App\Repositories\ParameterRepository;
use App\Repositories\SongRepository;
use App\Repositories\UserProfileRepository;
use App\Repositories\UserRepository;
use App\Services\BibleService;
use App\Services\ChurchService;
use App\Services\HostingStatusService;
use App\Services\KeyboardShortcutService;
use App\Services\ProjectorMediaService;
use App\Services\SongAudioService;
use App\Services\SongImportService;
use RuntimeException;
use Throwable;

final class SettingsController extends Controller
{
    public function index(): void
    {
        Auth::requireRole(['Administrador']);

        $paramRepo     = new ParameterRepository();
        $userRepo      = new UserRepository();
        $bibleService  = new BibleService();
        $churchService = new ChurchService();

        $isSuperAdmin          = Auth::isSuperAdmin();
        $isSuperPersonalScope  = Auth::isSuperPersonalScope();
        $activeChurchId        = Auth::activeChurchId();
        $churches              = $isSuperAdmin ? $churchService->listAll() : [];
        $selectedParamChurchId = $activeChurchId;
        $selectedParamScope    = $isSuperPersonalScope ? 'personal' : 'church';

        if ($isSuperAdmin && !$isSuperPersonalScope && $activeChurchId === null) {
            $rawRequested = trim((string) ($_GET['param_church_id'] ?? ''));
            if ($rawRequested === 'personal') {
                $selectedParamScope    = 'personal';
                $selectedParamChurchId = null;
            } elseif (!empty($churches)) {
                $requestedParamChurchId = (int) $rawRequested;
                $validChurchIds         = array_map(static fn(array $c): int => (int) ($c['id'] ?? 0), $churches);

                if ($requestedParamChurchId > 0 && in_array($requestedParamChurchId, $validChurchIds, true)) {
                    $selectedParamChurchId = $requestedParamChurchId;
                } else {
                    foreach ($churches as $ch) {
                        if ((int) ($ch['activo'] ?? 0) === 1) {
                            $selectedParamChurchId = (int) $ch['id'];
                            break;
                        }
                    }
                    if ($selectedParamChurchId === null) {
                        $selectedParamChurchId = (int) ($churches[0]['id'] ?? 0) ?: null;
                    }
                }
            } else {
                $selectedParamScope    = 'personal';
                $selectedParamChurchId = null;
            }
        }

        if ($selectedParamScope === 'personal') {
            $parameters = $paramRepo->findAllPersonal();
        } elseif ($selectedParamChurchId !== null) {
            $paramRepo->ensureDefaultsForChurch($selectedParamChurchId);
            $parameters = $paramRepo->findAll($selectedParamChurchId);
        } else {
            $parameters = [];
        }

        $users = $isSuperPersonalScope
            ? $userRepo->findAll(null, true)
            : $userRepo->findAll($activeChurchId);

        $scriptDir          = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? ''));
        $baseUrl            = ($scriptDir !== '/' && $scriptDir !== '.') ? rtrim($scriptDir, '/') : '';
        $screensaverOptions = ProjectorMediaService::listScreensavers(
            $baseUrl,
            $selectedParamScope === 'church' ? $selectedParamChurchId : null,
            $selectedParamScope === 'personal' ? Auth::personalOwnerId() : null
        );
        $superMediaScopeFilter = null;
        if ($activeChurchId !== null && $activeChurchId > 0) {
            $superMediaScopeFilter = 'iglesia_' . $activeChurchId;
        } elseif ($isSuperPersonalScope) {
            $superMediaScopeFilter = 'personal';
        }
        $allMediaForSuperAdmin = $isSuperAdmin
            ? ProjectorMediaService::listAllMediaForSuperAdmin($baseUrl, $superMediaScopeFilter)
            : null;

        $langRepo = $isSuperAdmin ? new LanguageRepository() : null;
        $songRepo = new SongRepository();

        $audioUsage            = null;
        $audioScopeMode        = 'church';
        $selectedAudioChurchId = $activeChurchId;
        $selectedAudioScope    = $isSuperPersonalScope ? 'personal' : 'church';

        if ($isSuperAdmin && !$isSuperPersonalScope && $activeChurchId === null) {
            $rawAudioScope = trim((string) ($_GET['audio_church_id'] ?? ''));
            if ($rawAudioScope === 'all') {
                $selectedAudioScope    = 'all';
                $selectedAudioChurchId = null;
                $audioScopeMode        = 'global';
                $audioSongs            = $songRepo->listSongsWithAudio(null, null, false, true);
            } elseif ($rawAudioScope === 'personal') {
                $selectedAudioScope    = 'personal';
                $selectedAudioChurchId = null;
                $audioScopeMode        = 'all_personal';
                $audioSongs            = $songRepo->listSongsWithAudio(null, null, true, false);
            } elseif (!empty($churches)) {
                $requestedAudioChurchId = (int) $rawAudioScope;
                $validChurchIds         = array_map(static fn(array $c): int => (int) ($c['id'] ?? 0), $churches);

                if ($requestedAudioChurchId > 0 && in_array($requestedAudioChurchId, $validChurchIds, true)) {
                    $selectedAudioChurchId = $requestedAudioChurchId;
                } else {
                    foreach ($churches as $ch) {
                        if ((int) ($ch['activo'] ?? 0) === 1) {
                            $selectedAudioChurchId = (int) $ch['id'];
                            break;
                        }
                    }
                    if ($selectedAudioChurchId === null) {
                        $selectedAudioChurchId = (int) ($churches[0]['id'] ?? 0) ?: null;
                    }
                }

                if ($selectedAudioChurchId !== null && $selectedAudioChurchId > 0) {
                    $selectedAudioScope = 'church';
                    $audioScopeMode     = 'church';
                    $audioSongs         = $songRepo->listSongsWithAudio($selectedAudioChurchId, null, false, false);
                    $audioUsage         = SongAudioService::getScopeUsage($selectedAudioChurchId, null);
                } else {
                    $selectedAudioScope = 'personal';
                    $audioScopeMode     = 'all_personal';
                    $audioSongs         = $songRepo->listSongsWithAudio(null, null, true, false);
                }
            } else {
                $selectedAudioScope    = 'personal';
                $selectedAudioChurchId = null;
                $audioScopeMode        = 'all_personal';
                $audioSongs            = $songRepo->listSongsWithAudio(null, null, true, false);
            }
        } elseif ($isSuperPersonalScope) {
            $audioScopeMode = 'all_personal';
            $audioSongs     = $songRepo->listSongsWithAudio(null, null, true, false);
        } elseif ($activeChurchId !== null && $activeChurchId > 0) {
            $audioScopeMode = 'church';
            $audioSongs     = $songRepo->listSongsWithAudio($activeChurchId, null, false, false);
            $audioUsage     = SongAudioService::getScopeUsage($activeChurchId, null);
        } else {
            $personalOwnerId = Auth::personalOwnerId();
            $audioScopeMode  = 'personal';
            $audioSongs      = $songRepo->listSongsWithAudio(null, $personalOwnerId, false, false);
            $audioUsage      = SongAudioService::getScopeUsage(null, $personalOwnerId);
        }

        $this->view('settings/index', [
            'title'                 => 'Configuraciones',
            'user'                  => Auth::user(),
            'isSuperAdmin'          => $isSuperAdmin,
            'isSuperPersonalScope'  => $isSuperPersonalScope,
            'activeChurchId'        => $activeChurchId,
            'selectedParamChurchId' => $selectedParamChurchId,
            'selectedParamScope'    => $selectedParamScope,
            'selectedAudioChurchId' => $selectedAudioChurchId,
            'selectedAudioScope'    => $selectedAudioScope,
            'parameters'            => $parameters,
            'screensaverOptions'    => $screensaverOptions,
            'allMediaForSuperAdmin' => $allMediaForSuperAdmin,
            'audioSongs'            => $audioSongs,
            'audioUsage'            => $audioUsage,
            'audioScopeMode'        => $audioScopeMode,
            'audioSystemEnabled'    => SongAudioService::isEnabled(),
            'users'                 => $users,
            'bibles'                => $bibleService->listBibles(),
            'adminBibles'           => $isSuperAdmin ? $bibleService->listBiblesForAdmin() : [],
            'languages'             => $langRepo !== null ? $langRepo->findAllActive() : [],
            'defaultLanguageId'     => $langRepo !== null ? $langRepo->getDefaultId() : null,
            'church'                 => $activeChurchId !== null ? $churchService->getChurch($activeChurchId) : null,
            'churches'               => $churches,
            'keyboardShortcutGroups' => $isSuperAdmin ? KeyboardShortcutService::getGrouped() : [],
            'hostingStatus'          => $isSuperAdmin ? HostingStatusService::collect() : null,
            'success'                => $this->pullFlash('flash_success'),
            'error'                  => $this->pullFlash('flash_error'),
        ]);
    }

    public function update(string $id): void
    {
        Auth::requireRole(['Administrador']);
        $paramId              = (int) $id;
        $scopeChurchId        = Auth::activeChurchId();
        $isSuperPersonalScope = Auth::isSuperPersonalScope();
        $rawReturn            = trim((string) ($_POST['param_church_id'] ?? ''));

        $redirectUrl = '/configuraciones';
        if ($scopeChurchId === null && !$isSuperPersonalScope) {
            if ($rawReturn === 'personal') {
                $redirectUrl = '/configuraciones?param_church_id=personal';
            } elseif (ctype_digit($rawReturn) && (int) $rawReturn > 0) {
                $redirectUrl = '/configuraciones?param_church_id=' . (int) $rawReturn;
            }
        }

        $repo  = new ParameterRepository();
        $param = $repo->findById($paramId, $scopeChurchId);

        if ($param === null) {
            $_SESSION['flash_error'] = 'Parámetro no encontrado.';
            $this->redirect($redirectUrl);
        }

        if ($scopeChurchId === null && !$isSuperPersonalScope && $rawReturn === '') {
            if (!empty($param['id_iglesia'])) {
                $redirectUrl = '/configuraciones?param_church_id=' . (int) $param['id_iglesia'];
            } else {
                $redirectUrl = '/configuraciones?param_church_id=personal';
            }
        }

        $clave = (string) $param['clave'];
        $valor = trim((string) ($_POST['valor'] ?? ''));

        if (in_array($clave, ParameterRepository::SUPER_ADMIN_ONLY_KEYS, true) && !Auth::isSuperAdmin()) {
            $_SESSION['flash_error'] = 'Solo el Super Administrador puede modificar los parámetros de límites y cuotas de archivos.';
            $this->redirect($redirectUrl);
        }

        if ($valor === '' && $clave !== 'CCLI_NUMERO') {
            $_SESSION['flash_error'] = "El valor del parámetro '{$clave}' no puede estar vacío.";
            $this->redirect($redirectUrl);
        }

        if ($clave === 'CCLI_NUMERO') {
            if ($valor !== '' && !preg_match('/^[A-Za-z0-9\-\s]{1,32}$/', $valor)) {
                $_SESSION['flash_error'] = 'El número de licencia CCLI solo puede contener letras, números, espacios o guiones (máx. 32 caracteres).';
                $this->redirect($redirectUrl);
            }
        } elseif ($clave === 'PROYECTOR_MOSTRAR_CREDITOS') {
            if (!in_array($valor, ['0', '1'], true)) {
                $_SESSION['flash_error'] = 'La opción de mostrar créditos en proyección debe ser 1 (Activado) o 0 (Desactivado).';
                $this->redirect($redirectUrl);
            }
        } elseif (str_contains($clave, 'COLOR')) {
            if (!preg_match('/^#[0-9a-fA-F]{6}$/', $valor)) {
                $_SESSION['flash_error'] = "El parámetro '{$clave}' debe ser un color hexadecimal válido (ej: #0f172a).";
                $this->redirect($redirectUrl);
            }
            $valor = strtolower($valor);
        } elseif ($clave === 'MAX_CARACTERES_LINEA') {
            if (!ctype_digit($valor) || (int) $valor < 0 || (int) $valor > 200) {
                $_SESSION['flash_error'] = 'El máximo de caracteres por línea debe ser un número entero entre 0 y 200.';
                $this->redirect($redirectUrl);
            }
        } elseif (in_array($clave, ['HIMNARIO_FONT_SIZE', 'PROYECTOR_FONT_SIZE', 'BIBLIA_FONT_SIZE'], true)) {
            if (!ctype_digit($valor) || (int) $valor < 20 || (int) $valor > 140) {
                $_SESSION['flash_error'] = 'El tamaño base de fuente debe estar entre 20 y 140 px.';
                $this->redirect($redirectUrl);
            }
        } elseif ($clave === 'HIMNARIO_MODO_DESBORDE') {
            $valor = strtolower($valor);
            if (!in_array($valor, ['ajustar', 'paginar', 'scroll'], true)) {
                $_SESSION['flash_error'] = 'El modo de desborde del himnario debe ser ajustar, paginar o scroll.';
                $this->redirect($redirectUrl);
            }
        } elseif ($clave === 'HIMNARIO_AJUSTE_LINEA') {
            if (!in_array($valor, ['0', '1'], true)) {
                $_SESSION['flash_error'] = 'El ajuste de línea del himnario debe ser 1 (Activado) o 0 (Desactivado).';
                $this->redirect($redirectUrl);
            }
        } elseif ($clave === 'BIBLIA_MODO_DESBORDE') {
            $valor = strtolower($valor);
            if (!in_array($valor, ['paginar', 'scroll'], true)) {
                $_SESSION['flash_error'] = 'El modo de desborde de la Biblia debe ser paginar o scroll.';
                $this->redirect($redirectUrl);
            }
        } elseif ($clave === 'BIBLIA_MAX_LECTURAS') {
            if (!ctype_digit($valor) || (int) $valor < 1 || (int) $valor > 50) {
                $_SESSION['flash_error'] = 'El máximo de lecturas de Biblia consecutivas debe estar entre 1 y 50.';
                $this->redirect($redirectUrl);
            }
        } elseif ($clave === 'AUDIO_SISTEMA_ACTIVO') {
            if (!in_array($valor, ['0', '1'], true)) {
                $_SESSION['flash_error'] = 'El estado del sistema de audios debe ser 1 (Activado) o 0 (Desactivado).';
                $this->redirect($redirectUrl);
            }
        } elseif ($clave === 'REGISTRO_PUBLICO_ACTIVO') {
            if (!in_array($valor, ['0', '1'], true)) {
                $_SESSION['flash_error'] = 'El estado del registro público debe ser 1 (Activado) o 0 (Desactivado).';
                $this->redirect($redirectUrl);
            }
        } elseif ($clave === 'TRASPASO_CANCIONES_ACTIVO') {
            if (!in_array($valor, ['0', '1'], true)) {
                $_SESSION['flash_error'] = 'El estado del traspaso de canciones debe ser 1 (Activado) o 0 (Desactivado).';
                $this->redirect($redirectUrl);
            }
        } elseif (in_array($clave, ['IGLESIA_MAX_ADMINISTRADORES', 'IGLESIA_MAX_EDITORES', 'IGLESIA_MAX_VISITANTES'], true)) {
            if (!ctype_digit($valor) || (int) $valor < 0 || (int) $valor > 500) {
                $_SESSION['flash_error'] = 'El límite de usuarios por rol debe ser un número entero entre 0 (sin límite) y 500.';
                $this->redirect($redirectUrl);
            }
        } elseif ($clave === 'AUDIO_MAX_MB') {
            if (!ctype_digit($valor) || (int) $valor < 1 || (int) $valor > 100) {
                $_SESSION['flash_error'] = 'El tamaño máximo por archivo de audio debe estar entre 1 y 100 MB.';
                $this->redirect($redirectUrl);
            }
        } elseif ($clave === 'AUDIO_CUOTA_MB') {
            if (!ctype_digit($valor) || (int) $valor < 5 || (int) $valor > 5000) {
                $_SESSION['flash_error'] = 'La cuota total de audios debe estar entre 5 y 5000 MB.';
                $this->redirect($redirectUrl);
            }
        } elseif ($clave === 'AUDIO_CUOTA_ARCHIVOS') {
            if (!ctype_digit($valor) || (int) $valor < 1 || (int) $valor > 1000) {
                $_SESSION['flash_error'] = 'La cantidad máxima de archivos de audio debe estar entre 1 y 1000.';
                $this->redirect($redirectUrl);
            }
        } elseif ($clave === 'MEDIA_IMAGEN_MAX_MB') {
            if (!ctype_digit($valor) || (int) $valor < 1 || (int) $valor > 50) {
                $_SESSION['flash_error'] = 'El tamaño máximo para imágenes de fondo y salvapantallas debe estar entre 1 y 50 MB.';
                $this->redirect($redirectUrl);
            }
        } elseif ($clave === 'MEDIA_VIDEO_MAX_MB') {
            if (!ctype_digit($valor) || (int) $valor < 1 || (int) $valor > 200) {
                $_SESSION['flash_error'] = 'El tamaño máximo para videos de fondo y salvapantallas debe estar entre 1 y 200 MB.';
                $this->redirect($redirectUrl);
            }
        } elseif ($clave === 'HOSTING_CUOTA_MB') {
            if (!ctype_digit($valor) || (int) $valor < 0 || (int) $valor > 10485760) {
                $_SESSION['flash_error'] = 'La capacidad del hosting debe ser un número entero entre 0 (automático) y 10485760 MB (10 TB).';
                $this->redirect($redirectUrl);
            }
        } elseif ($clave === 'PROYECTOR_SALVAPANTALLAS') {
            $valor = trim(str_replace('\\', '/', $valor));
            if (!ProjectorMediaService::isValidScreensaverValue($valor)) {
                $_SESSION['flash_error'] = 'El salvapantallas debe ser una imagen o video válido (JPG, PNG, WEBP, GIF, SVG, MP4 o WEBM).';
                $this->redirect($redirectUrl);
            }
        }

        $isGlobalInfraParam = in_array($clave, ['HOSTING_CUOTA_MB', 'AUDIO_SISTEMA_ACTIVO', 'REGISTRO_PUBLICO_ACTIVO', 'TRASPASO_CANCIONES_ACTIVO'], true);
        $applyAll = $isGlobalInfraParam || (Auth::isSuperAdmin()
            && $scopeChurchId === null
            && !$isSuperPersonalScope
            && (string) ($_POST['apply_all'] ?? '') === '1');

        try {
            if ($applyAll) {
                $updatedCount = $repo->updateValueForAllChurches(
                    $clave,
                    $valor,
                    (int) Auth::id(),
                    isset($param['descripcion']) ? (string) $param['descripcion'] : null
                );
                (new UserRepository())->incrementChanges((int) Auth::id());

                Logger::info('Parámetro actualizado para todas las iglesias y espacio personal', [
                    'clave'                 => $clave,
                    'valor'                 => $valor,
                    'iglesias_actualizadas' => $updatedCount,
                    'admin_id'              => Auth::id(),
                ]);

                $_SESSION['flash_success'] = "Parámetro '{$clave}' actualizado para todas las iglesias ({$updatedCount}) y el Espacio Personal.";
            } else {
                $repo->updateValue($paramId, $valor, (int) Auth::id(), $scopeChurchId);
                (new UserRepository())->incrementChanges((int) Auth::id());

                Logger::info('Parámetro actualizado', [
                    'id_parametro' => $paramId,
                    'clave'        => $clave,
                    'valor'        => $valor,
                    'admin_id'     => Auth::id(),
                ]);

                $_SESSION['flash_success'] = "Parámetro '{$clave}' actualizado correctamente.";
            }
        } catch (Throwable $e) {
            Logger::error('Error al actualizar parámetro', [
                'id_parametro' => $paramId,
                'error'        => $e->getMessage(),
            ]);
            $_SESSION['flash_error'] = 'No se pudo actualizar el parámetro.';
        }

        $this->redirect($redirectUrl);
    }

    public function updateHostingQuota(): void
    {
        Auth::requireSuperAdmin();

        $valor = trim((string) ($_POST['hosting_cuota_mb'] ?? ''));
        if ($valor === '' || !ctype_digit($valor) || (int) $valor < 0 || (int) $valor > 10485760) {
            $_SESSION['flash_error'] = 'La capacidad del hosting debe ser un número entero entre 0 (automático) y 10485760 MB (10 TB).';
            $this->redirect('/configuraciones#hmHostingStatusCard');
        }

        try {
            $repo = new ParameterRepository();
            $desc = ParameterRepository::DEFAULTS['HOSTING_CUOTA_MB'][1] ?? 'Capacidad total del hosting en MB';
            $repo->updateValueForAllChurches('HOSTING_CUOTA_MB', $valor, (int) Auth::id(), $desc);
            (new UserRepository())->incrementChanges((int) Auth::id());

            Logger::info('Super Admin actualizó cuota de hosting', [
                'clave'    => 'HOSTING_CUOTA_MB',
                'valor_mb' => (int) $valor,
                'admin_id' => Auth::id(),
            ]);

            $_SESSION['flash_success'] = (int) $valor === 0
                ? 'Cuota del hosting configurada en modo automático (detección del servidor).'
                : sprintf(
                    'Capacidad del hosting actualizada a %s MB (%s).',
                    number_format((int) $valor),
                    HostingStatusService::formatBytes((float) $valor * 1024 * 1024)
                );
        } catch (Throwable $e) {
            Logger::error('Error al actualizar cuota de hosting', ['error' => $e->getMessage()]);
            $_SESSION['flash_error'] = 'No se pudo actualizar la cuota del hosting.';
        }

        $this->redirect('/configuraciones#hmHostingStatusCard');
    }

    public function uploadScreensaver(): void
    {
        Auth::requireRole(['Administrador']);

        $scopeChurchId        = Auth::activeChurchId();
        $isSuperPersonalScope = Auth::isSuperPersonalScope();
        $rawTarget            = trim((string) ($_POST['param_church_id'] ?? ''));

        $targetChurchId = $scopeChurchId;
        $personalUserId = $scopeChurchId === null ? Auth::personalOwnerId() : null;
        $redirectUrl    = '/configuraciones';

        if (Auth::isSuperAdmin() && $scopeChurchId === null && !$isSuperPersonalScope) {
            if ($rawTarget === 'personal') {
                $targetChurchId = null;
                $personalUserId = null;
                $redirectUrl    = '/configuraciones?param_church_id=personal';
            } elseif (ctype_digit($rawTarget) && (int) $rawTarget > 0) {
                $targetChurchId = (int) $rawTarget;
                $personalUserId = null;
                $redirectUrl    = '/configuraciones?param_church_id=' . $targetChurchId;
            }
        }

        try {
            $scriptDir = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? ''));
            $baseUrl   = ($scriptDir !== '/' && $scriptDir !== '.') ? rtrim($scriptDir, '/') : '';

            $item = ProjectorMediaService::upload(
                ProjectorMediaService::CATEGORY_SCREENSAVERS,
                $_FILES['screensaver_file'] ?? [],
                $targetChurchId,
                $personalUserId,
                $baseUrl,
                Auth::isSuperAdmin()
            );

            (new ParameterRepository())->updateValueByKey(
                'PROYECTOR_SALVAPANTALLAS',
                $item['value'],
                (int) Auth::id(),
                $targetChurchId
            );
            (new UserRepository())->incrementChanges((int) Auth::id());

            Logger::info('Salvapantallas subido desde Configuración', [
                'value'      => $item['value'],
                'type'       => $item['type'],
                'id_iglesia' => $targetChurchId,
                'admin_id'   => Auth::id(),
            ]);

            $_SESSION['flash_success'] = 'Salvapantallas subido y activado correctamente.';
        } catch (RuntimeException $e) {
            $_SESSION['flash_error'] = $e->getMessage();
        } catch (Throwable $e) {
            Logger::error('Error al subir salvapantallas desde Configuración', ['error' => $e->getMessage()]);
            $_SESSION['flash_error'] = 'No se pudo subir el archivo de salvapantallas.';
        }

        $this->redirect($redirectUrl);
    }

    public function uploadGlobalMedia(): void
    {
        Auth::requireSuperAdmin();

        $files = $_FILES['media_files'] ?? [];
        if (empty($files) || empty($files['name'])) {
            $_SESSION['flash_error'] = 'Selecciona al menos una imagen o video para subir.';
            $this->redirect('/configuraciones');
        }

        $scriptDir = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? ''));
        $baseUrl   = ($scriptDir !== '/' && $scriptDir !== '.') ? rtrim($scriptDir, '/') : '';

        $entries = [];
        if (is_array($files['name'])) {
            $total = count($files['name']);
            for ($i = 0; $i < $total; $i++) {
                $entries[] = [
                    'name'     => $files['name'][$i] ?? '',
                    'type'     => $files['type'][$i] ?? '',
                    'tmp_name' => $files['tmp_name'][$i] ?? '',
                    'error'    => $files['error'][$i] ?? UPLOAD_ERR_NO_FILE,
                    'size'     => $files['size'][$i] ?? 0,
                ];
            }
        } else {
            $entries[] = $files;
        }

        $uploaded = 0;
        $errors   = [];
        foreach ($entries as $entry) {
            try {
                ProjectorMediaService::uploadGlobal($entry, $baseUrl);
                $uploaded++;
            } catch (RuntimeException $e) {
                $fname    = (string) ($entry['name'] ?? 'archivo');
                $errors[] = "{$fname}: " . $e->getMessage();
            } catch (Throwable $e) {
                Logger::error('Error subiendo medio global', ['error' => $e->getMessage()]);
                $errors[] = 'Error interno al subir un archivo.';
            }
        }

        if ($uploaded > 0) {
            (new UserRepository())->incrementChanges((int) Auth::id());
            Logger::info('Super Admin subió archivos globales de proyección', [
                'cantidad' => $uploaded,
                'admin_id' => Auth::id(),
            ]);
            $_SESSION['flash_success'] = $uploaded === 1
                ? 'Archivo por defecto subido correctamente (disponible para todas las iglesias y cuentas).'
                : "Se subieron {$uploaded} archivos por defecto correctamente.";
        }
        if (!empty($errors)) {
            $_SESSION['flash_error'] = implode(' | ', $errors);
        }

        $this->redirect('/configuraciones');
    }

    public function deleteAnyMedia(): void
    {
        Auth::requireSuperAdmin();

        $relPath        = trim((string) ($_POST['rel_path'] ?? ''));
        $activeChurchId = Auth::activeChurchId();
        $isPersonalView = Auth::isSuperPersonalScope();

        try {
            if ($activeChurchId !== null && $activeChurchId > 0) {
                $allowedPattern = '/^uploads\/(fondos|salvapantallas)\/iglesia_' . $activeChurchId . '\//';
                if (preg_match($allowedPattern, $relPath) !== 1) {
                    throw new RuntimeException('En vista por iglesia solo puedes eliminar archivos de la iglesia actual. Cambia a Vista Global para eliminar otros.');
                }
            } elseif ($isPersonalView) {
                if (preg_match('/^uploads\/(fondos|salvapantallas)\/personal_/', $relPath) !== 1) {
                    throw new RuntimeException('En vista personal solo puedes eliminar archivos de espacios personales. Cambia a Vista Global para eliminar otros.');
                }
            }

            $deleted = ProjectorMediaService::deleteAnyByRelPath($relPath);
            if (preg_match('/^uploads\/salvapantallas\/iglesia_(\d+)\//', $deleted, $m) === 1) {
                $targetChurchId = (int) $m[1];
                $paramRepo      = new ParameterRepository();
                $current        = trim((string) $paramRepo->getValue('PROYECTOR_SALVAPANTALLAS', 'salvapantallas.svg', $targetChurchId));
                if ($current === $deleted) {
                    $paramRepo->updateValueByKey('PROYECTOR_SALVAPANTALLAS', 'salvapantallas.svg', (int) Auth::id(), $targetChurchId);
                }
            }

            (new UserRepository())->incrementChanges((int) Auth::id());
            Logger::info('Super Admin eliminó archivo multimedia', [
                'rel_path' => $deleted,
                'admin_id' => Auth::id(),
            ]);
            $_SESSION['flash_success'] = 'Archivo eliminado correctamente.';
        } catch (RuntimeException $e) {
            $_SESSION['flash_error'] = $e->getMessage();
        } catch (Throwable $e) {
            Logger::error('Error eliminando archivo multimedia', ['error' => $e->getMessage()]);
            $_SESSION['flash_error'] = 'No se pudo eliminar el archivo.';
        }

        $this->redirect('/configuraciones');
    }

    public function deleteSongAudio(): void
    {
        Auth::requireRole(['Administrador']);

        $isSuperAdmin   = Auth::isSuperAdmin();
        if (!SongAudioService::isEnabled() && !$isSuperAdmin) {
            $_SESSION['flash_error'] = 'El sistema de audios está desactivado por el Super Administrador.';
            $this->redirect('/configuraciones');
        }
        $activeChurchId = Auth::activeChurchId();
        $isPersonalView = Auth::isSuperPersonalScope();
        $redirectUrl    = '/configuraciones#hmSongAudiosCard';

        if ($isSuperAdmin && $activeChurchId === null && !$isPersonalView) {
            $rawReturnAudio = trim((string) ($_POST['audio_church_id'] ?? ''));
            $rawReturnParam = trim((string) ($_POST['param_church_id'] ?? ''));
            $qs             = [];
            if ($rawReturnParam === 'personal' || (ctype_digit($rawReturnParam) && (int) $rawReturnParam > 0)) {
                $qs['param_church_id'] = $rawReturnParam;
            }
            if (in_array($rawReturnAudio, ['personal', 'all'], true) || (ctype_digit($rawReturnAudio) && (int) $rawReturnAudio > 0)) {
                $qs['audio_church_id'] = $rawReturnAudio;
            }
            if (!empty($qs)) {
                $redirectUrl = '/configuraciones?' . http_build_query($qs) . '#hmSongAudiosCard';
            }
        }

        $songId = (int) ($_POST['song_id'] ?? 0);
        if ($songId <= 0) {
            $_SESSION['flash_error'] = 'Canción inválida.';
            $this->redirect($redirectUrl);
        }

        $songRepo = new SongRepository();
        $song     = $songRepo->findByIdAnyScope($songId);
        if ($song === null || empty($song['audio_path'])) {
            $_SESSION['flash_error'] = 'No se encontró un audio asociado a esa canción.';
            $this->redirect($redirectUrl);
        }

        $songChurchId = $song['id_iglesia'] !== null ? (int) $song['id_iglesia'] : null;

        if ($isSuperAdmin) {
            if ($activeChurchId !== null && $activeChurchId > 0 && $songChurchId !== $activeChurchId) {
                $_SESSION['flash_error'] = 'En vista por iglesia solo puedes eliminar audios de la iglesia actual.';
                $this->redirect($redirectUrl);
            }
            if ($isPersonalView && $songChurchId !== null) {
                $_SESSION['flash_error'] = 'En vista personal solo puedes eliminar audios de espacios personales.';
                $this->redirect($redirectUrl);
            }
        } elseif ($activeChurchId !== null && $activeChurchId > 0) {
            if ($songChurchId !== $activeChurchId) {
                $_SESSION['flash_error'] = 'No tienes permiso para eliminar este audio.';
                $this->redirect($redirectUrl);
            }
        } else {
            if ($songChurchId !== null || (int) ($song['usuario_cre'] ?? 0) !== (int) Auth::id()) {
                $_SESSION['flash_error'] = 'No tienes permiso para eliminar este audio.';
                $this->redirect($redirectUrl);
            }
        }

        try {
            SongAudioService::deleteFile((string) $song['audio_path']);
            $songRepo->updateAudioMetadata($songId, null, null, null, (int) Auth::id());
            (new UserRepository())->incrementChanges((int) Auth::id());

            Logger::info('Audio de canción eliminado desde Configuración', [
                'id_cancion' => $songId,
                'codigo'     => $song['codigo'] ?? '',
                'audio_path' => $song['audio_path'],
                'admin_id'   => Auth::id(),
            ]);

            $_SESSION['flash_success'] = 'Audio eliminado correctamente.';
        } catch (Throwable $e) {
            Logger::error('Error al eliminar audio desde Configuración', [
                'id_cancion' => $songId,
                'error'      => $e->getMessage(),
            ]);
            $_SESSION['flash_error'] = 'No se pudo eliminar el audio.';
        }

        $this->redirect($redirectUrl);
    }

    public function importJs(): void
    {
        Auth::forbidSuperAdmin();
        Auth::requireRole(['Administrador']);

        $duplicateMode = (string) ($_POST['duplicate_mode'] ?? 'skip');
        $uploadedFile  = $_FILES['js_file'] ?? [];

        try {
            $churchId = Auth::resolveChurchIdForWrite((int) ($_POST['id_iglesia'] ?? 0));
            if ($churchId === null) {
                throw new RuntimeException('Debes seleccionar una iglesia destino para importar canciones.');
            }
            $service  = new SongImportService();
            $stats    = $service->importFromUploadedFile($uploadedFile, $duplicateMode, (int) Auth::id(), $churchId);

            $parts = [
                $stats['inserted'] . ' ' . ($stats['inserted'] === 1 ? 'insertada' : 'insertadas'),
                $stats['updated'] . ' ' . ($stats['updated'] === 1 ? 'actualizada' : 'actualizadas'),
                $stats['skipped'] . ' ' . ($stats['skipped'] === 1 ? 'omitida' : 'omitidas'),
            ];
            if (!empty($stats['recoded'])) {
                $parts[] = $stats['recoded'] . ' ' . ($stats['recoded'] === 1 ? 'recodificada por conflicto' : 'recodificadas por conflicto');
            }
            if ($stats['authors_created'] > 0) {
                $parts[] = $stats['authors_created'] . ' ' . ($stats['authors_created'] === 1 ? 'autor nuevo' : 'autores nuevos');
            }
            if ($stats['types_created'] > 0) {
                $parts[] = $stats['types_created'] . ' ' . ($stats['types_created'] === 1 ? 'tipo nuevo' : 'tipos nuevos');
            }

            $_SESSION['flash_success'] = 'Importación JS completada: ' . implode(', ', $parts) . '.';
        } catch (RuntimeException $e) {
            $_SESSION['flash_error'] = $e->getMessage();
        } catch (Throwable $e) {
            Logger::error('Error inesperado al importar archivo JS', [
                'admin_id' => Auth::id(),
                'error'    => $e->getMessage(),
            ]);
            $_SESSION['flash_error'] = 'Ocurrió un error al importar las canciones. No se guardaron cambios parciales.';
        }

        $this->redirect('/configuraciones');
    }

    public function userChanges(string $id): void
    {
        Auth::requireRole(['Administrador']);

        $userId        = (int) $id;
        $scopeChurchId = Auth::activeChurchId();
        $repo          = new UserRepository();
        $target        = $repo->findById($userId);

        header('Content-Type: application/json; charset=utf-8');

        if ($target === null) {
            http_response_code(404);
            echo json_encode(['ok' => false, 'error' => 'Usuario no encontrado.'], JSON_UNESCAPED_UNICODE);
            exit;
        }

        if (!Auth::isSuperAdmin() && ($scopeChurchId === null || !(new UserProfileRepository())->userBelongsToChurch($userId, $scopeChurchId))) {
            http_response_code(403);
            echo json_encode(['ok' => false, 'error' => 'Sin permiso para consultar este usuario.'], JSON_UNESCAPED_UNICODE);
            exit;
        }

        $changes  = $repo->findChangesByUser($userId, $scopeChurchId);
        $fullName = trim(($target['nombres'] ?? '') . ' ' . ($target['paterno'] ?? '') . ' ' . ($target['materno'] ?? ''));

        echo json_encode([
            'ok'      => true,
            'user'    => [
                'id'      => $userId,
                'usuario' => (string) ($target['usuario'] ?? ''),
                'nombre'  => $fullName !== '' ? $fullName : (string) ($target['usuario'] ?? ''),
            ],
            'total'   => count($changes),
            'changes' => $changes,
        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        exit;
    }

    public function saveKeyboardShortcuts(): void
    {
        Auth::requireSuperAdmin();

        $submitted = isset($_POST['shortcuts']) && is_array($_POST['shortcuts']) ? $_POST['shortcuts'] : [];
        $result    = KeyboardShortcutService::save($submitted);

        if (!empty($result['ok'])) {
            (new UserRepository())->incrementChanges((int) Auth::id());
            Logger::info('Super Admin actualizó controles por teclado', [
                'admin_id' => Auth::id(),
            ]);
            $_SESSION['flash_success'] = 'Controles por teclado guardados correctamente.';
        } else {
            $_SESSION['flash_error'] = (string) ($result['error'] ?? 'No se pudieron guardar los controles por teclado.');
        }

        $this->redirect('/configuraciones#hmKeyboardShortcutsCard');
    }

    public function resetKeyboardShortcuts(): void
    {
        Auth::requireSuperAdmin();

        if (KeyboardShortcutService::reset()) {
            (new UserRepository())->incrementChanges((int) Auth::id());
            Logger::info('Super Admin restableció controles por teclado a valores por defecto', [
                'admin_id' => Auth::id(),
            ]);
            $_SESSION['flash_success'] = 'Controles por teclado restablecidos a los valores predeterminados.';
        } else {
            $_SESSION['flash_error'] = 'No se pudieron restablecer los controles por teclado.';
        }

        $this->redirect('/configuraciones#hmKeyboardShortcutsCard');
    }

    public function createBible(): void
    {
        Auth::requireSuperAdmin();

        $code     = trim((string) ($_POST['codigo'] ?? ''));
        $name     = trim((string) ($_POST['nombre'] ?? ''));
        $idiomaId = (int) ($_POST['id_idioma'] ?? 0);
        $file     = isset($_FILES['archivo_json']) && is_array($_FILES['archivo_json']) ? $_FILES['archivo_json'] : [];

        try {
            $created = (new BibleService())->createBible($code, $name, $file, $idiomaId);
            (new UserRepository())->incrementChanges((int) Auth::id());
            Logger::info('Super Admin agregó una Biblia', [
                'admin_id'  => Auth::id(),
                'codigo'    => $created['codigo'],
                'nombre'    => $created['nombre'],
                'id_idioma' => $created['id_idioma'],
            ]);
            $_SESSION['flash_success'] = sprintf(
                'Biblia "%s" (%s) agregada correctamente (%d libros).',
                $created['nombre'],
                strtoupper($created['codigo']),
                (int) $created['books_count']
            );
        } catch (RuntimeException $e) {
            Logger::warning('No se pudo agregar Biblia', [
                'admin_id' => Auth::id(),
                'codigo'   => $code,
                'error'    => $e->getMessage(),
            ]);
            $_SESSION['flash_error'] = $e->getMessage();
        }

        $this->redirect('/configuraciones#hmBiblesAdminCard');
    }

    public function updateBible(string $id): void
    {
        Auth::requireSuperAdmin();

        $bibleId  = (int) $id;
        $code     = trim((string) ($_POST['codigo'] ?? ''));
        $name     = trim((string) ($_POST['nombre'] ?? ''));
        $idiomaId = (int) ($_POST['id_idioma'] ?? 0);
        $file     = isset($_FILES['archivo_json']) && is_array($_FILES['archivo_json']) ? $_FILES['archivo_json'] : null;

        try {
            $updated = (new BibleService())->updateBible($bibleId, $code, $name, $file, $idiomaId);
            (new UserRepository())->incrementChanges((int) Auth::id());
            Logger::info('Super Admin actualizó una Biblia', [
                'admin_id'  => Auth::id(),
                'bible_id'  => $bibleId,
                'codigo'    => $updated['codigo'],
                'id_idioma' => $updated['id_idioma'],
            ]);
            $_SESSION['flash_success'] = sprintf(
                'Biblia "%s" (%s) actualizada correctamente.',
                $updated['nombre'],
                strtoupper($updated['codigo'])
            );
        } catch (RuntimeException $e) {
            Logger::warning('No se pudo actualizar Biblia', [
                'admin_id' => Auth::id(),
                'bible_id' => $bibleId,
                'codigo'   => $code,
                'error'    => $e->getMessage(),
            ]);
            $_SESSION['flash_error'] = $e->getMessage();
        }

        $this->redirect('/configuraciones#hmBiblesAdminCard');
    }

    public function toggleBible(string $id): void
    {
        Auth::requireSuperAdmin();

        $bibleId = (int) $id;
        try {
            $res = (new BibleService())->toggleBibleActive($bibleId);
            (new UserRepository())->incrementChanges((int) Auth::id());
            Logger::info('Super Admin cambió estado de una Biblia', [
                'admin_id' => Auth::id(),
                'bible_id' => $bibleId,
                'activo'   => $res['activo'],
            ]);
            $_SESSION['flash_success'] = sprintf(
                'Biblia "%s" %s.',
                $res['nombre'],
                $res['activo'] ? 'activada' : 'desactivada'
            );
        } catch (RuntimeException $e) {
            $_SESSION['flash_error'] = $e->getMessage();
        }

        $this->redirect('/configuraciones#hmBiblesAdminCard');
    }

    public function deleteBible(string $id): void
    {
        Auth::requireSuperAdmin();

        $bibleId = (int) $id;
        try {
            $deleted = (new BibleService())->deleteBible($bibleId);
            (new UserRepository())->incrementChanges((int) Auth::id());
            Logger::info('Super Admin eliminó una Biblia', [
                'admin_id' => Auth::id(),
                'bible_id' => $bibleId,
                'codigo'   => $deleted['codigo'],
            ]);
            $_SESSION['flash_success'] = sprintf('Biblia "%s" eliminada correctamente.', $deleted['nombre']);
        } catch (RuntimeException $e) {
            $_SESSION['flash_error'] = $e->getMessage();
        }

        $this->redirect('/configuraciones#hmBiblesAdminCard');
    }

    private function pullFlash(string $key): ?string
    {
        $msg = $_SESSION[$key] ?? null;
        unset($_SESSION[$key]);
        return $msg;
    }
}
