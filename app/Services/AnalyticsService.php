<?php
declare(strict_types=1);

namespace App\Services;

use App\Services\Analytics\DemandForecast;
use App\Services\Analytics\DestinationLifecycle;

final class AnalyticsService
{
    private AnalyticsRepository $repo;
    private DemandForecast $forecast;
    private DestinationLifecycle $lifecycle;

    public function __construct(?AnalyticsRepository $repo = null)
    {
        $this->repo = $repo ?? new AnalyticsRepository();
        $this->forecast = new DemandForecast();
        $this->lifecycle = new DestinationLifecycle();
    }

    public function getLifecycleClassification(): array
    {
        $national = $this->repo->getNationalMonthlyArrivals();
        $destinations = $this->repo->getDestinationAnnualArrivals();
        return $this->lifecycle->classify($national, $destinations);
    }

    public function forecastNextMonth(): array
    {
        $rows = $this->repo->getNationalMonthlyArrivals();
        return $this->forecast->compute($rows);
    }
}