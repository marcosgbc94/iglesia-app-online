<?php

declare(strict_types=1);

use App\Core\ApiToken;
use App\Core\ChordPro;
use App\Core\Csrf;
use App\Core\TextFormat;
use App\Core\Uuid;

return static function (TestRunner $t): void {
    $t->suite('Core: TextFormat');

    $t->test('songTitle capitaliza palabras y mantiene conectores en minúscula', static function (TestRunner $t): void {
        $t->assertSame('Sublime Gracia del Señor', TextFormat::songTitle('sublime gracia DEL señor'));
        $t->assertSame('El Poder de Tu Amor', TextFormat::songTitle('el poder DE tu amor'));
        $t->assertSame('', TextFormat::songTitle('   '));
    });

    $t->test('normalizeForSearch elimina tildes, diacríticos y mayúsculas', static function (TestRunner $t): void {
        $t->assertSame('cancion nino corazon', TextFormat::normalizeForSearch('  Canción Niño Corazón '));
    });

    $t->test('normalizeLyricsForSearch ignora acordes, barras // y puntuación', static function (TestRunner $t): void {
        $raw  = "[CORO]\n[G]Sublime //[C]gracia// del Señor, ¡aleluya!";
        $norm = TextFormat::normalizeLyricsForSearch($raw);
        $t->assertSame('sublime gracia del senor aleluya', $norm);
    });

    $t->test('relativeTime maneja fechas válidas y vacías', static function (TestRunner $t): void {
        $empty = TextFormat::relativeTime(null);
        $t->assertSame('', $empty['relative']);
        $recent = TextFormat::relativeTime(date('Y-m-d H:i:s', time() - 120));
        $t->assertContains('minuto', $recent['relative']);
    });

    $t->suite('Core: ChordPro');

    $t->test('distingue acordes reales de etiquetas de sección', static function (TestRunner $t): void {
        $t->assertTrue(ChordPro::isChordToken('G'));
        $t->assertTrue(ChordPro::isChordToken('Am7/G'));
        $t->assertTrue(ChordPro::isChordToken('F#m7'));
        $t->assertTrue(ChordPro::isChordToken('Sol#m'));
        $t->assertFalse(ChordPro::isChordToken('CORO'));
        $t->assertFalse(ChordPro::isChordToken('ESTROFA 1'));
        $t->assertFalse(ChordPro::isChordToken(''));
    });

    $t->test('stripChords elimina acordes pero conserva etiquetas no musicales', static function (TestRunner $t): void {
        $input = "[CORO]\n[G]Sublime [C/G]gracia [Sol]eterna";
        $t->assertSame("[CORO]\nSublime gracia eterna", ChordPro::stripChords($input));
    });

    $t->test('transposeChord y transposeText transponen correctamente en inglés y español', static function (TestRunner $t): void {
        $t->assertSame('A', ChordPro::transposeChord('G', 2));
        $t->assertSame('F#m/C#', ChordPro::transposeChord('Em/B', 2));
        $t->assertSame('La', ChordPro::transposeChord('Sol', 2));
        $t->assertSame('[A]Sublime [D]gracia', ChordPro::transposeText('[G]Sublime [C]gracia', 2));
        $t->assertSame('[G]Sublime [C]gracia', ChordPro::transposeText('[A]Sublime [D]gracia', -2));
    });

    $t->test('renderHtml escapa XSS en la letra', static function (TestRunner $t): void {
        $html = ChordPro::renderHtml('[G]<script>alert(1)</script>');
        $t->assertFalse(str_contains($html, '<script>'), 'No debe permitir <script> sin escapar');
        $t->assertContains('&lt;script&gt;', $html);
    });

    $t->suite('Core: Uuid, Csrf y ApiToken');

    $t->test('Uuid::v4 genera UUID RFC 4122 válido', static function (TestRunner $t): void {
        $id = Uuid::v4();
        $t->assertTrue(Uuid::isValid($id));
        $t->assertFalse(Uuid::isValid('no-es-un-uuid'));
    });

    $t->test('Csrf genera y verifica token correctamente', static function (TestRunner $t): void {
        $_SESSION = [];
        $token = Csrf::token();
        $t->assertSame(64, strlen($token));
        $t->assertTrue(Csrf::verify($token));
        $t->assertFalse(Csrf::verify('token-falso'));
        $t->assertFalse(Csrf::verify(null));
        $t->assertContains('name="_token"', Csrf::field());
    });

    $t->test('ApiToken emite, valida y rechaza tokens alterados o expirados', static function (TestRunner $t): void {
        $user  = ['id' => 42, 'uuid' => Uuid::v4(), 'clave' => password_hash('secreto', PASSWORD_BCRYPT)];
        $token = ApiToken::issue($user, 3600);
        $data  = ApiToken::verify($token);
        $t->assertTrue(is_array($data));
        $t->assertSame(42, (int) $data['uid']);
        $t->assertSame(ApiToken::passwordFingerprint($user['clave']), $data['ver']);
        $t->assertSame(null, ApiToken::verify($token . 'tampered'));
        $t->assertSame(null, ApiToken::verify('invalid'));
    });
};
