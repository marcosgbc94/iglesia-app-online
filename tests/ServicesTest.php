<?php

declare(strict_types=1);

use App\Services\HostingStatusService;
use App\Services\ProjectorMediaService;
use App\Services\SongAudioService;
use App\Services\SongService;

return static function (TestRunner $t): void {
    $t->suite('Services: Validaciones y Seguridad');

    $t->test('SongService::normalizeVideoUrl bloquea protocolos peligrosos', static function (TestRunner $t): void {
        $t->assertSame('https://youtu.be/abc123', SongService::normalizeVideoUrl('  https://youtu.be/abc123  '));
        $t->assertSame(null, SongService::normalizeVideoUrl('   '));
        $t->assertSame(null, SongService::normalizeVideoUrl('javascript:alert(1)', false));
        $t->assertThrows(RuntimeException::class, static function (): void {
            SongService::normalizeVideoUrl('javascript:alert(1)', true);
        });
        $t->assertThrows(RuntimeException::class, static function (): void {
            SongService::normalizeVideoUrl('data:text/html,<script>alert(1)</script>', true);
        });
    });

    $t->test('HostingStatusService parsea límites ini PHP y formatea bytes', static function (TestRunner $t): void {
        $t->assertSame(2 * 1024 * 1024, HostingStatusService::parseIniBytes('2M'));
        $t->assertSame(32 * 1024 * 1024, HostingStatusService::parseIniBytes('32MB'));
        $t->assertSame(1024 * 1024 * 1024, HostingStatusService::parseIniBytes('1G'));
        $t->assertSame(0, HostingStatusService::parseIniBytes('-1'));
        $t->assertSame('1.0 MB', HostingStatusService::formatBytes(1024 * 1024));
        $t->assertSame('512 B', HostingStatusService::formatBytes(512));
    });

    $t->test('ProjectorMediaService valida salvapantallas y bloquea path traversal', static function (TestRunner $t): void {
        $t->assertTrue(ProjectorMediaService::isValidScreensaverValue('salvapantallas.svg'));
        $t->assertTrue(ProjectorMediaService::isValidScreensaverValue('uploads/salvapantallas/iglesia_1/fondo.mp4'));
        $t->assertFalse(ProjectorMediaService::isValidScreensaverValue('../config/database.php'));
        $t->assertFalse(ProjectorMediaService::isValidScreensaverValue('uploads/salvapantallas/../../evil.php'));
        $t->assertSame('iglesia_5', ProjectorMediaService::resolveScopeKey(5, null));
        $t->assertSame('personal_9', ProjectorMediaService::resolveScopeKey(null, 9));
    });

    $t->test('SongAudioService resuelve MIME y bloquea rutas fuera de uploads/audios', static function (TestRunner $t): void {
        $t->assertSame('audio/mpeg', SongAudioService::mimeTypeForPath('uploads/audios/iglesia_1/test.mp3'));
        $t->assertSame(null, SongAudioService::resolveDiskPath('../../config/database.php'));
        $t->assertSame(null, SongAudioService::resolveDiskPath('uploads/fondos/iglesia_1/a.mp3'));
    });
};
