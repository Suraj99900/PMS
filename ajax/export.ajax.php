<?php
ob_start();
/**
 * PMS Excel Export Handler
 */
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../classes/PmsSession.php';

// Require login
PmsSession::requireLogin();

// Include PHPSpreadsheet
require_once __DIR__ . '/../vendor/autoload.php';

use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;

$type = $_GET['type'] ?? '';
$from = $_GET['from'] ?? date('Y-m-01');
$to   = $_GET['to']   ?? date('Y-m-d');
$fromE = PmsDB::escape($from);
$toE   = PmsDB::escape($to);

if (!$type) {
    die("Invalid export type.");
}

$spreadsheet = new Spreadsheet();
$sheet = $spreadsheet->getActiveSheet();

// Style templates
$headerStyle = [
    'font' => [
        'bold' => true,
        'color' => ['rgb' => 'FFFFFF'],
        'size' => 11,
    ],
    'fill' => [
        'fillType' => Fill::FILL_SOLID,
        'startColor' => ['rgb' => '005EB8'], // Theme Primary Blue
    ],
    'alignment' => [
        'horizontal' => Alignment::HORIZONTAL_CENTER,
        'vertical' => Alignment::VERTICAL_CENTER,
        'wrapText' => true,
    ],
    'borders' => [
        'allBorders' => [
            'borderStyle' => Border::BORDER_THIN,
            'color' => ['rgb' => 'CCCCCC'],
        ],
    ],
];

$titleStyle = [
    'font' => [
        'bold' => true,
        'size' => 14,
        'color' => ['rgb' => '333333'],
    ],
    'alignment' => [
        'horizontal' => Alignment::HORIZONTAL_LEFT,
        'vertical' => Alignment::VERTICAL_CENTER,
    ],
];

$borderStyle = [
    'borders' => [
        'allBorders' => [
            'borderStyle' => Border::BORDER_THIN,
            'color' => ['rgb' => 'E0E0E0'],
        ],
    ],
];

switch ($type) {
    case 'doctors':
        $filename = "doctor_list_" . date('Ymd') . ".xlsx";
        $sheet->setTitle("Doctors");
        
        // Title block
        $sheet->mergeCells("A1:E1");
        $sheet->setCellValue("A1", "PRESCRIPTION DOCTOR DIRECTORY");
        $sheet->getStyle("A1:E1")->applyFromArray($titleStyle);
        $sheet->getRowDimension(1)->setRowHeight(35);
        
        // Headers
        $headers = ["ID", "Doctor Name", "Specialty", "Phone Number", "License / Registration No"];
        $sheet->fromArray($headers, null, "A3");
        $sheet->getStyle("A3:E3")->applyFromArray($headerStyle);
        $sheet->getRowDimension(3)->setRowHeight(25);
        
        // Data
        $doctors = PmsDB::fetchAll("SELECT id, name, specialty, phone, license_no FROM pms_doctors WHERE is_active=1 ORDER BY name");
        $rowIdx = 4;
        foreach ($doctors as $d) {
            $sheet->setCellValue("A{$rowIdx}", $d['id']);
            $sheet->setCellValue("B{$rowIdx}", $d['name']);
            $sheet->setCellValue("C{$rowIdx}", $d['specialty'] ?: 'General');
            $sheet->setCellValue("D{$rowIdx}", $d['phone'] ?: 'N/A');
            $sheet->setCellValue("E{$rowIdx}", $d['license_no'] ?: 'N/A');
            
            $sheet->getStyle("A{$rowIdx}:E{$rowIdx}")->applyFromArray($borderStyle);
            $sheet->getStyle("A{$rowIdx}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $rowIdx++;
        }
        
        // Auto-fit columns
        foreach (range('A', 'E') as $col) {
            $sheet->getColumnDimension($col)->setAutoSize(true);
        }
        break;

    case 'patients':
        $filename = "patient_register_" . date('Ymd') . ".xlsx";
        $sheet->setTitle("Patients");
        
        // Title block
        $sheet->mergeCells("A1:G1");
        $sheet->setCellValue("A1", "PATIENT REGISTRATION DATABASE");
        $sheet->getStyle("A1:G1")->applyFromArray($titleStyle);
        $sheet->getRowDimension(1)->setRowHeight(35);
        
        // Headers
        $headers = ["UHID", "Patient Name", "Age", "Gender", "Phone Number", "Address", "Registered Date"];
        $sheet->fromArray($headers, null, "A3");
        $sheet->getStyle("A3:G3")->applyFromArray($headerStyle);
        $sheet->getRowDimension(3)->setRowHeight(25);
        
        // Data
        $patients = PmsDB::fetchAll("SELECT uhid, name, age, gender, phone, address, created_at FROM pms_patients ORDER BY id DESC");
        $rowIdx = 4;
        foreach ($patients as $p) {
            $sheet->setCellValue("A{$rowIdx}", $p['uhid']);
            $sheet->setCellValue("B{$rowIdx}", $p['name']);
            $sheet->setCellValue("C{$rowIdx}", $p['age'] ?: '—');
            $sheet->setCellValue("D{$rowIdx}", $p['gender'] ?: '—');
            $sheet->setCellValue("E{$rowIdx}", $p['phone'] ?: '—');
            $sheet->setCellValue("F{$rowIdx}", $p['address'] ?: '—');
            $sheet->setCellValue("G{$rowIdx}", date('d-M-Y H:i', strtotime($p['created_at'])));
            
            $sheet->getStyle("A{$rowIdx}:G{$rowIdx}")->applyFromArray($borderStyle);
            $sheet->getStyle("A{$rowIdx}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $sheet->getStyle("C{$rowIdx}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $sheet->getStyle("D{$rowIdx}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $rowIdx++;
        }
        
        // Auto-fit columns
        foreach (range('A', 'G') as $col) {
            $sheet->getColumnDimension($col)->setAutoSize(true);
        }
        break;

    case 'inventory':
        $filename = "inventory_overview_" . date('Ymd') . ".xlsx";
        $sheet->setTitle("Inventory");
        
        // Title block
        $sheet->mergeCells("A1:H1");
        $sheet->setCellValue("A1", "CURRENT INVENTORY & STOCK VALUATION");
        $sheet->getStyle("A1:H1")->applyFromArray($titleStyle);
        $sheet->getRowDimension(1)->setRowHeight(35);
        
        // Headers
        $headers = ["Medicine Name", "Generic Name", "Formulation", "Strength", "Stock Quantity", "Unit", "Selling Rate (₹)", "Earliest Expiry"];
        $sheet->fromArray($headers, null, "A3");
        $sheet->getStyle("A3:H3")->applyFromArray($headerStyle);
        $sheet->getRowDimension(3)->setRowHeight(25);
        
        // Data
        $medicines = PmsDB::fetchAll("
            SELECT m.name, m.generic_name, m.dosage_form, m.strength, m.unit,
                   m.selling_rate, COALESCE(s.qty, 0) as stock_qty, s.earliest_expiry
            FROM pms_medicines m
            LEFT JOIN (
                SELECT medicine_id, SUM(quantity) qty, MIN(expiry_date) earliest_expiry
                FROM pms_stock WHERE quantity > 0 GROUP BY medicine_id
            ) s ON m.id = s.medicine_id
            WHERE m.is_active = 1 ORDER BY m.name
        ");
        
        $rowIdx = 4;
        foreach ($medicines as $m) {
            $sheet->setCellValue("A{$rowIdx}", $m['name']);
            $sheet->setCellValue("B{$rowIdx}", $m['generic_name'] ?: '—');
            $sheet->setCellValue("C{$rowIdx}", $m['dosage_form'] ?: '—');
            $sheet->setCellValue("D{$rowIdx}", $m['strength'] ?: '—');
            $sheet->setCellValue("E{$rowIdx}", $m['stock_qty']);
            $sheet->setCellValue("F{$rowIdx}", $m['unit']);
            $sheet->setCellValue("G{$rowIdx}", floatval($m['selling_rate']));
            $sheet->setCellValue("H{$rowIdx}", $m['earliest_expiry'] ? date('d-M-Y', strtotime($m['earliest_expiry'])) : '—');
            
            $sheet->getStyle("A{$rowIdx}:H{$rowIdx}")->applyFromArray($borderStyle);
            $sheet->getStyle("E{$rowIdx}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
            $sheet->getStyle("G{$rowIdx}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
            $sheet->getStyle("G{$rowIdx}")->getNumberFormat()->setFormatCode('₹#,##0.00');
            $rowIdx++;
        }
        
        // Auto-fit columns
        foreach (range('A', 'H') as $col) {
            $sheet->getColumnDimension($col)->setAutoSize(true);
        }
        break;

    case 'mis_sales':
        $filename = "sales_report_{$from}_to_{$to}.xlsx";
        $sheet->setTitle("Sales Report");
        
        // Title block
        $sheet->mergeCells("A1:H1");
        $sheet->setCellValue("A1", "SALES TRANSACTIONS REPORT ({$from} to {$to})");
        $sheet->getStyle("A1:H1")->applyFromArray($titleStyle);
        $sheet->getRowDimension(1)->setRowHeight(35);
        
        // Headers
        $headers = ["Bill No", "Patient Name", "Dispense Date", "Payment Mode", "Sub Total (₹)", "Discount (₹)", "Tax (GST ₹)", "Grand Total (₹)"];
        $sheet->fromArray($headers, null, "A3");
        $sheet->getStyle("A3:H3")->applyFromArray($headerStyle);
        $sheet->getRowDimension(3)->setRowHeight(25);
        
        // Data
        $sales = PmsDB::fetchAll("
            SELECT bill_no, patient_name, dispense_date, payment_mode, sub_total, discount, tax_total, grand_total
            FROM pms_dispense
            WHERE DATE(dispense_date) BETWEEN '{$fromE}' AND '{$toE}' AND status='completed'
            ORDER BY dispense_date ASC
        ");
        
        $rowIdx = 4;
        foreach ($sales as $s) {
            $sheet->setCellValue("A{$rowIdx}", $s['bill_no']);
            $sheet->setCellValue("B{$rowIdx}", $s['patient_name'] ?: 'Walk-in');
            $sheet->setCellValue("C{$rowIdx}", date('d-M-Y H:i', strtotime($s['dispense_date'])));
            $sheet->setCellValue("D{$rowIdx}", ucfirst($s['payment_mode']));
            $sheet->setCellValue("E{$rowIdx}", floatval($s['sub_total']));
            $sheet->setCellValue("F{$rowIdx}", floatval($s['discount']));
            $sheet->setCellValue("G{$rowIdx}", floatval($s['tax_total']));
            $sheet->setCellValue("H{$rowIdx}", floatval($s['grand_total']));
            
            $sheet->getStyle("A{$rowIdx}:H{$rowIdx}")->applyFromArray($borderStyle);
            $sheet->getStyle("E{$rowIdx}:H{$rowIdx}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
            $sheet->getStyle("E{$rowIdx}")->getNumberFormat()->setFormatCode('#,##0.00');
            $sheet->getStyle("F{$rowIdx}")->getNumberFormat()->setFormatCode('#,##0.00');
            $sheet->getStyle("G{$rowIdx}")->getNumberFormat()->setFormatCode('#,##0.00');
            $sheet->getStyle("H{$rowIdx}")->getNumberFormat()->setFormatCode('#,##0.00');
            $rowIdx++;
        }
        
        // Footer Sums
        $sheet->setCellValue("A{$rowIdx}", "TOTALS");
        $sheet->mergeCells("A{$rowIdx}:D{$rowIdx}");
        $sheet->setCellValue("E{$rowIdx}", "=SUM(E4:E" . ($rowIdx - 1) . ")");
        $sheet->setCellValue("F{$rowIdx}", "=SUM(F4:F" . ($rowIdx - 1) . ")");
        $sheet->setCellValue("G{$rowIdx}", "=SUM(G4:G" . ($rowIdx - 1) . ")");
        $sheet->setCellValue("H{$rowIdx}", "=SUM(H4:H" . ($rowIdx - 1) . ")");
        
        $footStyle = $headerStyle;
        $footStyle['fill']['startColor']['rgb'] = 'E6F4EA'; // Soft green summary fill
        $footStyle['font']['color']['rgb'] = '2E7D32';
        
        $sheet->getStyle("A{$rowIdx}:H{$rowIdx}")->applyFromArray($footStyle);
        $sheet->getStyle("E{$rowIdx}:H{$rowIdx}")->getNumberFormat()->setFormatCode('#,##0.00');
        $sheet->getRowDimension($rowIdx)->setRowHeight(25);
        
        // Auto-fit columns
        foreach (range('A', 'H') as $col) {
            $sheet->getColumnDimension($col)->setAutoSize(true);
        }
        break;

    case 'mis_purchases':
        $filename = "purchases_report_{$from}_to_{$to}.xlsx";
        $sheet->setTitle("Purchases Report");
        
        $vendorId = (int)($_GET['vendor_id'] ?? 0);
        $search   = PmsDB::escape(trim($_GET['q'] ?? ''));
        
        $where = "WHERE 1=1";
        if ($from) {
            $where .= " AND (s.purchase_date BETWEEN '{$fromE}' AND '{$toE}' OR (s.purchase_date IS NULL AND DATE(s.created_at) BETWEEN '{$fromE}' AND '{$toE}'))";
        }
        if ($vendorId) {
            $where .= " AND s.vendor_id = {$vendorId}";
        }
        if ($search) {
            $where .= " AND (m.name LIKE '%{$search}%' OR s.batch_no LIKE '%{$search}%' OR s.invoice_no LIKE '%{$search}%')";
        }
        
        // Title block
        $sheet->mergeCells("A1:J1");
        $sheet->setCellValue("A1", "GOODS RECEIPTS & PURCHASES REPORT ({$from} to {$to})");
        $sheet->getStyle("A1:J1")->applyFromArray($titleStyle);
        $sheet->getRowDimension(1)->setRowHeight(35);
        
        // Headers
        $headers = ["Receipt Date", "Vendor Name", "Invoice No", "Medicine Name", "Batch No", "Expiry Date", "Quantity", "Free Qty", "Purchase Rate (₹)", "Disc %"];
        $sheet->fromArray($headers, null, "A3");
        $sheet->getStyle("A3:J3")->applyFromArray($headerStyle);
        $sheet->getRowDimension(3)->setRowHeight(25);
        
        // Data
        $purchases = PmsDB::fetchAll("
            SELECT s.purchase_date, v.name as vendor_name, s.invoice_no, m.name as medicine_name, 
                   s.batch_no, s.expiry_date, s.quantity, s.free_quantity, s.purchase_rate, s.disc_percent
            FROM pms_stock s
            JOIN pms_medicines m ON s.medicine_id = m.id
            LEFT JOIN pms_vendors v ON s.vendor_id = v.id
            {$where}
            ORDER BY s.purchase_date ASC
        ");
        
        $rowIdx = 4;
        foreach ($purchases as $p) {
            $date = $p['purchase_date'] ? date('d-M-Y', strtotime($p['purchase_date'])) : '—';
            $sheet->setCellValue("A{$rowIdx}", $date);
            $sheet->setCellValue("B{$rowIdx}", $p['vendor_name'] ?: '—');
            $sheet->setCellValue("C{$rowIdx}", $p['invoice_no'] ?: '—');
            $sheet->setCellValue("D{$rowIdx}", $p['medicine_name']);
            $sheet->setCellValue("E{$rowIdx}", $p['batch_no']);
            $sheet->setCellValue("F{$rowIdx}", $p['expiry_date'] ? date('d-M-Y', strtotime($p['expiry_date'])) : '—');
            $sheet->setCellValue("G{$rowIdx}", (int)$p['quantity']);
            $sheet->setCellValue("H{$rowIdx}", (int)$p['free_quantity']);
            $sheet->setCellValue("I{$rowIdx}", floatval($p['purchase_rate']));
            $sheet->setCellValue("J{$rowIdx}", floatval($p['disc_percent']));
            
            $sheet->getStyle("A{$rowIdx}:J{$rowIdx}")->applyFromArray($borderStyle);
            $sheet->getStyle("G{$rowIdx}:J{$rowIdx}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
            $sheet->getStyle("I{$rowIdx}")->getNumberFormat()->setFormatCode('#,##0.00');
            $rowIdx++;
        }
        
        // Auto-fit columns
        foreach (range('A', 'J') as $col) {
            $sheet->getColumnDimension($col)->setAutoSize(true);
        }
        break;

    default:
        die("Invalid type.");
}

// Redirect output to client browser
header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
header('Content-Disposition: attachment;filename="' . $filename . '"');
header('Cache-Control: max-age=0');

ob_clean();
flush();

$writer = new Xlsx($spreadsheet);
$writer->save('php://output');
exit;
