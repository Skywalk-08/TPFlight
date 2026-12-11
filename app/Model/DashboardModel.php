<?php

declare(strict_types=1);

namespace App\Model;

use flight\database\SimplePdo;
use PDO;

class DashboardModel
{
    private SimplePdo $db;

    public function __construct(SimplePdo $db)
    {
        $this->db = $db;
    }

    /**
     * Get all appointments within a date range (inclusive), matching /rendez-vous totals.
     *
     * @return array<int, array<string, mixed>>
     */
    public function getAppointmentsByDateRange(string $startDate, string $endDate): array
    {
        $sql = "
            SELECT rv.id,
                   rv.date_heure,
                   rv.client_id,
                   rv.rendez_vous_statut_id,
                   u.nom,
                   u.prenom,
                   u.email,
                   s.libelle AS statut,
                   COALESCE(
                       (SELECT SUM(rd.unit_price) FROM rendez_vous_details rd WHERE rd.rendez_vous_id = rv.id),
                       0
                   ) AS total,
                   (
                       SELECT GROUP_CONCAT(srv.libelle, ', ')
                       FROM rendez_vous_details rd2
                       INNER JOIN service srv ON srv.id = rd2.service_id
                       WHERE rd2.rendez_vous_id = rv.id
                   ) AS services_label
            FROM rendez_vous rv
            LEFT JOIN utilisateur u ON u.id = rv.client_id
            LEFT JOIN rendez_vous_statut s ON s.id = rv.rendez_vous_statut_id
            WHERE date(rv.date_heure) BETWEEN :start AND :end
            ORDER BY rv.date_heure ASC, rv.id ASC
        ";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            'start' => $startDate,
            'end' => $endDate,
        ]);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Get today's appointments.
     *
     * @return array<int, array<string, mixed>>
     */
    public function getTodaysAppointments(?string $today = null): array
    {
        $targetDate = $today ?? date('Y-m-d');
        return $this->getAppointmentsByDateRange($targetDate, $targetDate);
    }

    /**
     * Get pending appointments (status = 'Planifié'), matching /rendez-vous?status=<id>.
     *
     * @return array<int, array<string, mixed>>
     */
    public function getPendingAppointments(): array
    {
        $sql = "
            SELECT rv.id,
                   rv.date_heure,
                   rv.client_id,
                   rv.rendez_vous_statut_id,
                   u.nom,
                   u.prenom,
                   u.email,
                   s.libelle AS statut,
                   COALESCE(
                       (SELECT SUM(rd.unit_price) FROM rendez_vous_details rd WHERE rd.rendez_vous_id = rv.id),
                       0
                   ) AS total,
                   (
                       SELECT GROUP_CONCAT(srv.libelle, ', ')
                       FROM rendez_vous_details rd2
                       INNER JOIN service srv ON srv.id = rd2.service_id
                       WHERE rd2.rendez_vous_id = rv.id
                   ) AS services_label
            FROM rendez_vous rv
            LEFT JOIN utilisateur u ON u.id = rv.client_id
            INNER JOIN rendez_vous_statut s ON s.id = rv.rendez_vous_statut_id
            WHERE s.libelle = 'Planifié'
            ORDER BY rv.date_heure ASC, rv.id ASC
        ";

        $stmt = $this->db->prepare($sql);
        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Get appointment count and total amount grouped by status for a date range.
     *
     * @return array<int, array<string, mixed>>
     */
    public function getStatusBreakdown(string $startDate, string $endDate): array
    {
        $sql = "
            SELECT s.id,
                   s.libelle AS status,
                   COUNT(rv.id) AS count,
                   COALESCE(SUM(appt_totals.total), 0) AS total
            FROM rendez_vous_statut s
            LEFT JOIN rendez_vous rv
                   ON rv.rendez_vous_statut_id = s.id
                  AND date(rv.date_heure) BETWEEN :start AND :end
            LEFT JOIN (
                SELECT rendez_vous_id, COALESCE(SUM(unit_price), 0) AS total
                FROM rendez_vous_details
                GROUP BY rendez_vous_id
            ) AS appt_totals ON appt_totals.rendez_vous_id = rv.id
            GROUP BY s.id, s.libelle
            ORDER BY s.id ASC
        ";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            'start' => $startDate,
            'end' => $endDate,
        ]);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Get time-series data grouped by day ('%Y-%m-%d') or month ('%Y-%m').
     *
     * @return array<int, array<string, mixed>>
     */
    public function getEvolutionSeries(string $startDate, string $endDate, string $groupBy = 'day'): array
    {
        $format = $groupBy === 'month' ? '%Y-%m' : '%Y-%m-%d';

        $sql = "
            SELECT strftime(:fmt, rv.date_heure) AS bucket,
                   COUNT(rv.id) AS total_count,
                   COALESCE(SUM(CASE WHEN s.libelle NOT IN ('Annulé', 'Absent') THEN 1 ELSE 0 END), 0) AS active_count,
                   COALESCE(SUM(CASE WHEN s.libelle = 'Terminé' THEN appt_totals.total ELSE 0 END), 0) AS revenue_realized,
                   COALESCE(SUM(CASE WHEN s.libelle IN ('Planifié', 'Confirmé') THEN appt_totals.total ELSE 0 END), 0) AS revenue_planned
            FROM rendez_vous rv
            LEFT JOIN rendez_vous_statut s ON s.id = rv.rendez_vous_statut_id
            LEFT JOIN (
                SELECT rendez_vous_id, COALESCE(SUM(unit_price), 0) AS total
                FROM rendez_vous_details
                GROUP BY rendez_vous_id
            ) AS appt_totals ON appt_totals.rendez_vous_id = rv.id
            WHERE date(rv.date_heure) BETWEEN :start AND :end
            GROUP BY bucket
            ORDER BY bucket ASC
        ";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            'fmt' => $format,
            'start' => $startDate,
            'end' => $endDate,
        ]);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Get top requested services for the period (excluding cancelled/absent).
     *
     * @return array<int, array<string, mixed>>
     */
    public function getTopServicesByDateRange(string $startDate, string $endDate, int $limit = 6): array
    {
        $sql = "
            SELECT srv.id,
                   srv.libelle,
                   cat.libelle AS categorie,
                   COUNT(rd.id) AS occurrences,
                   COALESCE(SUM(rd.unit_price), 0) AS total_amount
            FROM rendez_vous rv
            INNER JOIN rendez_vous_details rd ON rd.rendez_vous_id = rv.id
            INNER JOIN service srv ON srv.id = rd.service_id
            LEFT JOIN categorie cat ON cat.id = srv.categorie_id
            LEFT JOIN rendez_vous_statut s ON s.id = rv.rendez_vous_statut_id
            WHERE date(rv.date_heure) BETWEEN :start AND :end
              AND (s.libelle IS NULL OR s.libelle NOT IN ('Annulé', 'Absent'))
            GROUP BY srv.id, srv.libelle, cat.libelle
            ORDER BY total_amount DESC, occurrences DESC, srv.libelle ASC
            LIMIT :limit
        ";

        $stmt = $this->db->prepare($sql);
        $stmt->bindValue(':start', $startDate, PDO::PARAM_STR);
        $stmt->bindValue(':end', $endDate, PDO::PARAM_STR);
        $stmt->bindValue(':limit', max(1, $limit), PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Get total active clients count, matching ClientModel::countClients().
     */
    public function getTotalClients(): int
    {
        $stmt = $this->db->prepare(
            "SELECT COUNT(*)
             FROM utilisateur u
             INNER JOIN fiche_client f ON f.client_id = u.id
             WHERE u.role_id = 'client' AND u.deleted_at IS NULL"
        );
        $stmt->execute();

        return (int) $stmt->fetchColumn();
    }

    /**
     * Get total active services count, matching ServiceModel::findAllWithCategory().
     */
    public function getTotalServices(): int
    {
        $stmt = $this->db->prepare(
            "SELECT COUNT(*)
             FROM service s
             INNER JOIN categorie c ON c.id = s.categorie_id
             WHERE s.deleted_at IS NULL"
        );
        $stmt->execute();

        return (int) $stmt->fetchColumn();
    }

    public function getStatusIdByLabel(string $label): ?int
    {
        $stmt = $this->db->prepare(
            'SELECT id FROM rendez_vous_statut WHERE libelle = :libelle LIMIT 1'
        );
        $stmt->execute(['libelle' => $label]);
        $value = $stmt->fetchColumn();

        return $value === false ? null : (int) $value;
    }
}
