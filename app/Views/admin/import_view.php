<div class="container" style="padding-top: 2rem;">
    <div style="display: flex; justify-content: space-between; align-items: start; margin-bottom: 1.5rem; flex-wrap: wrap; gap: 1rem;">
        <div>
            <h1 style="font-family: Georgia, serif; color: #192b25; margin: 0;">Import Details</h1>
            <p style="color: #6c757d; margin-top: 0.5rem; margin-bottom: 0;">
                File: <strong><?= e($log['filename']) ?></strong> 
                | Uploaded: <?= e($log['created_at']) ?> by <?= e($log['admin_name']) ?>
            </p>
            
            <!-- Status Badge -->
            <div style="margin-top: 0.5rem;">
                <span style="font-weight: 600; font-size: 14px;">Current Status: </span>
                <?php if ($log['is_active']): ?>
                    <span style="background: #d1e7dd; color: #0f5132; padding: 4px 10px; border-radius: 4px; font-size: 13px; font-weight: bold;">Active (In Use)</span>
                <?php else: ?>
                    <span style="background: #f8d7da; color: #842029; padding: 4px 10px; border-radius: 4px; font-size: 13px; font-weight: bold;">Inactive (Not Used)</span>
                <?php endif; ?>
            </div>
        </div>
        
        <div class="d-flex gap-2">
            <a href="<?= url('admin/import') ?>" class="btn btn-outline">← Back to Imports</a>
            
            <!-- The Activate/Deactivate Button -->
            <?php if ($log['type'] !== 'destination_demand'): ?>
                <form method="post" action="<?= url('admin/import/toggle/' . $log['id']) ?>" style="display:inline;">
                    <?= \App\Core\CSRF::field() ?>
                    <?php if ($log['is_active']): ?>
                        <button type="submit" class="btn btn-outline-danger" onclick="return confirm('Are you sure you want to deactivate this data? It will be excluded from reports.');">
                            Deactivate This Data
                        </button>
                    <?php else: ?>
                        <button type="submit" class="btn btn-primary" onclick="return confirm('Are you sure you want to activate this data? It will be included in reports.');">
                            Activate This Data
                        </button>
                    <?php endif; ?>
                </form>
            <?php else: ?>
                <span style="color: #6c757d; font-size: 13px; align-self: center; font-style: italic;">
                    (Destination Demand cannot be deactivated)
                </span>
            <?php endif; ?>
        </div>
    </div>

    <div class="card">
        <h3>Sample Data (Latest 10 Rows)</h3>
        <p style="color: #6c757d; font-size: 13px;">This shows a preview of the data imported from this CSV.</p>
        
        <div style="overflow-x: auto;">
            <table class="table" style="margin-top: 1rem;">
                <thead>
                    <?php if (!empty($sampleData)): ?>
                    <tr style="background: #f8f9fa;">
                        <?php foreach (array_keys($sampleData[0]) as $col): ?>
                            <th><?= ucfirst(str_replace('_', ' ', $col)) ?></th>
                        <?php endforeach; ?>
                    </tr>
                    <?php endif; ?>
                </thead>
                <tbody>
                    <?php foreach ($sampleData as $row): ?>
                    <tr>
                        <?php foreach ($row as $val): ?>
                            <td><?= e((string)$val) ?></td>
                        <?php endforeach; ?>
                    </tr>
                    <?php endforeach; ?>
                    <?php if (empty($sampleData)): ?>
                        <tr><td colspan="10" class="text-center" style="color: #6c757d;">No data found for this import.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>