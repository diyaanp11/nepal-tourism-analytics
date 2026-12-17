<?php
declare(strict_types=1);

namespace App\Core;

use PDO;
use Exception;

final class CsvImporter
{
    public static function import(string $filePath, string $type, int $adminId): array
    {
        $handle = fopen($filePath, 'r');
        if ($handle === false) {
            return ['success' => false, 'message' => 'Cannot open file.'];
        }

        $pdo = Database::connection();
        $currentYear = (int)date('Y');
        $errors = [];
        $createdLookups = [];
        $success = 0;
        $failed = 0;
        $lineNum = 0;

        $expectedHeaders = [
            'monthly_arrivals'        => ['year', 'month', 'arrivals'],
            'arrivals_by_nationality' => ['year', 'country', 'arrivals'],
            'arrivals_by_purpose'     => ['year', 'purpose', 'arrivals'],
            'destination_demand'      => ['destination_slug', 'destination_name', 'region_name', 'year', 'arrivals'],
            'fx_earnings'             => ['fiscal_year', 'earnings_npr', 'pct_merchandise_exports', 'pct_goods_services', 'pct_fx_reserves', 'pct_gdp']
        ];

        if (!isset($expectedHeaders[$type])) {
            fclose($handle);
            return ['success' => false, 'message' => 'Invalid import type.'];
        }

        $header = fgetcsv($handle, 0, ',', '"', '\\');
        $lineNum++;
        if (!$header) {
            fclose($handle);
            return ['success' => false, 'message' => 'File is empty.'];
        }

        $header[0] = preg_replace('/^\xEF\xBB\xBF/', '', $header[0]);
        $header = array_map('strtolower', array_map('trim', $header));

        if ($header !== $expectedHeaders[$type]) {
            fclose($handle);
            return ['success' => false, 'message' => 'Header mismatch. Expected: ' . implode(',', $expectedHeaders[$type])];
        }

        $pdo->beginTransaction();

        try {
            $cleanFilename = preg_replace('/^[a-zA-Z0-9]+_/', '', basename($filePath));
            $log = $pdo->prepare("INSERT INTO import_history (admin_id, filename, type, rows_total, rows_accepted, rows_rejected, status) VALUES (?, ?, ?, 0, 0, 0, 'success')");
            $log->execute([$adminId, $cleanFilename, $type]);
            $importId = (int)$pdo->lastInsertId();

            while (($row = fgetcsv($handle, 0, ',', '"', '\\')) !== false) {
                $lineNum++;
                
                if (count($row) === 1 && empty($row[0])) continue;

                if (count($row) !== count($expectedHeaders[$type])) {
                    $msg = "Line {$lineNum}: Expected " . count($expectedHeaders[$type]) . " columns, got " . count($row);
                    $errors[] = $msg;
                    self::logRejection($adminId, $msg);
                    $failed++;
                    continue;
                }

                $data = array_combine($expectedHeaders[$type], array_map('trim', $row));

                if ($type === 'fx_earnings') {
                    $fy = $data['fiscal_year'];
                    // FIX: Multiply by 1,000,000 because the CSV is in Millions
                    $earnings = (float)$data['earnings_npr'] * 1000000; 
                    
                    if (empty($fy) || !is_numeric($data['earnings_npr'])) {
                        $msg = "Line {$lineNum}: Invalid fiscal year or earnings value.";
                        $errors[] = $msg; self::logRejection($adminId, $msg); $failed++; continue;
                    }
                    
                    $stmt = $pdo->prepare("INSERT INTO fx_earnings (fiscal_year, earnings_npr, pct_merchandise_exports, pct_goods_services, pct_fx_reserves, pct_gdp, import_id) VALUES (?, ?, ?, ?, ?, ?, ?) ON DUPLICATE KEY UPDATE earnings_npr = VALUES(earnings_npr), pct_merchandise_exports = VALUES(pct_merchandise_exports), pct_goods_services = VALUES(pct_goods_services), pct_fx_reserves = VALUES(pct_fx_reserves), pct_gdp = VALUES(pct_gdp), import_id = VALUES(import_id)");
                    $stmt->execute([
                        $fy, $earnings, 
                        !empty($data['pct_merchandise_exports']) ? (float)$data['pct_merchandise_exports'] : null,
                        !empty($data['pct_goods_services']) ? (float)$data['pct_goods_services'] : null,
                        !empty($data['pct_fx_reserves']) ? (float)$data['pct_fx_reserves'] : null,
                        !empty($data['pct_gdp']) ? (float)$data['pct_gdp'] : null,
                        $importId
                    ]);
                    $success++;
                    continue;
                }

                $year = $data['year'];
                $month = $data['month'] ?? null;
                $arrivals = $data['arrivals'];

                if (!preg_match('/^\d{4}$/', $year) || (int)$year < 1990 || (int)$year > $currentYear) {
                    $msg = "Line {$lineNum}: Invalid year '{$year}' (must be 1990-{$currentYear}).";
                    $errors[] = $msg; self::logRejection($adminId, $msg); $failed++; continue;
                }
                
                if ($month !== null && (!filter_var($month, FILTER_VALIDATE_INT) || (int)$month < 1 || (int)$month > 12)) {
                    $msg = "Line {$lineNum}: Invalid month '{$month}' (must be 1-12).";
                    $errors[] = $msg; self::logRejection($adminId, $msg); $failed++; continue;
                }

                $arrivalsValid = filter_var($arrivals, FILTER_VALIDATE_INT);
                if ($arrivalsValid === false || (int)$arrivals < 0) {
                    $msg = "Line {$lineNum}: Invalid arrivals '{$arrivals}' (must be whole number >= 0).";
                    $errors[] = $msg; self::logRejection($adminId, $msg); $failed++; continue;
                }

                if ($type === 'monthly_arrivals') {
                    $stmt = $pdo->prepare("INSERT INTO monthly_arrivals (year, month, arrivals, import_id) VALUES (?, ?, ?, ?) ON DUPLICATE KEY UPDATE arrivals = VALUES(arrivals), import_id = VALUES(import_id)");
                    $stmt->execute([(int)$year, (int)$month, (int)$arrivals, $importId]);
                    $success++;
                } 
                elseif ($type === 'arrivals_by_nationality') {
                    $countryName = $data['country'];
                    if (empty($countryName)) {
                        $msg = "Line {$lineNum}: Empty country name.";
                        $errors[] = $msg; self::logRejection($adminId, $msg); $failed++; continue;
                    }
                    $cStmt = $pdo->prepare("SELECT id FROM countries WHERE LOWER(name) = LOWER(?)");
                    $cStmt->execute([$countryName]);
                    $countryId = $cStmt->fetchColumn();
                    if (!$countryId) {
                        $insC = $pdo->prepare("INSERT INTO countries (name) VALUES (?)");
                        $insC->execute([$countryName]);
                        $countryId = $pdo->lastInsertId();
                        $createdLookups[] = "Country: {$countryName}";
                        self::logLookupCreation($adminId, "Country: {$countryName}");
                    }
                    $stmt = $pdo->prepare("INSERT INTO arrivals_by_nationality (year, country_id, arrivals, import_id) VALUES (?, ?, ?, ?) ON DUPLICATE KEY UPDATE arrivals = VALUES(arrivals), import_id = VALUES(import_id)");
                    $stmt->execute([(int)$year, $countryId, (int)$arrivals, $importId]);
                    $success++;
                }
                elseif ($type === 'arrivals_by_purpose') {
                    $purpose = $data['purpose'];
                    if (empty($purpose)) {
                        $msg = "Line {$lineNum}: Empty purpose.";
                        $errors[] = $msg; self::logRejection($adminId, $msg); $failed++; continue;
                    }
                    $pStmt = $pdo->prepare("SELECT id FROM purposes WHERE LOWER(name) = LOWER(?)");
                    $pStmt->execute([$purpose]);
                    $purposeId = $pStmt->fetchColumn();
                    if (!$purposeId) {
                        $insP = $pdo->prepare("INSERT INTO purposes (name) VALUES (?)");
                        $insP->execute([ucfirst(strtolower($purpose))]);
                        $purposeId = $pdo->lastInsertId();
                        $createdLookups[] = "Purpose: {$purpose}";
                        self::logLookupCreation($adminId, "Purpose: {$purpose}");
                    }
                    $stmt = $pdo->prepare("INSERT INTO arrivals_by_purpose (year, purpose_id, arrivals, import_id) VALUES (?, ?, ?, ?) ON DUPLICATE KEY UPDATE arrivals = VALUES(arrivals), import_id = VALUES(import_id)");
                    $stmt->execute([(int)$year, $purposeId, (int)$arrivals, $importId]);
                    $success++;
                }
                elseif ($type === 'destination_demand') {
                    $slug = trim($data['destination_slug'] ?? '');
                    $name = trim($data['destination_name'] ?? '');
                    $regionName = trim($data['region_name'] ?? '');

                    if (empty($slug) || empty($name)) {
                        $msg = "Line {$lineNum}: Empty destination slug or name.";
                        $errors[] = $msg; self::logRejection($adminId, $msg); $failed++; continue;
                    }
                    $dStmt = $pdo->prepare("
                        SELECT id FROM destinations WHERE slug = ? 
                        UNION SELECT id FROM destinations WHERE LOWER(name) = LOWER(?) 
                        UNION SELECT destination_id FROM destination_aliases WHERE LOWER(alias) = LOWER(?) LIMIT 1
                    ");
                    $dStmt->execute([$slug, $name, $name]);
                    $destId = $dStmt->fetchColumn();

                    if (!$destId) {
                        $regionId = null;
                        if ($regionName) {
                            $rStmt = $pdo->prepare("SELECT id FROM regions WHERE LOWER(name) = LOWER(?)");
                            $rStmt->execute([$regionName]);
                            $regionId = $rStmt->fetchColumn() ?: null;
                            if (!$regionId) {
                                $insR = $pdo->prepare("INSERT INTO regions (name) VALUES (?)");
                                $insR->execute([$regionName]);
                                $regionId = $pdo->lastInsertId();
                                $createdLookups[] = "Region: {$regionName}";
                                self::logLookupCreation($adminId, "Region: {$regionName}");
                            }
                        }
                        $insDest = $pdo->prepare("INSERT INTO destinations (slug, name, region_id, status, created_by) VALUES (?, ?, ?, 'pending', ?)");
                        $insDest->execute([$slug, $name, $regionId, $adminId]);
                        $destId = $pdo->lastInsertId();
                    }
                    $stmt = $pdo->prepare("INSERT INTO destination_demand (destination_id, year, arrivals, import_id) VALUES (?, ?, ?, ?) ON DUPLICATE KEY UPDATE arrivals = VALUES(arrivals), import_id = VALUES(import_id)");
                    $stmt->execute([$destId, (int)$year, (int)$arrivals, $importId]);
                    $success++;
                }
            }

            $status = $failed > 0 ? ($success > 0 ? 'partial' : 'failed') : 'success';
            $updateLog = $pdo->prepare("UPDATE import_history SET rows_total = ?, rows_accepted = ?, rows_rejected = ?, status = ? WHERE id = ?");
            $updateLog->execute([$success + $failed, $success, $failed, $status, $importId]);

            $pdo->commit();
        } catch (Exception $e) {
            $pdo->rollBack();
            fclose($handle);
            return ['success' => false, 'message' => 'Database error during import: ' . $e->getMessage()];
        }

        fclose($handle);

        return ['success' => true, 'inserted' => $success, 'failed' => $failed, 'errors' => array_slice($errors, 0, 10), 'created_lookups' => $createdLookups];
    }

    private static function logRejection(int $adminId, string $reason): void
    {
        $stmt = Database::connection()->prepare("INSERT INTO system_logs (user_id, action, details) VALUES (?, 'csv_row_rejected', ?)");
        $stmt->execute([$adminId, $reason]);
    }

    private static function logLookupCreation(int $adminId, string $details): void
    {
        $stmt = Database::connection()->prepare("INSERT INTO system_logs (user_id, action, details) VALUES (?, 'lookup_created', ?)");
        $stmt->execute([$adminId, $details]);
    }
}