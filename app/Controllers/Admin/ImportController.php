<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Auth;
use App\Core\CSRF;
use App\Core\CsvImporter;
use App\Core\Database;
use App\Core\View;

final class ImportController
{
    public function index(): void
    {
        Auth::requireRole('admin');
        
        $history = Database::connection()->query("
            SELECT h.*, u.name as admin_name 
            FROM import_history h JOIN users u ON u.id = h.admin_id 
            ORDER BY h.created_at DESC LIMIT 20
        ")->fetchAll();

        $importErrors = $_SESSION['import_errors'] ?? [];
        unset($_SESSION['import_errors']);

        $createdLookups = $_SESSION['created_lookups'] ?? [];
        unset($_SESSION['created_lookups']);

        $title = 'Import CSV Data';
        $content = View::render('admin.import', [
            'history' => $history, 'importErrors' => $importErrors, 'createdLookups' => $createdLookups
        ]);
        require BASE_PATH . '/app/Views/layouts/main.php';
    }

        public function view(int $id): void
    {
        Auth::requireRole('admin');
        $pdo = Database::connection();

        $stmt = $pdo->prepare("SELECT h.*, u.name as admin_name FROM import_history h JOIN users u ON u.id = h.admin_id WHERE h.id = ?");
        $stmt->execute([$id]);
        $log = $stmt->fetch(\PDO::FETCH_ASSOC);

        if (!$log) {
            flash('error', 'Import log not found.');
            redirect('admin/import');
        }

        // Fetch ALL sample data based on type (Removed LIMIT 10)
        $sampleData = [];
        if ($log['type'] === 'monthly_arrivals') {
            $stmt = $pdo->prepare("SELECT year, month, arrivals FROM monthly_arrivals WHERE import_id = ? ORDER BY year, month");
            $stmt->execute([$id]);
            $sampleData = $stmt->fetchAll(\PDO::FETCH_ASSOC);
        } elseif ($log['type'] === 'arrivals_by_nationality') {
            $stmt = $pdo->prepare("SELECT year, country_id, arrivals FROM arrivals_by_nationality WHERE import_id = ? ORDER BY year DESC, arrivals DESC");
            $stmt->execute([$id]);
            $sampleData = $stmt->fetchAll(\PDO::FETCH_ASSOC);
        } elseif ($log['type'] === 'arrivals_by_purpose') {
            $stmt = $pdo->prepare("SELECT year, purpose_id, arrivals FROM arrivals_by_purpose WHERE import_id = ? ORDER BY year DESC, arrivals DESC");
            $stmt->execute([$id]);
            $sampleData = $stmt->fetchAll(\PDO::FETCH_ASSOC);
        } elseif ($log['type'] === 'destination_demand') {
            $stmt = $pdo->prepare("SELECT destination_id, year, arrivals FROM destination_demand WHERE import_id = ? ORDER BY year DESC, arrivals DESC");
            $stmt->execute([$id]);
            $sampleData = $stmt->fetchAll(\PDO::FETCH_ASSOC);
        } elseif ($log['type'] === 'fx_earnings') {
            $stmt = $pdo->prepare("SELECT fiscal_year, earnings_npr, pct_gdp FROM fx_earnings WHERE import_id = ? ORDER BY fiscal_year DESC");
            $stmt->execute([$id]);
            $sampleData = $stmt->fetchAll(\PDO::FETCH_ASSOC);
        }

        $title = 'View Import: ' . $log['filename'];
        $content = View::render('admin.import_view', ['log' => $log, 'sampleData' => $sampleData]);
        require BASE_PATH . '/app/Views/layouts/main.php';
    }

    public function toggle(int $id): void
    {
        Auth::requireRole('admin');
        CSRF::checkOrAbort($_POST['_csrf'] ?? null);

        $pdo = Database::connection();
        $stmt = $pdo->prepare("SELECT type, is_active FROM import_history WHERE id = ?");
        $stmt->execute([$id]);
        $log = $stmt->fetch();

        if ($log) {
            if ($log['type'] === 'destination_demand') {
                flash('error', 'The Destination Demand CSV cannot be deactivated.');
            } else {
                $newStatus = $log['is_active'] ? 0 : 1;
                $stmt = $pdo->prepare("UPDATE import_history SET is_active = ? WHERE id = ?");
                $stmt->execute([$newStatus, $id]);
                flash('success', 'Import status updated.');
            }
        }
        redirect('admin/import');
    }

    public function upload(): void
    {
        Auth::requireRole('admin');
        CSRF::checkOrAbort($_POST['_csrf'] ?? null);

        if (empty($_FILES['csv_file']) || $_FILES['csv_file']['error'] !== UPLOAD_ERR_OK) {
            flash('error', 'Please upload a valid file.');
            redirect('admin/import');
        }

        $type = $_POST['import_type'] ?? '';
        $file = $_FILES['csv_file'];

        if (pathinfo($file['name'], PATHINFO_EXTENSION) !== 'csv') {
            flash('error', 'Only .csv files are allowed.');
            redirect('admin/import');
        }

        $uploadDir = config('uploads.path');
        if (!is_dir($uploadDir)) mkdir($uploadDir, 0777, true);
        
        $dest = $uploadDir . '/' . uniqid() . '_' . basename($file['name']);
        move_uploaded_file($file['tmp_name'], $dest);

        $result = CsvImporter::import($dest, $type, Auth::id());

        if ($result['success']) {
            flash('success', "Import complete! Inserted: {$result['inserted']}, Failed: {$result['failed']}.");
            if (!empty($result['errors'])) {
                $_SESSION['import_errors'] = $result['errors'];
            }
            if (!empty($result['created_lookups'])) {
                $_SESSION['created_lookups'] = $result['created_lookups'];
            }
        } else {
            flash('error', $result['message']);
        }

        unlink($dest);
        redirect('admin/import');
    }
}