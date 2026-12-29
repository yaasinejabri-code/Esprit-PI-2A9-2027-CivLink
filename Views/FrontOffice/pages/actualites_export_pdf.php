<?php

require_once __DIR__ . '/../../../Models/Auth.php';
require_once __DIR__ . '/../../../Models/ActualitePdf.php';
require_once __DIR__ . '/../../../Models/ActualiteOffice.php';

$format = (string)($_GET['format'] ?? 'pdf');
if (!in_array($format, ['pdf', 'word', 'excel'], true)) {
    http_response_code(400);
    exit('Format non valide.');
}

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if (!is_int($id) || $id < 1) {
    http_response_code(400);
    exit('Identifiant d\'actualité invalide.');
}

try {
    $db = authDb();
    $query = $db->prepare(
        "SELECT a.idActualite, a.titre, a.resume, a.contenu, a.datePublication,
                c.nom AS categorie
         FROM actualite a
         INNER JOIN categorie_actualite c ON c.idCategorie = a.idCategorie
         WHERE a.idActualite = ? AND a.statut = 'publie'
           AND a.datePublication <= NOW()"
    );
    $query->execute([$id]);
    $article = $query->fetch(PDO::FETCH_ASSOC);
    if (!$article) {
        http_response_code(404);
        exit('Actualité introuvable ou non publiée.');
    }

    if ($format === 'word') {
        $file = ActualiteOffice::word($article);
        $mime = 'application/vnd.openxmlformats-officedocument.wordprocessingml.document';
        $extension = 'docx';
    } elseif ($format === 'excel') {
        $file = ActualiteOffice::excel($article);
        $mime = 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet';
        $extension = 'xlsx';
    } else {
        $file = (new ActualitePdf())->article($article);
        $mime = 'application/pdf';
        $extension = 'pdf';
    }

    header('Content-Type: ' . $mime);
    header('Content-Disposition: attachment; filename="civlink_actualite_' . $id . '.' . $extension . '"');
    header('Content-Length: ' . strlen($file));
    header('Cache-Control: private, no-store');
    header('X-Content-Type-Options: nosniff');
    echo $file;
} catch (RuntimeException $e) {
    http_response_code(503);
    exit('Export temporairement indisponible.');
} catch (PDOException $e) {
    http_response_code(503);
    exit('Service temporairement indisponible.');
}
