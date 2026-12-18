<?php

declare(strict_types=1);

namespace App;

use DateTimeImmutable;
use PDO;

/** Fonctions simples pour les règles de réservation de la cantine. */
final class GestionReservations
{
    public static function dateValide(string $date): bool
    {
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
            return false;
        }
        $objet = DateTimeImmutable::createFromFormat('!Y-m-d', $date);
        return $objet !== false && $objet->format('Y-m-d') === $date;
    }

    public static function joursEntre(string $debut, string $fin): int
    {
        $a = new DateTimeImmutable($debut);
        $b = new DateTimeImmutable($fin);
        return (int) $a->diff($b)->format('%r%a');
    }

    public static function montant(PDO $pdo, string $menu, int $couverts, int $jours, int $ecart): int
    {
        $stmt = $pdo->prepare('SELECT prix FROM menus WHERE code = :code');
        $stmt->execute([':code' => $menu]);
        $prix = (int) $stmt->fetchColumn();

        $repas = $couverts * $jours;
        $total = $repas * $prix;
        if ($ecart >= 2 && $ecart <= 4) {
            $total += intdiv($total * 10, 100);
        }
        if ($repas >= 100) {
            $total -= intdiv($total * 10, 100);
        }
        return intdiv($total + 99, 100) * 100;
    }

    public static function couvertsDejaReserves(PDO $pdo, string $jour): int
    {
        $stmt = $pdo->prepare("SELECT COALESCE(SUM(couverts), 0)
            FROM reservations
            WHERE statut = 'confirmee'
            AND date_debut <= :jour AND date_fin >= :jour");
        $stmt->execute([':jour' => $jour]);
        return (int) $stmt->fetchColumn();
    }

    public static function chevauchement(PDO $pdo, string $client, string $debut, string $fin): bool
    {
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM reservations
            WHERE statut = 'confirmee'
            AND LOWER(TRIM(client)) = LOWER(TRIM(:client))
            AND date_debut <= :fin AND date_fin >= :debut");
        $stmt->execute([':client' => $client, ':debut' => $debut, ':fin' => $fin]);
        return (int) $stmt->fetchColumn() > 0;
    }
}
