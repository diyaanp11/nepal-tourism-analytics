<div class="container" style="padding-top: 2rem;">
    <div style="display: flex; justify-content: space-between; align-items: center;">
        <h1 style="font-family: Georgia, serif; color: #192b25;">CSV Data Import</h1>
        <a href="<?= url('admin/dashboard') ?>" class="btn btn-login" style="color: #192b25; border-color: #192b25;">← Back to Admin</a>
    </div>

    <?php if (!empty($importErrors)): ?>
        <div class="alert alert-danger" style="margin-top: 1rem;">
            <strong>Import Errors (First 10):</strong>
            <ul style="margin: 0.5rem 0 0 1rem;">
                <?php foreach ($importErrors as $err): ?><li><?= e($err) ?></li><?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>

    <?php if (!empty($createdLookups)): ?>
        <div class="alert alert-success" style="margin-top: 1rem;">
            <strong>Automatically Created Lookups:</strong>
            <ul style="margin: 0.5rem 0 0 1rem;">
                <?php foreach ($createdLookups as $lookup): ?><li><?= e($lookup) ?></li><?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>

    <div class="card" style="margin-top: 1.5rem;">
        <h3>Upload Data File</h3>
        <form method="post" action="<?= url('admin/import/upload') ?>" enctype="multipart/form-data">
            <?= \App\Core\CSRF::field() ?>
            
            <div style="margin-bottom: 1rem;">
                <label class="form-label">Select Import Type</label>
                <select name="import_type" class="form-control" required>
                    <option value="monthly_arrivals">National Monthly Arrivals (year, month, arrivals)</option>
                    <option value="arrivals_by_nationality">Arrivals by Nationality (year, country, arrivals)</option>
                    <option value="arrivals_by_purpose">Arrivals by Purpose (year, purpose, arrivals)</option>
                    <option value="destination_demand">Destination Annual Demand (destination_slug, destination_name, region_name, year, arrivals)</option>
                    <option value="fx_earnings">Foreign Exchange Earnings (fiscal_year, earnings_npr, pct_merchandise_exports, pct_goods_services, pct_fx_reserves, pct_gdp)</option>
                </select>
            </div>

            <div style="margin-bottom: 1rem;">
                <label class="form-label">CSV File</label>
                <input type="file" name="csv_file" class="form-control" accept=".csv" required>
            </div>

            <button type="submit" class="btn btn-primary">Start Import</button>
        </form>
    </div>

    <div class="card">
        <h3>Recent Imports</h3>
        <table class="table">
            <thead>
                <tr>
                    <th>Date</th>
                    <th>Filename</th>
                    <th>Status</th>
                    <th>Accepted</th>
                    <th>Failed</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($history as $h): ?>
                <tr>
                    <td><?= e($h['created_at']) ?></td>
                    <td><?= e($h['filename']) ?></td>
                    <td>
                        <span style="background: <?= $h['status'] === 'success' ? '#d1e7dd' : '#f8d7da' ?>; padding: 4px 8px; border-radius: 4px; font-size: 12px;">
                            <?= ucfirst($h['status']) ?>
                        </span>
                    </td>
                    <td><?= $h['rows_accepted'] ?></td>
                    <td><?= $h['rows_rejected'] ?></td>
                    <td>
                        <a href="<?= url('admin/import/view/' . $h['id']) ?>" class="btn btn-outline btn-sm">View</a>
                        
                        <?php if ($h['type'] !== 'destination_demand'): ?>
                            <form method="post" action="<?= url('admin/import/toggle/' . $h['id']) ?>" style="display:inline;">
                                <?= \App\Core\CSRF::field() ?>
                                <?php if ($h['is_active']): ?>
                                    <button type="submit" class="btn btn-outline-danger btn-sm">Deactivate</button>
                                <?php else: ?>
                                    <button type="submit" class="btn btn-primary btn-sm">Activate</button>
                                <?php endif; ?>
                            </form>
                        <?php endif; ?>
                    </td>
                </tr>
                <?php endforeach; ?>
                <?php if (empty($history)): ?>
                    <tr><td colspan="6" class="text-center" style="color: #6c757d;">No imports yet.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>