<?php

declare(strict_types=1);

/**
 * MySQL/MariaDB kurulum betiği: şemayı ve örnek veriyi sırayla yükler.
 *
 * Kullanım:
 *   php bin/veritabani-kur.php [--sifirla [--evet]] [--seed-yok]
 *
 * Bağlantı ortam değişkenleriyle verilir (varsayılanlar parantez içinde):
 *   DB_HOST (127.0.0.1), DB_PORT (3306), DB_USER (root), DB_PASSWORD (boş)
 *
 * Sıra: 1) database/schema.sql  2) database/seed.sql
 * --sifirla: önce vampir_koylu veritabanını siler (DİKKAT: tüm veriyi siler); silmeden önce 'evet' yazılmasını ister.
 * --evet: --sifirla ile birlikte onay sormadan siler (betikten çalıştırmak için).
 * --seed-yok: yalnızca şemayı kurar.
 */

$host = getenv('DB_HOST') ?: '127.0.0.1';
$port = getenv('DB_PORT') ?: '3306';
$user = getenv('DB_USER') ?: 'root';
$pass = getenv('DB_PASSWORD') ?: '';
$sifirla = in_array('--sifirla', $argv, true);
$seedYok = in_array('--seed-yok', $argv, true);
$evet = in_array('--evet', $argv, true);
$kok = dirname(__DIR__);

try {
    $pdo = new PDO("mysql:host=$host;port=$port;charset=utf8mb4", $user, $pass, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    ]);
} catch (PDOException $e) {
    fwrite(STDERR, "Sunucuya bağlanılamadı ($host:$port): " . $e->getMessage() . PHP_EOL);
    exit(1);
}

if ($sifirla) {
    if (!$evet) {
        // Silmeden önce neyin gideceğini göster ve onay iste (yanlışlıkla veri kaybını önler).
        $var = $pdo->query("SELECT COUNT(*) FROM information_schema.schemata WHERE schema_name = 'vampir_koylu'")->fetchColumn();
        if ($var) {
            $kullanici = $pdo->query('SELECT COUNT(*) FROM vampir_koylu.users')->fetchColumn();
            $oyun = $pdo->query('SELECT COUNT(*) FROM vampir_koylu.games')->fetchColumn();
            echo "vampir_koylu veritabanı silinecek ($kullanici kullanıcı, $oyun oyun).\n";
        } else {
            echo "vampir_koylu veritabanı henüz yok, silinecek bir şey bulunmadı.\n";
        }
        echo "Devam etmek için 'evet' yazın: ";
        $cevap = trim((string) fgets(STDIN));
        if ($cevap !== 'evet') {
            echo "Vazgeçildi, hiçbir şey silinmedi.\n";
            exit(1);
        }
    }
    $pdo->exec('DROP DATABASE IF EXISTS vampir_koylu');
    echo "Eski veritabanı silindi.\n";
}

$dosyalar = ['database/schema.sql'];
if (!$seedYok) {
    $dosyalar[] = 'database/seed.sql';
}

foreach ($dosyalar as $dosya) {
    $sql = file_get_contents($kok . '/' . $dosya);
    if ($sql === false) {
        fwrite(STDERR, "$dosya okunamadı.\n");
        exit(1);
    }
    try {
        $pdo->exec($sql);
    } catch (PDOException $e) {
        fwrite(STDERR, "$dosya çalıştırılamadı: " . $e->getMessage() . PHP_EOL
            . "Veritabanı zaten kuruluysa --sifirla ile yeniden deneyin.\n");
        exit(1);
    }
    echo "$dosya yüklendi.\n";
}

$pdo->exec('USE vampir_koylu');
foreach (['users', 'games', 'players', 'phases', 'actions', 'votes', 'game_logs', 'messages'] as $tablo) {
    $n = $pdo->query("SELECT COUNT(*) FROM `$tablo`")->fetchColumn();
    printf("  %-10s %d satır\n", $tablo, $n);
}
echo "Tamam.\n";
