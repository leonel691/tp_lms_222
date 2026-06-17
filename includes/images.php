<?php
/**
 * includes/images.php — Helpers pour les visuels du site
 */

/** URL d'une image dans assets/images/ */
function assetImg(string $path): string {
    return url('assets/images/' . ltrim($path, '/'));
}

/** Couvertures par défaut pour les cours sans image uploadée */
function defaultCoverFiles(): array {
    return ['covers/cover-1.svg', 'covers/cover-2.svg', 'covers/cover-3.svg',
            'covers/cover-4.svg', 'covers/cover-5.svg', 'covers/cover-6.svg'];
}

/** URL de couverture d'un cours (uploadée ou illustration par défaut) */
function courseCoverUrl(?string $uploadedCover, int $entityId = 0): string {
    if (!empty($uploadedCover) && file_exists(ROOT_PATH . '/uploads/covers/' . $uploadedCover)) {
        return url('uploads/covers/' . $uploadedCover);
    }
    $covers = defaultCoverFiles();
    $index  = $entityId > 0 ? ($entityId % count($covers)) : 0;
    return assetImg($covers[$index]);
}

/** Illustration de bannière selon le rôle */
function roleHeroImage(string $role): string {
    $map = [
        'enseignant' => 'heroes/hero-teacher.svg',
        'etudiant'   => 'heroes/hero-student.svg',
        'promoteur'  => 'heroes/hero-promoter.svg',
    ];
    return assetImg($map[$role] ?? 'heroes/hero-student.svg');
}

/** Image pour les modules sans couverture */
function moduleCoverUrl(?string $uploadedCover, int $moduleId = 0): string {
    if (!empty($uploadedCover) && file_exists(ROOT_PATH . '/uploads/covers/' . $uploadedCover)) {
        return url('uploads/covers/' . $uploadedCover);
    }
    return assetImg('covers/module-default.svg');
}
