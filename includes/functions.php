<?php
// includes/functions.php — Fonctions utilitaires globales

/** Réponse JSON pour les endpoints AJAX */
function jsonResponse(bool $success, mixed $data = null, string $message = ''): void {
    header('Content-Type: application/json');
    echo json_encode(['success' => $success, 'data' => $data, 'message' => $message]);
    exit;
}

/** Nettoyage des entrées utilisateur */
function sanitize(string $input): string {
    return htmlspecialchars(trim($input), ENT_QUOTES, 'UTF-8');
}

/** Génère un nom de fichier unique sécurisé */
function generateFilename(string $originalName): string {
    $ext = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));
    return bin2hex(random_bytes(16)) . '.' . $ext;
}

/** Vérifie qu'une requête est bien une requête AJAX */
function isAjax(): bool {
    return isset($_SERVER['HTTP_X_REQUESTED_WITH'])
        && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest';
}

/** Calcule la progression d'un étudiant dans un cours (en %) */
function calculerProgression(int $etudiantId, int $coursId): float {
    $db = getDB();

    // Total de leçons actives du cours
    $stmt = $db->prepare("SELECT COUNT(*) FROM lecons WHERE cours_id = ? AND actif = 1");
    $stmt->execute([$coursId]);
    $total = (int) $stmt->fetchColumn();

    if ($total === 0) return 0.0;

    // Leçons complétées par l'étudiant
    $stmt = $db->prepare("
        SELECT COUNT(*) FROM progression_lecons pl
        JOIN lecons l ON l.id = pl.lecon_id
        WHERE pl.etudiant_id = ? AND l.cours_id = ? AND pl.statut = 'complete'
    ");
    $stmt->execute([$etudiantId, $coursId]);
    $completees = (int) $stmt->fetchColumn();

    return round(($completees / $total) * 100, 1);
}