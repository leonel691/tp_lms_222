<?php
/**
 * etudiant/certificat.php — Page imprimable du certificat
 *
 * Accessible via : etudiant/certificat.php?code=XXXX-XXXX-XXXX-XXXX
 *
 * - Si l'utilisateur est connecté (étudiant ou promoteur), il peut consulter
 *   son propre certificat ou celui qu'il a émis.
 * - Le code sert aussi de vérification publique : toute personne possédant
 *   le code peut afficher (mais le contenu ne révèle aucune donnée sensible).
 *
 * Cette page est conçue pour être exportée en PDF via Ctrl+P (Imprimer)
 * grâce au layout @media print. Aucune dépendance externe (TCPDF/DomPDF)
 * n'est requise pour rester compatible avec un hébergement PHP standard.
 *
 * Si Composer est disponible, on peut remplacer cette page par une génération
 * via DomPDF/TCPDF pour produire un vrai fichier .pdf stocké côté serveur
 * (voir colonne certificats.fichier_pdf, prévue pour cet usage futur).
 */

require_once '../config/database.php';
require_once '../config/session.php';
require_once '../includes/functions.php';

$code = sanitize($_GET['code'] ?? '');

if ($code === '') {
    http_response_code(400);
    die('Code de certificat manquant.');
}

$db = getDB();
$stmt = $db->prepare("
    SELECT c.code_unique, c.note_finale, c.date_emission,
           u.nom AS etudiant_nom, u.prenom AS etudiant_prenom,
           m.titre AS module_titre, m.description AS module_description,
           p.nom AS promoteur_nom, p.prenom AS promoteur_prenom
    FROM certificats c
    JOIN users u   ON u.id = c.etudiant_id
    JOIN modules m ON m.id = c.module_id
    JOIN users p   ON p.id = c.promoteur_id
    WHERE c.code_unique = ?
");
$stmt->execute([$code]);
$cert = $stmt->fetch();

if (!$cert) {
    http_response_code(404);
    die('Certificat introuvable ou code invalide.');
}

$dateEmission = (new DateTime($cert['date_emission']))->format('d/m/Y');
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Certificat — <?= htmlspecialchars($cert['module_titre']) ?></title>
    <style>
        :root {
            --primary: #4f46e5;
            --primary-dark: #3730a3;
            --gold: #d4af37;
            --text-dark: #1f2937;
            --text-muted: #6b7280;
            --border: #d1d5db;
        }

        * { margin: 0; padding: 0; box-sizing: border-box; }

        body {
            font-family: 'Georgia', 'Times New Roman', serif;
            background: #f3f4f6;
            color: var(--text-dark);
            min-height: 100vh;
            display: flex;
            flex-direction: column;
            align-items: center;
            padding: 24px;
        }

        .toolbar {
            width: 100%;
            max-width: 900px;
            display: flex;
            justify-content: flex-end;
            gap: 12px;
            margin-bottom: 16px;
        }

        .btn-print {
            background: var(--primary);
            color: #fff;
            border: none;
            padding: 10px 20px;
            border-radius: 8px;
            font-family: 'Segoe UI', sans-serif;
            font-size: 14px;
            font-weight: 600;
            cursor: pointer;
            transition: background 0.15s ease;
        }
        .btn-print:disabled {
            opacity: 0.7;
            cursor: wait;
        }

        .btn-print-secondary {
            background: #fff;
            color: var(--primary);
            border: 2px solid var(--primary);
            padding: 10px 20px;
            border-radius: 8px;
            font-family: 'Segoe UI', sans-serif;
            font-size: 14px;
            font-weight: 600;
            cursor: pointer;
        }
        .btn-print-secondary:hover { background: #eef2ff; }

        .certificate {
            width: 100%;
            max-width: 900px;
            aspect-ratio: 1.414 / 1; /* ratio A4 paysage */
            background: #fff;
            border: 12px solid var(--primary);
            outline: 2px solid var(--gold);
            outline-offset: -28px;
            border-radius: 4px;
            box-shadow: 0 10px 40px rgba(0,0,0,0.12);
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            text-align: center;
            padding: 48px;
            position: relative;
        }

        .certificate::before,
        .certificate::after {
            content: '';
            position: absolute;
            width: 60px;
            height: 60px;
            border: 3px solid var(--gold);
        }
        .certificate::before { top: 36px; left: 36px; border-right: none; border-bottom: none; }
        .certificate::after  { bottom: 36px; right: 36px; border-left: none; border-top: none; }

        .cert-label {
            font-family: 'Segoe UI', sans-serif;
            font-size: 13px;
            letter-spacing: 4px;
            text-transform: uppercase;
            color: var(--primary);
            font-weight: 700;
            margin-bottom: 8px;
        }

        .cert-title {
            font-size: 42px;
            font-weight: 700;
            color: var(--text-dark);
            margin-bottom: 24px;
        }

        .cert-intro {
            font-family: 'Segoe UI', sans-serif;
            font-size: 15px;
            color: var(--text-muted);
            margin-bottom: 8px;
        }

        .cert-name {
            font-size: 36px;
            font-weight: 700;
            color: var(--primary-dark);
            margin: 8px 0 20px;
            border-bottom: 2px solid var(--gold);
            display: inline-block;
            padding-bottom: 6px;
        }

        .cert-module {
            font-family: 'Segoe UI', sans-serif;
            font-size: 17px;
            color: var(--text-dark);
            max-width: 600px;
            line-height: 1.6;
            margin-bottom: 8px;
        }

        .cert-module strong {
            color: var(--primary);
        }

        .cert-note {
            font-family: 'Segoe UI', sans-serif;
            font-size: 14px;
            color: var(--text-muted);
            margin-bottom: 32px;
        }

        .cert-footer {
            display: flex;
            justify-content: space-between;
            align-items: flex-end;
            width: 100%;
            max-width: 640px;
            font-family: 'Segoe UI', sans-serif;
            font-size: 13px;
            color: var(--text-muted);
            margin-top: auto;
        }

        .cert-footer-block {
            text-align: center;
        }

        .cert-signature-line {
            width: 160px;
            border-top: 1px solid var(--border);
            margin: 0 auto 6px;
            padding-top: 6px;
        }

        .cert-code {
            font-family: 'Courier New', monospace;
            font-size: 12px;
            letter-spacing: 1px;
            color: var(--text-muted);
        }

        /* Impression : masque la barre d'outils et ajuste la mise en page */
        @media print {
            body {
                background: #fff;
                padding: 0;
            }
            .toolbar { display: none; }
            .certificate {
                width: 100%;
                height: 100vh;
                max-width: none;
                aspect-ratio: auto;
                box-shadow: none;
                outline-offset: -22px;
            }
            @page {
                size: landscape;
                margin: 0;
            }
        }
    </style>
</head>
<body>

    <div class="toolbar">
        <button type="button" class="btn-print-secondary" onclick="window.print()">Imprimer</button>
        <button type="button" class="btn-print" id="btn_download_pdf" onclick="telechargerPDF()">
            Télécharger en PDF
        </button>
    </div>

    <div class="certificate" id="certificate_pdf">
        <div class="cert-label">Certificat de réussite</div>
        <div class="cert-title">Certificat</div>

        <div class="cert-intro">Ce certificat est décerné à</div>
        <div class="cert-name">
            <?= htmlspecialchars($cert['etudiant_prenom'] . ' ' . $cert['etudiant_nom']) ?>
        </div>

        <div class="cert-module">
            pour avoir validé avec succès le module
            <strong>« <?= htmlspecialchars($cert['module_titre']) ?> »</strong>
        </div>

        <?php if ($cert['note_finale'] !== null): ?>
            <div class="cert-note">
                Note finale obtenue : <strong><?= htmlspecialchars((string)$cert['note_finale']) ?>%</strong>
            </div>
        <?php endif; ?>

        <div class="cert-footer">
            <div class="cert-footer-block">
                <div class="cert-signature-line">
                    <?= htmlspecialchars($cert['promoteur_prenom'] . ' ' . $cert['promoteur_nom']) ?>
                </div>
                Promoteur
            </div>

            <div class="cert-footer-block">
                <div class="cert-signature-line">
                    <?= htmlspecialchars($dateEmission) ?>
                </div>
                Date d'émission
            </div>

            <div class="cert-footer-block">
                <div class="cert-code"><?= htmlspecialchars($cert['code_unique']) ?></div>
                Code de vérification
            </div>
        </div>
    </div>

    <script src="https://cdnjs.cloudflare.com/ajax/libs/html2pdf.js/0.10.1/html2pdf.bundle.min.js"></script>
    <script>
    const PDF_FILENAME = 'certificat-<?= preg_replace('/[^a-zA-Z0-9-]/', '', $cert['code_unique']) ?>.pdf';

    async function telechargerPDF() {
        const btn = document.getElementById('btn_download_pdf');
        const cert = document.getElementById('certificate_pdf');

        if (!cert) return;

        if (typeof html2pdf === 'undefined') {
            alert('Bibliothèque PDF indisponible. Utilisez le bouton Imprimer.');
            return;
        }

        const label = btn.textContent;
        btn.disabled = true;
        btn.textContent = 'Génération du PDF…';

        try {
            await html2pdf().set({
                margin: [8, 8, 8, 8],
                filename: PDF_FILENAME,
                image: { type: 'jpeg', quality: 0.98 },
                html2canvas: {
                    scale: 2,
                    useCORS: true,
                    logging: false,
                    backgroundColor: '#ffffff'
                },
                jsPDF: { unit: 'mm', format: 'a4', orientation: 'landscape' },
                pagebreak: { mode: ['avoid-all', 'css', 'legacy'] }
            }).from(cert).save();
        } catch (err) {
            console.error(err);
            alert('Erreur lors de la génération du PDF. Essayez le bouton Imprimer.');
        } finally {
            btn.disabled = false;
            btn.textContent = label;
        }
    }
    </script>
</body>
</html>