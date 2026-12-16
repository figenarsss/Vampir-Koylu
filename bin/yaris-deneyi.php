<?php

declare(strict_types=1);

/**
 * Eşzamanlılık deneyi (NFR-6): süresi dolmuş bir fazı aynı anda 10 ayrı PHP süreci ilerletmeye çalışır.
 * Beklenen: her turda tam 1 süreç fazı ilerletir, 9'u etkisiz kalır; oyunda tam 1 yeni faz oluşur.
 *
 * Kullanım:  php bin/yaris-deneyi.php <oyun_id> [tur_sayisi=3] [süreç_sayısı=10]
 * Gereksinim: config/config.local.php ile MySQL ayarı, oyunun 'in_progress' olması.
 * Her tur, sıradaki fazın süresinin dolmasını bekler (config'teki 'sureler' kısa tutulursa hızlanır).
 */

use VampirKoylu\Core\Bootstrap;
use VampirKoylu\Game\PhaseManager;
use VampirKoylu\Repositories\Pdo\PdoRepositoryFactory;

require dirname(__DIR__) . '/vendor/autoload.php';
date_default_timezone_set('Europe/Istanbul');

$root = dirname(__DIR__);
$config = Bootstrap::loadConfig($root);

if (($argv[1] ?? '') === '--cocuk') {
    // çocuk süreç: verilen zamana kadar bekle (hepsi aynı anda başlasın), sonra tick çağır
    $gameId = (int) $argv[2];
    $baslangic = (float) $argv[3];
    $container = Bootstrap::createContainer($config);
    while (microtime(true) < $baslangic) {
        usleep(200);
    }
    echo $container->get(PhaseManager::class)->tick($gameId) ? '1' : '0';
    exit(0);
}

$gameId = (int) ($argv[1] ?? 0);
$tur = (int) ($argv[2] ?? 3);
$surecSayisi = (int) ($argv[3] ?? 10);
if ($gameId <= 0) {
    fwrite(STDERR, "Kullanım: php bin/yaris-deneyi.php <oyun_id> [tur] [süreç]\n");
    exit(1);
}

$m = $config['mysql'];
$pdo = new PDO("mysql:host={$m['sunucu']};port={$m['port']};dbname={$m['veritabani']};charset=utf8mb4", $m['kullanici'], $m['sifre'], [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);

$sayac = static fn (string $sql): int => (int) $pdo->query($sql . $gameId)->fetchColumn();
$faz = static fn (): int => $sayac('SELECT COUNT(*) FROM phases WHERE game_id = ');
$surum = static fn (): int => $sayac('SELECT version FROM games WHERE id = ');
$durum = static fn (): string => (string) $pdo->query("SELECT status FROM games WHERE id = $gameId")->fetchColumn();

$basarili = 0;
for ($t = 1; $t <= $tur; $t++) {
    if ($durum() !== 'in_progress') {
        echo "Oyun bitti, deney durdu.\n";
        break;
    }
    // sıradaki fazın süresi dolana kadar bekle (sunucu saati: Europe/Istanbul)
    do {
        $bitis = $pdo->query("SELECT ends_at FROM phases WHERE game_id = $gameId ORDER BY sequence_no DESC LIMIT 1")->fetchColumn();
        $kalan = $bitis ? strtotime((string) $bitis) - time() : 0;
        if ($kalan > 0) {
            sleep(min($kalan + 1, 5));
        }
    } while ($kalan > 0);

    $oncekiFaz = $faz();
    $oncekiSurum = $surum();
    $baslangic = microtime(true) + 1.5;
    $islemler = [];
    for ($i = 0; $i < $surecSayisi; $i++) {
        $islemler[] = proc_open(
            [PHP_BINARY, __FILE__, '--cocuk', (string) $gameId, (string) $baslangic],
            [1 => ['pipe', 'w'], 2 => ['pipe', 'w']],
            $borular[$i],
        );
    }
    $ilerleten = 0;
    foreach ($islemler as $i => $islem) {
        $cikti = trim((string) stream_get_contents($borular[$i][1]));
        $ilerleten += $cikti === '1' ? 1 : 0;
        proc_close($islem);
    }
    $yeniFaz = $faz() - $oncekiFaz;
    $yeniSurum = $surum() - $oncekiSurum;
    $ok = $ilerleten === 1 && $yeniFaz === 1 && $yeniSurum === 1;
    $basarili += $ok ? 1 : 0;
    printf("Tur %d: %d süreç ilerletti, %d süreç etkisiz; yeni faz: %d; sürüm artışı: %d  => %s\n", $t, $ilerleten, $surecSayisi - $ilerleten, $yeniFaz, $yeniSurum, $ok ? 'BAŞARILI' : 'BAŞARISIZ');
}
printf("Sonuç: %d/%d tur başarılı.\n", $basarili, $tur);
exit($basarili === $tur ? 0 : 2);
