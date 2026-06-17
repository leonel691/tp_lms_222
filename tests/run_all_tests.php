<?php
/**
 * tests/run_all_tests.php — Tests automatisés du projet LMS
 * Usage : php tests/run_all_tests.php
 */

$root = dirname(__DIR__);
$errors = [];
$passed = 0;
$failed = 0;

function ok(string $msg): void {
    global $passed;
    $passed++;
    echo "  ✓ $msg\n";
}

function fail(string $msg): void {
    global $failed, $errors;
    $failed++;
    $errors[] = $msg;
    echo "  ✗ $msg\n";
}

echo "=== LearnHub LMS — Tests automatisés ===\n";
echo "PHP " . PHP_VERSION . "\n\n";

// ── 1. Syntaxe PHP (tous les fichiers) ──────────────────────
echo "[1] Syntaxe PHP (compatibilité 7.4+)\n";
$phpFiles = new RecursiveIteratorIterator(
    new RecursiveDirectoryIterator($root, FilesystemIterator::SKIP_DOTS)
);
foreach ($phpFiles as $file) {
    if ($file->getExtension() !== 'php') continue;
    $path = $file->getPathname();
    if (strpos($path, '/.git/') !== false) continue;
    $out = [];
    $code = 0;
    exec('php -l ' . escapeshellarg($path) . ' 2>&1', $out, $code);
    if ($code !== 0) {
        fail('Syntaxe : ' . str_replace($root . '/', '', $path) . ' — ' . implode(' ', $out));
    }
}
if ($failed === 0) ok(count(iterator_to_array($phpFiles)) . ' fichiers PHP sans erreur de syntaxe');

// ── 2. Fichiers requis ──────────────────────────────────────
echo "\n[2] Fichiers et dossiers requis\n";
$required = [
    'database/lms_db.sql',
    'config/database.php',
    'config/constants.php',
    'config/session.php',
    'includes/functions.php',
    'includes/auth.php',
    'api/auth.php',
    'api/cours.php',
    'api/lecons.php',
    'api/evaluations.php',
    'api/tentatives.php',
    'api/progression.php',
    'api/upload.php',
    'api/inscriptions.php',
    'api/modules.php',
    'api/certificats.php',
    'uploads/pdf',
    'uploads/videos',
    'uploads/covers',
    '.htaccess',
];
$before = $failed;
foreach ($required as $rel) {
    $path = $root . '/' . $rel;
    if (!file_exists($path)) {
        fail("Manquant : $rel");
    }
}
if ($failed === $before) ok('Tous les fichiers/dossiers requis présents');

// ── 3. Fichiers vides ───────────────────────────────────────
echo "\n[3] Fichiers vides\n";
$before = $failed;
foreach ($phpFiles as $file) {
    if ($file->getExtension() !== 'php') continue;
    $path = $file->getPathname();
    if (strpos($path, '/.git/') !== false) continue;
    if (filesize($path) === 0) {
        fail('Fichier vide : ' . str_replace($root . '/', '', $path));
    }
}
if ($failed === $before) ok('Aucun fichier PHP vide');

// ── 4. Fonctions utilitaires ────────────────────────────────
echo "\n[4] Fonctions utilitaires\n";
require_once $root . '/config/constants.php';
require_once $root . '/includes/functions.php';

if (function_exists('url') && url('login.php') !== '') {
    ok('url() fonctionne');
} else {
    fail('url() ne retourne pas une URL valide');
}

$badge = statutModuleBadge('valide');
if ($badge['class'] === 'badge--success' && $badge['label'] === 'Validé') {
    ok('statutModuleBadge() — valide');
} else {
    fail('statutModuleBadge() — valide');
}

$badge = statutModuleBadge('echoue');
if ($badge['class'] === 'badge--danger') {
    ok('statutModuleBadge() — echoue');
} else {
    fail('statutModuleBadge() — echoue');
}

$badge = statutModuleBadge('en_cours');
if ($badge['class'] === 'badge--info') {
    ok('statutModuleBadge() — en_cours');
} else {
    fail('statutModuleBadge() — en_cours');
}

// ── 5. Connexion base de données ────────────────────────────
echo "\n[5] Base de données MySQL\n";
$dbOk = false;
try {
    require_once $root . '/config/database.php';
    $db = getDB();
    $db->query('SELECT 1');
    ok('Connexion PDO à lms_db réussie');
    $dbOk = true;

    $tables = ['users', 'cours', 'lecons', 'evaluations', 'questions', 'reponses',
        'tentatives', 'reponses_etudiant', 'progression_lecons', 'inscriptions',
        'modules', 'module_cours', 'inscriptions_modules', 'certificats'];

    foreach ($tables as $table) {
        $stmt = $db->query("SHOW TABLES LIKE " . $db->quote($table));
        if ($stmt->fetch()) {
            ok("Table `$table` existe");
        } else {
            fail("Table `$table` manquante — importez database/lms_db.sql");
        }
    }
} catch (Throwable $e) {
    echo "  ⚠ BDD non disponible : " . $e->getMessage() . "\n";
    echo "    → Sous XAMPP : démarrer MySQL et importer database/lms_db.sql\n";
}

// ── 6. Tests métier (si BDD disponible) ─────────────────────
if ($dbOk) {
    echo "\n[6] Logique métier (BDD)\n";

    // Comptes démo
    $stmt = $db->prepare("SELECT id, role FROM users WHERE email = ?");
    $stmt->execute(['enseignant@learnhub.local']);
    $ens = $stmt->fetch();
    if ($ens && password_verify('Password123', $db->query("SELECT password_hash FROM users WHERE id = {$ens['id']}")->fetchColumn())) {
        ok('Compte enseignant démo + mot de passe Password123');
    } else {
        fail('Compte enseignant démo introuvable ou mot de passe incorrect');
    }

    // calculerProgression sans erreur
    $stmt = $db->query("SELECT id FROM users WHERE role = 'etudiant' LIMIT 1");
    $etu = $stmt->fetch();
    $stmt = $db->query("SELECT id FROM cours LIMIT 1");
    $cours = $stmt->fetch();
    if ($etu && $cours) {
        $prog = calculerProgression((int)$etu['id'], (int)$cours['id']);
        if (is_float($prog) && $prog >= 0 && $prog <= 100) {
            ok('calculerProgression() retourne un % valide');
        } else {
            fail('calculerProgression() valeur invalide : ' . var_export($prog, true));
        }
    } else {
        ok('calculerProgression() — pas de données (normal si BDD vide)');
    }

    // sanitize
    $clean = sanitize('<script>alert(1)</script>');
    if (strpos($clean, '<script>') === false) {
        ok('sanitize() échappe le HTML');
    } else {
        fail('sanitize() ne fonctionne pas');
    }
}

// ── 7. Pages accessibles (serveur local) ────────────────────
echo "\n[7] Pages HTTP (serveur PHP intégré)\n";
$port = 8765;
$baseUrl = "http://127.0.0.1:$port";
$router = $root . '/tests/router.php';
$serverCmd = "php -S 127.0.0.1:$port -t " . escapeshellarg($root) . " " . escapeshellarg($router);
$proc = proc_open($serverCmd, [0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes);
if (!is_resource($proc)) {
    fail('Impossible de démarrer le serveur de test');
} else {
    usleep(400000);

    $pages = [
        'login.php',
        'register.php',
        'profil.php',
        'enseignant/dashboard.php',
        'enseignant/cours.php',
        'enseignant/cours_form.php',
        'enseignant/lecons.php',
        'enseignant/evaluations.php',
        'etudiant/dashboard.php',
        'promoteur/dashboard.php',
        'promoteur/etudiants.php',
        'etudiant/catalogue.php',
    ];

    $before = $failed;
    foreach ($pages as $page) {
        $ctx = stream_context_create(['http' => ['follow_location' => 0, 'timeout' => 5]]);
        $body = @file_get_contents("$baseUrl/$page", false, $ctx);
        $status = 0;
        if (isset($http_response_header[0]) && preg_match('/\d{3}/', $http_response_header[0], $m)) {
            $status = (int)$m[0];
        }
        // Pages protégées redirigent vers login (302) — c'est normal
        if ($status === 200 || $status === 302) {
            ok("$page → HTTP $status");
        } else {
            fail("$page → HTTP $status (attendu 200 ou 302)");
        }
    }

    // API sans AJAX = 403 JSON
    $ctx = stream_context_create([
        'http' => [
            'timeout' => 5,
            'ignore_errors' => true,
        ],
    ]);
    $apiBody = @file_get_contents("$baseUrl/api/auth.php?action=check_session", false, $ctx);
    $json = json_decode($apiBody, true);
    if (is_array($json) && isset($json['success']) && $json['success'] === false) {
        ok('api/auth.php refuse l\'accès direct (AJAX requis)');
    } else {
        fail('api/auth.php devrait retourner success:false sans header AJAX (reçu: ' . substr((string)$apiBody, 0, 80) . ')');
    }

    proc_terminate($proc);
    proc_close($proc);
}

// ── Résumé ──────────────────────────────────────────────────
echo "\n=== RÉSUMÉ ===\n";
echo "Réussis : $passed\n";
echo "Échoués : $failed\n";

if ($failed > 0) {
    echo "\nDétails des échecs :\n";
    foreach ($errors as $e) echo "  - $e\n";
    exit(1);
}

echo "\nTous les tests sont passés.\n";
exit(0);
