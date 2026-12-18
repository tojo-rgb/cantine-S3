<?php

declare(strict_types=1);

require __DIR__ . '/../vendor/autoload.php';

use App\Database;
use App\GestionReservations;

Flight::set('flight.views.path', __DIR__ . '/../views');

function afficherAccueil(?string $message = null, string $type = 'succes', array $saisie = [], string $dateJour = '2026-03-02'): void
{
    $pdo = Database::connexion();
    Flight::render('accueil', [
        'reservations' => $pdo->query('SELECT * FROM reservations ORDER BY date_debut, id')->fetchAll(),
        'menus' => $pdo->query('SELECT code, libelle, prix FROM menus ORDER BY prix')->fetchAll(),
        'message' => $message,
        'type' => $type,
        'saisie' => $saisie,
        'dateJour' => $dateJour,
    ]);
}

Flight::route('GET /', function () {
    afficherAccueil();
});

Flight::route('POST /reserver', function () {
    $donnees = Flight::request()->data->getData();
    $client = trim((string) ($donnees['client'] ?? ''));
    $menu = trim((string) ($donnees['menu'] ?? ''));
    $texteCouverts = trim((string) ($donnees['couverts'] ?? ''));
    $debut = trim((string) ($donnees['date_debut'] ?? ''));
    $fin = trim((string) ($donnees['date_fin'] ?? ''));
    $dateJour = trim((string) ($donnees['date_jour'] ?? '2026-03-02'));
    $saisie = ['client' => $client, 'menu' => $menu, 'couverts' => $texteCouverts, 'date_debut' => $debut, 'date_fin' => $fin];
    $pdo = Database::connexion();

    // R1 : nom, couverts et menu.
    $menuStmt = $pdo->prepare('SELECT COUNT(*) FROM menus WHERE code = :code');
    $menuStmt->execute([':code' => $menu]);
    if ($client === '' || preg_match_all('/./us', $client) > 40 || !preg_match('/^[0-9]+$/', $texteCouverts)
        || (int) $texteCouverts < 1 || (int) $texteCouverts > 50 || (int) $menuStmt->fetchColumn() !== 1) {
        afficherAccueil('R1 : vérifiez le nom, le nombre de couverts et le menu.', 'erreur', $saisie, $dateJour);
        return;
    }
    $couverts = (int) $texteCouverts;

    // R2 : dates réelles, ordre et durée maximale.
    if (!GestionReservations::dateValide($debut) || !GestionReservations::dateValide($fin)
        || !GestionReservations::dateValide($dateJour) || $fin < $debut) {
        afficherAccueil('R2 : les dates sont invalides ou la fin précède le début.', 'erreur', $saisie, $dateJour);
        return;
    }
    $jours = GestionReservations::joursEntre($debut, $fin) + 1;
    if ($jours > 5) {
        afficherAccueil('R2 : une réservation ne peut pas dépasser 5 jours.', 'erreur', $saisie, $dateJour);
        return;
    }

    // R3 : il faut au moins deux jours de préparation.
    $ecart = GestionReservations::joursEntre($dateJour, $debut);
    if ($ecart < 2) {
        afficherAccueil('R3 : le premier jour doit être au moins 2 jours après la date du jour.', 'erreur', $saisie, $dateJour);
        return;
    }

    // R4 : contrôle de la capacité pour chaque jour de la période.
    $jourControle = new DateTimeImmutable($debut);
    for ($i = 0; $i < $jours; $i++) {
        $jour = $jourControle->format('Y-m-d');
        if (GestionReservations::couvertsDejaReserves($pdo, $jour) + $couverts > 120) {
            afficherAccueil('R4 : la capacité de 120 couverts est dépassée le ' . $jour . '.', 'erreur', $saisie, $dateJour);
            return;
        }
        $jourControle = $jourControle->modify('+1 day');
    }

    // B1 facultatif : pas de période qui se chevauche pour le même client.
    if (GestionReservations::chevauchement($pdo, $client, $debut, $fin)) {
        afficherAccueil('B1 : ce client a déjà une réservation confirmée sur cette période.', 'erreur', $saisie, $dateJour);
        return;
    }

    // R5, R6 et R7 : calcul du prix en Ariary entiers.
    $montant = GestionReservations::montant($pdo, $menu, $couverts, $jours, $ecart);
    $insert = $pdo->prepare("INSERT INTO reservations
        (client, menu, couverts, date_debut, date_fin, montant, statut, date_reservation, remboursement)
        VALUES (:client, :menu, :couverts, :debut, :fin, :montant, 'confirmee', :date_jour, 0)");
    $insert->execute([
        ':client' => $client, ':menu' => $menu, ':couverts' => $couverts,
        ':debut' => $debut, ':fin' => $fin, ':montant' => $montant, ':date_jour' => $dateJour,
    ]);
    afficherAccueil('Réservation enregistrée. Montant à payer : ' . number_format($montant, 0, '', ' ') . ' Ar.', 'succes', [], $dateJour);
});

Flight::route('POST /annuler/@id', function (string $id) {
    $donnees = Flight::request()->data->getData();
    $dateJour = trim((string) ($donnees['date_jour'] ?? '2026-03-02'));
    $pdo = Database::connexion();

    // R8 : vérifier la réservation et calculer le remboursement.
    $stmt = $pdo->prepare('SELECT * FROM reservations WHERE id = :id');
    $stmt->execute([':id' => $id]);
    $reservation = $stmt->fetch();
    if (!$reservation || $reservation['statut'] !== 'confirmee' || !GestionReservations::dateValide($dateJour)) {
        afficherAccueil('R8 : réservation inconnue, déjà annulée ou date du jour invalide.', 'erreur', [], $dateJour);
        return;
    }

    $ecart = GestionReservations::joursEntre($dateJour, $reservation['date_debut']);
    if ($ecart < 0) {
        afficherAccueil('R8 : cette réservation a déjà commencé, annulation refusée.', 'erreur', [], $dateJour);
        return;
    }
    if ($ecart >= 7) {
        $pourcentage = 100;
    } elseif ($ecart >= 3) {
        $pourcentage = 50;
    } else {
        $pourcentage = 0;
    }
    $remboursement = intdiv((int) $reservation['montant'] * $pourcentage, 100);
    $update = $pdo->prepare("UPDATE reservations SET statut = 'annulee', date_annulation = :date_jour,
        remboursement = :remboursement WHERE id = :id");
    $update->execute([':date_jour' => $dateJour, ':remboursement' => $remboursement, ':id' => $id]);
    afficherAccueil('Annulation enregistrée. Remboursement : ' . number_format($remboursement, 0, '', ' ') . ' Ar (' . $pourcentage . '%).', 'succes', [], $dateJour);
});

Flight::start();
