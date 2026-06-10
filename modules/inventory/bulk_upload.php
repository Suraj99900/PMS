<?php
ob_start();
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../classes/PmsSession.php';

// Load composer autoloader from root for PhpSpreadsheet
require_once __DIR__ . '/../../vendor/autoload.php';

use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpSpreadsheet\IOFactory;

// Handle template download
if (isset($_GET['template']) && $_GET['template'] === '1') {
    $spreadsheet = new Spreadsheet();
    $sheet = $spreadsheet->getActiveSheet();
    $sheet->setTitle('Bulk Upload Template');
    
    // Headers
    $headers = [
        'Medicine Name',
        'Generic Name',
        'Brand Name',
        'Dosage Form',
        'Strength',
        'HSN Code',
        'Unit',
        'GST Percent',
        'Reorder Level',
        'Batch No',
        'Expiry Date',
        'Quantity',
        'Purchase Rate',
        'Selling Rate',
        'Invoice No',
        'Purchase Date',
        'Vendor Name'
    ];
    
    foreach ($headers as $colIdx => $header) {
        $cellCoordinate = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($colIdx + 1) . '1';
        $sheet->setCellValue($cellCoordinate, $header);
    }
    
    // Sample rows
    $samples = [
        [
            'Paracetamol 650mg', 'Paracetamol', 'Crocin', 'Tablet', '650mg', '30049011', 'Tabs',
            '12.00', '100', 'PRT8872', date('Y-12-31'), '500', '1.20', '2.00', 'INV-1092', date('Y-m-d'), 'Ascent Pharma Ltd'
        ],
        [
            'Amoxicillin 500mg Capsule', 'Amoxicillin', 'Mox 500', 'Capsule', '500mg', '30041010', 'Caps',
            '18.00', '50', 'AMX21029', date('Y-09-30', strtotime('+1 year')), '200', '4.50', '7.50', 'INV-3021', date('Y-m-d'), 'Cipla Distributors'
        ]
    ];
    
    foreach ($samples as $rowIdx => $row) {
        foreach ($row as $colIdx => $val) {
            $cellCoordinate = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($colIdx + 1) . ($rowIdx + 2);
            $sheet->setCellValue($cellCoordinate, $val);
        }
    }
    
    // Formatting: Bold headers and auto-width
    $headerRange = 'A1:' . \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex(count($headers)) . '1';
    $sheet->getStyle($headerRange)->getFont()->setBold(true);
    $sheet->getStyle($headerRange)->getFill()->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)
          ->getStartColor()->setARGB('E2EFDA'); // light green
          
    foreach (range(1, count($headers)) as $colIndex) {
        $sheet->getColumnDimension(\PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($colIndex))->setAutoSize(true);
    }
    
    header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
    header('Content-Disposition: attachment;filename="bulk_medicine_stock_template.xlsx"');
    header('Cache-Control: max-age=0');
    
    ob_clean();
    flush();
    
    $writer = new Xlsx($spreadsheet);
    $writer->save('php://output');
    exit;
}

$pageTitle = 'Bulk Upload Medicines & Stock';
$activeNav = 'inventory';

$feedback = [];
$stats = [
    'processed' => 0,
    'new_medicines' => 0,
    'updated_medicines' => 0,
    'new_stock' => 0,
    'updated_stock' => 0,
    'new_vendors' => 0,
    'errors' => 0
];

// Handle File Upload
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['bulk_excel'])) {
    $file = $_FILES['bulk_excel'];
    
    if ($file['error'] !== UPLOAD_ERR_OK) {
        $feedback[] = ['type' => 'danger', 'msg' => 'Error uploading file. Please try again.'];
    } else {
        $filePath = $file['tmp_name'];
        try {
            $reader = IOFactory::createReaderForFile($filePath);
            $reader->setReadDataOnly(true);
            $spreadsheet = $reader->load($filePath);
            $worksheet = $spreadsheet->getActiveSheet();
            $rows = $worksheet->toArray();
            
            if (empty($rows)) {
                throw new Exception("The uploaded Excel sheet contains no rows.");
            }
            
            // Extract header row
            $rawHeaders = array_shift($rows);
            // Lowercase, trim, and replace spaces with underscore to match variables
            $headers = array_map(function($h) { 
                return strtolower(str_replace([' ', '/'], '_', trim($h ?? ''))); 
            }, $rawHeaders);
            
            if (!in_array('medicine_name', $headers)) {
                throw new Exception('Invalid Excel template format. Column "Medicine Name" is mandatory.');
            }
            
            $headerMap = array_flip($headers);
            $rowNumber = 1;
            
            PmsDB::query("START TRANSACTION");
            
            foreach ($rows as $row) {
                $rowNumber++;
                
                $val = function($colName) use ($row, $headerMap) {
                    $idx = $headerMap[$colName] ?? -1;
                    return $idx !== -1 ? trim($row[$idx] ?? '') : '';
                };
                
                $medName = $val('medicine_name');
                if (empty($medName)) {
                    continue; // Skip empty row
                }
                
                $stats['processed']++;
                
                $genericName = $val('generic_name');
                $brandName   = $val('brand_name');
                $dosageForm  = $val('dosage_form') ?: 'Tablet';
                $strength    = $val('strength');
                $hsnCode     = $val('hsn_code');
                $unit        = $val('unit') ?: 'Nos';
                $gstPercent  = floatval($val('gst_percent') ?: 0);
                $reorderLvl  = intval($val('reorder_level') ?: 0);
                
                // 1. Resolve or Create Medicine
                $medNameE = PmsDB::escape($medName);
                $dosageE = PmsDB::escape($dosageForm);
                $strengthE = PmsDB::escape($strength);
                
                $existingMed = PmsDB::fetchOne("
                    SELECT id FROM pms_medicines 
                    WHERE name = '{$medNameE}' AND dosage_form = '{$dosageE}' AND strength = '{$strengthE}' AND is_active = 1
                ");
                
                if ($existingMed) {
                    $medId = intval($existingMed['id']);
                    // Update details
                    $genericE = PmsDB::escape($genericName);
                    $brandE   = PmsDB::escape($brandName);
                    $hsnE     = PmsDB::escape($hsnCode);
                    $unitE    = PmsDB::escape($unit);
                    
                    PmsDB::query("
                        UPDATE pms_medicines 
                        SET generic_name = '{$genericE}', brand_name = '{$brandE}', hsn_code = '{$hsnE}', unit = '{$unitE}'
                        WHERE id = {$medId}
                    ");
                    $stats['updated_medicines']++;
                } else {
                    // Create new medicine
                    $genericE = PmsDB::escape($genericName);
                    $brandE   = PmsDB::escape($brandName);
                    $hsnE     = PmsDB::escape($hsnCode);
                    $unitE    = PmsDB::escape($unit);
                    
                    PmsDB::query("
                        INSERT INTO pms_medicines (name, generic_name, brand_name, dosage_form, strength, hsn_code, unit, gst_percent, reorder_level, is_active)
                        VALUES ('{$medNameE}', '{$genericE}', '{$brandE}', '{$dosageE}', '{$strengthE}', '{$hsnE}', '{$unitE}', {$gstPercent}, {$reorderLvl}, 1)
                    ");
                    $medId = PmsDB::lastInsertId();
                    $stats['new_medicines']++;
                }
                
                // 2. Resolve Stock Batch
                $batchNo      = $val('batch_no');
                $expiryDate   = $val('expiry_date');
                if (is_numeric($expiryDate)) {
                    try {
                        $expiryDate = \PhpOffice\PhpSpreadsheet\Shared\Date::excelToDateTimeObject($expiryDate)->format('Y-m-d');
                    } catch (Exception $e) { $expiryDate = date('Y-m-d', strtotime((string)$expiryDate)); }
                } elseif (!empty($expiryDate)) {
                    $expiryDate = date('Y-m-d', strtotime($expiryDate));
                }
                
                $qty          = intval($val('quantity') ?: 0);
                $purchaseRate = floatval($val('purchase_rate') ?: 0);
                $sellingRate  = floatval($val('selling_rate') ?: 0);
                $invoiceNo    = $val('invoice_no');
                
                $purchaseDate = $val('purchase_date') ?: date('Y-m-d');
                if (is_numeric($purchaseDate)) {
                    try {
                        $purchaseDate = \PhpOffice\PhpSpreadsheet\Shared\Date::excelToDateTimeObject($purchaseDate)->format('Y-m-d');
                    } catch (Exception $e) { $purchaseDate = date('Y-m-d'); }
                } elseif (!empty($purchaseDate)) {
                    $purchaseDate = date('Y-m-d', strtotime($purchaseDate));
                }

                $vendorName   = $val('vendor_name');
                
                if (!empty($batchNo) && !empty($expiryDate) && $qty >= 0) {
                    $vendorId = 'NULL';
                    if (!empty($vendorName)) {
                        $vendorNameE = PmsDB::escape($vendorName);
                        $existingVendor = PmsDB::fetchOne("SELECT id FROM pms_vendors WHERE name = '{$vendorNameE}' AND is_active = 1");
                        if ($existingVendor) {
                            $vendorId = intval($existingVendor['id']);
                        } else {
                            // Create vendor
                            PmsDB::query("INSERT INTO pms_vendors (name, contact_person, email, phone, address, is_active) VALUES ('{$vendorNameE}', 'Bulk Upload', '', '', '', 1)");
                            $vendorId = PmsDB::lastInsertId();
                            $stats['new_vendors']++;
                        }
                    }
                    
                    $batchNoE = PmsDB::escape($batchNo);
                    $expiryE  = PmsDB::escape($expiryDate);
                    $invoiceE = PmsDB::escape($invoiceNo);
                    $purDateE = PmsDB::escape($purchaseDate);
                    
                    // Check if exact batch exists for this medicine
                    $existingStock = PmsDB::fetchOne("
                        SELECT id, quantity FROM pms_stock 
                        WHERE medicine_id = {$medId} AND batch_no = '{$batchNoE}'
                    ");
                    
                    if ($existingStock) {
                        $stockId = intval($existingStock['id']);
                        $newQty = intval($existingStock['quantity']) + $qty;
                        PmsDB::query("
                            UPDATE pms_stock 
                            SET quantity = {$newQty}, purchase_rate = {$purchaseRate}, selling_rate = {$sellingRate}, 
                                vendor_id = {$vendorId}, invoice_no = '{$invoiceE}', purchase_date = '{$purDateE}'
                            WHERE id = {$stockId}
                        ");
                        $stats['updated_stock']++;
                    } else {
                        // Insert new stock batch
                        PmsDB::query("
                            INSERT INTO pms_stock (medicine_id, batch_no, expiry_date, quantity, free_quantity, purchase_rate, disc_percent, selling_rate, vendor_id, invoice_no, purchase_date)
                            VALUES ({$medId}, '{$batchNoE}', '{$expiryE}', {$qty}, 0, {$purchaseRate}, 0.00, {$sellingRate}, {$vendorId}, '{$invoiceE}', '{$purDateE}')
                        ");
                        $stats['new_stock']++;
                    }
                    
                    // Update base rates in medicines table
                    PmsDB::query("
                        UPDATE pms_medicines 
                        SET purchase_rate = {$purchaseRate}, selling_rate = {$sellingRate} 
                        WHERE id = {$medId}
                    ");
                }
            }
            
            PmsDB::query("COMMIT");
            $feedback[] = [
                'type' => 'success',
                'msg' => "Bulk import completed successfully! Processed {$stats['processed']} rows. Created {$stats['new_medicines']} new medicines, updated {$stats['updated_medicines']} existing. Added {$stats['new_stock']} new stock batches, updated {$stats['updated_stock']} existing batches. Created {$stats['new_vendors']} new vendors."
            ];
        } catch (Exception $e) {
            PmsDB::query("ROLLBACK");
            $feedback[] = ['type' => 'danger', 'msg' => 'Excel processing failed: ' . $e->getMessage()];
        }
    }
}

require_once __DIR__ . '/../../includes/layout.header.php';
?>

<div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:14px">
  <div style="display:flex;align-items:center;gap:12px">
    <a href="index.php" class="btn btn-secondary btn-sm">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="width:14px;height:14px"><line x1="19" y1="12" x2="5" y2="12"/><polyline points="12 19 5 12 12 5"/></svg>
      Back to Inventory
    </a>
    <h2 class="topbar-title" style="margin:0">Bulk Upload Inventory (Excel)</h2>
  </div>
  <div>
    <a href="?template=1" class="btn btn-success btn-sm">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="width:14px;height:14px"><path d="M21 15v4a2 2 0 01-2 2H5a2 2 0 01-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/></svg>
      Download Excel Template (.xlsx)
    </a>
  </div>
</div>

<?php foreach ($feedback as $f): ?>
  <div class="alert alert-<?= $f['type'] ?>"><?= htmlspecialchars($f['msg']) ?></div>
<?php endforeach; ?>

<div style="display:grid;grid-template-columns:1.5fr 1fr;gap:20px;align-items:start">
  
  <!-- Upload card -->
  <div class="card">
    <div class="card-title" style="margin-bottom:14px">Upload Excel File</div>
    <form method="POST" enctype="multipart/form-data">
      <div class="form-group">
        <label class="form-label">Select Excel File (.xlsx)</label>
        <input type="file" name="bulk_excel" class="form-control" accept=".xlsx" required>
        <div class="form-text">Ensure the columns exactly match the downloaded template. Supported format: <code>.xlsx</code></div>
      </div>
      <button type="submit" class="btn btn-primary btn-block" style="margin-top:20px">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="width:16px;height:16px"><path d="M21 15v4a2 2 0 01-2 2H5a2 2 0 01-2-2v-4"/><polyline points="17 8 12 3 7 8"/><line x1="12" y1="3" x2="12" y2="15"/></svg>
        Process Bulk Import
      </button>
    </form>
  </div>

  <!-- Instructions card -->
  <div class="card">
    <div class="card-title" style="margin-bottom:14px">Excel Formatting Guide</div>
    <div style="font-size:.82rem;line-height:1.6;color:var(--text-secondary)">
      <p style="margin-bottom:10px">Follow these rules to avoid data parsing issues:</p>
      <ul style="padding-left:20px;margin-bottom:14px">
        <li><strong>Medicine Name</strong> (Required): The full name of the medicine, e.g. <i>Paracetamol 650mg</i>.</li>
        <li><strong>Dosage Form</strong>: e.g. <i>Tablet</i>, <i>Capsule</i>, <i>Syrup</i>. Default is <i>Tablet</i>.</li>
        <li><strong>Unit</strong>: Package description, e.g. <i>Tabs</i>, <i>Strips</i>. Default is <i>Nos</i>.</li>
        <li><strong>GST Percent</strong>: Decimal tax rate, e.g. <i>12.00</i> or <i>18.00</i>.</li>
        <li><strong>Expiry Date</strong>: Format must be: <code>YYYY-MM-DD</code> (e.g. <code>2027-12-31</code>).</li>
        <li><strong>Purchase Date</strong>: Format must be: <code>YYYY-MM-DD</code> (e.g. <code>2026-06-10</code>).</li>
        <li><strong>Vendor Name</strong>: Name of the supplier. If the vendor does not exist, it will be auto-registered.</li>
      </ul>
      <div style="background:var(--bg);padding:10px 14px;border-radius:var(--r);font-size:.78rem;color:var(--text-primary)">
        <strong>Note:</strong> If the medicine name, dosage form, and strength match an existing record, the system will update the drug's properties and add the new stock to that existing medicine rather than duplicating it.
      </div>
    </div>
  </div>

</div>

<?php require_once __DIR__ . '/../../includes/layout.footer.php'; ?>
