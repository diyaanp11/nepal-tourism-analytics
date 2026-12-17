<?php
declare(strict_types=1);

namespace App\Controllers\Researcher;

use App\Core\Auth;
use App\Core\Database;
use App\Core\View;
use App\Services\AnalyticsService;
use App\Services\Analytics\DemandForecast;
use App\Services\Analytics\ChartDescriptionGenerator;
use PDO;

final class DashboardController
{
    public function index(): void
    {
        Auth::requireRole('researcher');
        $pdo = Database::connection();
        $analytics = new AnalyticsService();

        $yearsQuery = $pdo->query("
            SELECT DISTINCT year FROM monthly_arrivals
            UNION
            SELECT DISTINCT year FROM arrivals_by_nationality
            UNION
            SELECT DISTINCT year FROM arrivals_by_purpose
            ORDER BY year DESC
        ");
        $availableYears = $yearsQuery->fetchAll(PDO::FETCH_COLUMN);

        // Parse Filters
        $selectedYear = $_GET['year'] ?? '';
        $filterYear = $selectedYear !== '' ? (int)$selectedYear : (!empty($availableYears) ? (int)$availableYears[0] : (int)date('Y'));
        $filterCountry = !empty($_GET['nationality']) ? (int)$_GET['nationality'] : null;
        $filterPurpose = !empty($_GET['purpose']) ? (int)$_GET['purpose'] : null;

        // --- Trend ---
        $trendQuery = "SELECT year, month, arrivals FROM monthly_arrivals";
        $trendParams = [];
        if ($selectedYear !== '') {
            $trendQuery .= " WHERE year = ?";
            $trendParams[] = $filterYear;
        }
        $trendQuery .= " ORDER BY year ASC, month ASC";
        $stmt = $pdo->prepare($trendQuery);
        $stmt->execute($trendParams);
        $trendData = $stmt->fetchAll(PDO::FETCH_ASSOC);

        // --- Nationality ---
        if ($filterCountry) {
            // Show trend for specific country
            $natQuery = "SELECT year, arrivals as total FROM arrivals_by_nationality WHERE country_id = ? ORDER BY year ASC";
            $stmt = $pdo->prepare($natQuery);
            $stmt->execute([$filterCountry]);
            $nationalityData = $stmt->fetchAll(PDO::FETCH_ASSOC);
            $isNatTrend = true;
        } else {
            // Show top 8 donut
            $natQuery = "SELECT c.name, SUM(a.arrivals) as total FROM arrivals_by_nationality a JOIN countries c ON c.id = a.country_id WHERE a.year = ? GROUP BY c.id, c.name ORDER BY total DESC LIMIT 8";
            $stmt = $pdo->prepare($natQuery);
            $stmt->execute([$filterYear]);
            $nationalityData = $stmt->fetchAll(PDO::FETCH_ASSOC);
            $isNatTrend = false;
        }

        $stmt = $pdo->prepare("SELECT SUM(arrivals) FROM arrivals_by_nationality WHERE year = ?");
        $stmt->execute([$filterYear]);
        $nationalTotal = (int)$stmt->fetchColumn();

        // --- Purpose ---
        if ($filterPurpose) {
            // Show trend for specific purpose
            $purposeQuery = "SELECT year, arrivals as total FROM arrivals_by_purpose WHERE purpose_id = ? ORDER BY year ASC";
            $stmt = $pdo->prepare($purposeQuery);
            $stmt->execute([$filterPurpose]);
            $purposeData = $stmt->fetchAll(PDO::FETCH_ASSOC);
            $isPurpTrend = true;
        } else {
            // Show current year bar chart
            $purposeQuery = "SELECT p.name as purpose, SUM(a.arrivals) as total FROM arrivals_by_purpose a JOIN purposes p ON p.id = a.purpose_id WHERE a.year = ? GROUP BY p.id, p.name ORDER BY total DESC";
            $stmt = $pdo->prepare($purposeQuery);
            $stmt->execute([$filterYear]);
            $purposeData = $stmt->fetchAll(PDO::FETCH_ASSOC);
            $isPurpTrend = false;
        }

        $stmt = $pdo->prepare("SELECT SUM(arrivals) FROM arrivals_by_purpose WHERE year = ?");
        $stmt->execute([$filterYear]);
        $purposeTotal = (int)$stmt->fetchColumn();

        // --- National Forecast ---
        $forecastResult = $analytics->forecastNextMonth();
        $nationalForecast = $forecastResult['status'] === 'ok' ? $forecastResult : [];

        // --- Lifecycle ---
        $lifecycleResult = $analytics->getLifecycleClassification();
        $lifecycleData = $lifecycleResult['status'] === 'ok' ? $lifecycleResult['classified'] : [];

        // --- BI Data ---
        $biData = $pdo->query("SELECT * FROM fx_earnings ORDER BY fiscal_year DESC LIMIT 5")->fetchAll(PDO::FETCH_ASSOC);

        $descriptions = [
            'trend' => ChartDescriptionGenerator::trend($trendData),
            'nationality' => $isNatTrend ? "Historical arrival trend for the selected country." : ChartDescriptionGenerator::nationality($nationalityData, $nationalTotal, $filterYear),
            'purpose' => $isPurpTrend ? "Historical arrival trend for the selected purpose." : ChartDescriptionGenerator::purpose($purposeData, $purposeTotal, $filterYear),
            'lifecycle' => ChartDescriptionGenerator::lifecycle($lifecycleData),
            'forecast' => $forecastResult['status'] === 'ok' ? "The national forecast for the next month is " . number_format($forecastResult['forecast']) . " arrivals." : "Insufficient data for national forecasting."
        ];

        $emptyReasons = [
            'trend' => empty($trendData) ? 'No arrival data available.' : '',
            'nationality' => empty($nationalityData) ? 'No nationality data available.' : '',
            'purpose' => empty($purposeData) ? 'No purpose data available.' : '',
            'lifecycle' => empty($lifecycleData) ? ($lifecycleResult['status'] === 'ok' ? 'No destinations match.' : $lifecycleResult['reason']) : '',
            'forecast' => empty($nationalForecast) ? 'Insufficient data for forecasts.' : ''
        ];

        $countries = $pdo->query("SELECT id, name FROM countries ORDER BY name")->fetchAll(PDO::FETCH_ASSOC);
        $purposes = $pdo->query("SELECT id, name FROM purposes ORDER BY name")->fetchAll(PDO::FETCH_ASSOC);

        $title = 'Analytics Dashboard';
        $content = View::render('researcher.dashboard', [
            'trendData' => $trendData, 'nationalityData' => $nationalityData, 'purposeData' => $purposeData,
            'isNatTrend' => $isNatTrend, 'isPurpTrend' => $isPurpTrend,
            'lifecycleData' => $lifecycleData, 'lifecycleCutoffs' => $lifecycleResult['status'] === 'ok' ? ['growth' => $lifecycleResult['growth_cutoff'], 'share' => $lifecycleResult['share_cutoff']] : null,
            'nationalForecast' => $nationalForecast, 'biData' => $biData, 'descriptions' => $descriptions,
            'emptyReasons' => $emptyReasons, 'latestYear' => $filterYear,
            'filters' => [
                'years' => $availableYears, 'countries' => $countries, 'purposes' => $purposes,
                'current' => ['year' => $selectedYear, 'nationality' => $filterCountry, 'purpose' => $filterPurpose]
            ]
        ]);
        require BASE_PATH . '/app/Views/layouts/main.php';
    }
}