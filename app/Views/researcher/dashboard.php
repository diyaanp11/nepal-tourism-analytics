<div class="d-flex justify-content-between align-items-center" style="margin-bottom: 1.5rem;">
    <h1 class="page-title" style="margin: 0;">Researcher Analytics</h1>
    <div class="d-flex gap-2 flex-wrap">
        <a href="<?= url('researcher/export?type=trend') ?>" class="btn btn-outline btn-sm">Export Trend</a>
        <a href="<?= url('researcher/export?type=nationality') ?>" class="btn btn-outline btn-sm">Export Nationality</a>
        <a href="<?= url('researcher/export?type=purpose') ?>" class="btn btn-outline btn-sm">Export Purpose</a>
        <a href="<?= url('researcher/export?type=lifecycle') ?>" class="btn btn-outline btn-sm">Export Lifecycle</a>
    </div>
</div>

<!-- Business Intelligence Data Table -->
<div class="card" style="background: #fff; margin-bottom: 1.5rem; padding: 1.5rem; border-left: 4px solid #d5a45e;">
    <h3 style="margin: 0 0 1rem 0; color: #192b25; font-family: Georgia, serif;">Macro-Economic Impact: Foreign Exchange Earnings</h3>
    <div style="overflow-x: auto;">
        <table class="table" style="font-size: 13px;">
            <thead>
                <tr style="background: #f8f9fa;">
                    <th>Fiscal Year</th>
                    <th>Total FX Earnings</th>
                    <th>% of Merchandise Exports</th>
                    <th>% of Goods & Services</th>
                    <th>% of FX Reserves</th>
                    <th>% of GDP</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($biData)): ?>
                    <tr><td colspan="6" class="text-center" style="color: #6c757d;">No Business Intelligence data imported yet.</td></tr>
                <?php else: ?>
                    <?php foreach ($biData as $row): ?>
                    <?php 
                        // Converts the absolute NPR from the DB to Billions for display
                        $earningsInBillions = (float)$row['earnings_npr'] / 1000000000;
                    ?>
                    <tr>
                        <td style="font-weight: 600;"><?= e($row['fiscal_year']) ?></td>
                        <td style="color: #198754; font-weight: bold;">
                            <?= number_format($earningsInBillions, 2) ?> Billion NPR
                        </td>
                        <td><?= e((string)$row['pct_merchandise_exports']) ?>%</td>
                        <td><?= e((string)$row['pct_goods_services']) ?>%</td>
                        <td><?= e((string)$row['pct_fx_reserves']) ?>%</td>
                        <td><?= e((string)$row['pct_gdp']) ?>%</td>
                    </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<div class="card no-print" style="margin-bottom: 1.5rem; padding: 1rem;">
    <form method="GET" action="<?= url('researcher/dashboard') ?>" class="d-flex flex-wrap gap-2 align-items-end">
        <div>
            <label class="form-label" style="font-size: 12px;">Year</label>
            <select name="year" class="form-control" style="width: 110px;">
                <option value="">All Years</option>
                <?php foreach ($filters['years'] as $y): ?>
                    <option value="<?= $y ?>" <?= $filters['current']['year'] == $y ? 'selected' : '' ?>><?= $y ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div>
            <label class="form-label" style="font-size: 12px;">Nationality</label>
            <select name="nationality" class="form-control" style="width: 160px;">
                <option value="">All Countries (Donut)</option>
                <?php foreach ($filters['countries'] as $c): ?>
                    <option value="<?= $c['id'] ?>" <?= $filters['current']['nationality'] == $c['id'] ? 'selected' : '' ?>><?= e($c['name']) ?> (Trend)</option>
                <?php endforeach; ?>
            </select>
        </div>
        <div>
            <label class="form-label" style="font-size: 12px;">Purpose</label>
            <select name="purpose" class="form-control" style="width: 160px;">
                <option value="">All Purposes (Bar)</option>
                <?php foreach ($filters['purposes'] as $p): ?>
                    <option value="<?= $p['id'] ?>" <?= $filters['current']['purpose'] == $p['id'] ? 'selected' : '' ?>><?= e($p['name']) ?> (Trend)</option>
                <?php endforeach; ?>
            </select>
        </div>
        <div>
            <button type="submit" class="btn btn-primary">Filter</button>
            <a href="<?= url('researcher/dashboard') ?>" class="btn btn-outline" style="margin-left: 0.5rem;">Clear</a>
        </div>
    </form>
</div>

<div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1.5rem;">
    <!-- 1. Trend -->
    <div class="card">
        <h3>National Arrival Trend</h3>
        <div style="height: 250px;">
            <?php if (!empty($emptyReasons['trend'])): ?><p class="text-center" style="padding-top: 100px; color: #6c757d;"><?= e($emptyReasons['trend']) ?></p><?php else: ?><canvas id="trendChart"></canvas><?php endif; ?>
        </div>
        <p style="color: #495057; font-size: 13px; margin-top: 1rem; font-weight: 500;"><?= e($descriptions['trend']) ?></p>
    </div>

    <!-- 2. Nationality (Dynamic) -->
    <div class="card">
        <h3><?= $isNatTrend ? 'Nationality Trend' : 'Top Nationalities (' . $latestYear . ')' ?></h3>
        <div style="height: 250px;">
            <?php if (!empty($emptyReasons['nationality'])): ?><p class="text-center" style="padding-top: 100px; color: #6c757d;"><?= e($emptyReasons['nationality']) ?></p><?php else: ?><canvas id="nationalityChart"></canvas><?php endif; ?>
        </div>
        <p style="color: #495057; font-size: 13px; margin-top: 1rem; font-weight: 500;"><?= e($descriptions['nationality']) ?></p>
    </div>

    <!-- 3. Purpose (Dynamic) -->
    <div class="card">
        <h3><?= $isPurpTrend ? 'Purpose Trend' : 'Purpose of Visit (' . $latestYear . ')' ?></h3>
        <div style="height: 250px;">
            <?php if (!empty($emptyReasons['purpose'])): ?><p class="text-center" style="padding-top: 100px; color: #6c757d;"><?= e($emptyReasons['purpose']) ?></p><?php else: ?><canvas id="purposeChart"></canvas><?php endif; ?>
        </div>
        <p style="color: #495057; font-size: 13px; margin-top: 1rem; font-weight: 500;"><?= e($descriptions['purpose']) ?></p>
    </div>

    <!-- 4. Lifecycle -->
    <div class="card">
        <h3>Destination Lifecycle</h3>
        <div style="height: 250px;">
            <?php if (!empty($emptyReasons['lifecycle'])): ?><p class="text-center" style="padding-top: 100px; color: #6c757d;"><?= e($emptyReasons['lifecycle']) ?></p><?php else: ?><canvas id="lifecycleChart"></canvas><?php endif; ?>
        </div>
        <p style="color: #495057; font-size: 13px; margin-top: 1rem; font-weight: 500;"><?= e($descriptions['lifecycle']) ?></p>
    </div>
</div>

<!-- 5. Forecast -->
<div class="card" style="margin-top: 1.5rem;">
    <h3>National Demand Forecast: Next Month</h3>
    <div style="height: 250px;">
        <?php if (!empty($emptyReasons['forecast'])): ?><p class="text-center" style="padding-top: 100px; color: #6c757d;"><?= e($emptyReasons['forecast']) ?></p><?php else: ?><canvas id="forecastChart"></canvas><?php endif; ?>
    </div>
    <p style="color: #495057; font-size: 13px; margin-top: 1rem; font-weight: 500;"><?= e($descriptions['forecast']) ?></p>
</div>

<script>
    window.dashboardData = {
        trend: <?= json_encode($trendData, JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT) ?>,
        nationality: <?= json_encode($nationalityData, JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT) ?>,
        purpose: <?= json_encode($purposeData, JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT) ?>,
        isNatTrend: <?= $isNatTrend ? 'true' : 'false' ?>,
        isPurpTrend: <?= $isPurpTrend ? 'true' : 'false' ?>,
        lifecycle: <?= json_encode($lifecycleData, JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT) ?>,
        lifecycleCutoffs: <?= json_encode($lifecycleCutoffs ?? null, JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT) ?>,
        forecast: <?= json_encode($nationalForecast, JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT) ?>
    };
</script>
<script src="<?= asset('vendor/chartjs/chart.umd.min.js') ?>"></script>
<script src="<?= asset('js/researcher.js') ?>"></script>