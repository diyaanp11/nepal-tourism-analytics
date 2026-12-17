<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Database;
use PDO;

final class AnalyticsRepository
{
    public function getNationalMonthlyArrivals(): array
    {
        $stmt = Database::connection()->query("
            SELECT ma.year, ma.month, ma.arrivals 
            FROM monthly_arrivals ma
            LEFT JOIN import_history ih ON ih.id = ma.import_id
            WHERE ih.is_active = 1 OR ma.import_id IS NULL
            ORDER BY ma.year, ma.month
        ");
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getDestinationAnnualArrivals(): array
    {
        $stmt = Database::connection()->query("
            SELECT d.id as dest_id, d.name as dest_name, dd.year, dd.arrivals
            FROM destination_demand dd
            JOIN destinations d ON d.id = dd.destination_id
            LEFT JOIN import_history ih ON ih.id = dd.import_id
            WHERE ih.is_active = 1 OR dd.import_id IS NULL
            ORDER BY d.id, dd.year
        ");
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}