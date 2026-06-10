<?php
ob_start();
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../classes/PmsSession.php';
require_once __DIR__ . '/../../vendor/autoload.php';

PmsSession::requireLogin();
$user = PmsSession::currentUser();

$dispenseId = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if (!$dispenseId) {
    die("Invalid Dispense ID");
}

$billData = PmsDB::fetchOne("
    SELECT d.*, p.name as patient_name, p.phone as patient_mobile, p.age, p.gender, p.address as patient_address, p.uhid as patient_uhid,doctor_name
    FROM pms_dispense d
    LEFT JOIN pms_patients p ON d.patient_id = p.id
    WHERE d.id = {$dispenseId}
");

if (!$billData) {
    die("Bill not found.");
}

$items = PmsDB::fetchAll("
    SELECT di.*, m.name, m.hsn_code, s.batch_no, s.expiry_date
    FROM pms_dispense_items di
    LEFT JOIN pms_medicines m ON di.medicine_id = m.id
    LEFT JOIN pms_stock s ON di.stock_id = s.id
    WHERE di.dispense_id = {$dispenseId}
");

$rawSettings = PmsDB::fetchAll("SELECT * FROM pms_settings");
$config = [];
foreach ($rawSettings as $s) {
    $config[$s['setting_key']] = $s['setting_value'];
}
$h1 = $config['print_header_line1'] ?? 'Jeevan medical';
$h2 = $config['print_header_line2'] ?? 'Shop no 4 jijau market sus pashan road sus,';
$h3 = $config['print_header_line3'] ?? 'goan, opposite Bus stop, Pune, Maharashtra 411021';
$h4 = $config['print_header_line4'] ?? 'Phone: 098505 55063';

ob_end_clean();

class PharmacyBillPDF extends TCPDF {
    protected $cfg;
    public function __construct($cfg) {
        parent::__construct();
        $this->cfg = $cfg;
    }

    function Header() {
        $this->Ln(5);
        $sHeaderlogo = __DIR__ . '/../../assets/images/logo.png'; // Fallback logo
        
        $logo1 = file_exists($sHeaderlogo) ? '<img src="'.$sHeaderlogo.'" width="60" height="60">' : '';

        $h1 = htmlspecialchars($this->cfg['h1']);
        $h2 = htmlspecialchars($this->cfg['h2']);
        $h3 = htmlspecialchars($this->cfg['h3']);
        $h4 = htmlspecialchars($this->cfg['h4']);

        $sHeaderContent = <<<EOC
<table border="0" cellpadding="2" cellspacing="0" style="width: 100%;">
    <tr>
        <td style="width: 12%; text-align:center;">{$logo1}</td>
        <td style="width: 48%; text-align:left;">
            <div style="font-size:18pt; color: #127134; font-weight: bold;">{$h1}</div>
            <div style="font-size:11pt; color: #333;">Medicine & Healthcare Store</div>
            <div style="font-size:9pt; color: #000; margin-top:5px;">{$h2}</div>
            <div style="font-size:9pt; color: #000;">{$h3}</div>
            <div style="font-size:9pt; color: #000;">{$h4}</div>
        </td>
        <td style="width: 40%; text-align:right;">
            <table border="0" cellpadding="3" cellspacing="0" style="width:100%;">
                <tr>
                    <td colspan="3" style="text-align:center; background-color:#127134; color:#fff; font-weight:bold; font-size:11pt; border-radius:15px; padding:6px;">
                        DRUG DISPENSE BILL
                    </td>
                </tr>
                <tr><td colspan="3" style="font-size:2pt;">&nbsp;</td></tr>
                <tr>
                    <td style="width:35%; text-align:left; font-weight:bold; font-size:9pt;">Bill No.</td>
                    <td style="width:5%; text-align:center;">:</td>
                    <td style="width:60%; text-align:left; font-size:9pt;">{$this->cfg['billNo']}</td>
                </tr>
                <tr>
                    <td style="width:35%; text-align:left; font-weight:bold; font-size:9pt;">Dispense Date</td>
                    <td style="width:5%; text-align:center;">:</td>
                    <td style="width:60%; text-align:left; font-size:9pt;">{$this->cfg['dispenseDate']}</td>
                </tr>
                <tr>
                    <td style="width:35%; text-align:left; font-weight:bold; font-size:9pt;">Payment Status</td>
                    <td style="width:5%; text-align:center;">:</td>
                    <td style="width:60%; text-align:left; font-size:9pt;">{$this->cfg['paymentStatus']}</td>
                </tr>
            </table>
        </td>
    </tr>
</table>
<div style="border-bottom: 2px solid #127134; margin-top:5px;"></div>
EOC;
        $this->writeHTML($sHeaderContent);
    }
    
    function Footer() {
        $this->SetY(-15);
        $this->SetFont('helvetica', 'I', 8);
        $this->Cell(0, 10, 'Page '.$this->getAliasNumPage().'/'.$this->getAliasNbPages(), 0, 0, 'R');
    }
}

$dDate = date('d-m-Y', strtotime($billData['dispense_date']));
$patientName = htmlspecialchars($billData['patient_name'] ?: 'Cash Patient');
$patientMobile = htmlspecialchars($billData['patient_mobile'] ?: 'NA');
$patientAge = $billData['age'] ? htmlspecialchars($billData['age']) . 'y' : 'NA';
$patientGender = htmlspecialchars($billData['gender'] ?: 'NA');
$patientAddress = htmlspecialchars($billData['patient_address'] ?: 'NA');
$patientUhid = htmlspecialchars($billData['patient_uhid'] ?: 'NA');
$doctorName = htmlspecialchars($billData['doctor_name'] ?: 'NA');

$isCredit = (strtolower($billData['payment_mode']) === 'credit' || strtolower($billData['status']) === 'pending');
$paymentStatus = $isCredit ? 'Pending' : 'Paid';

$cfgData = [
    'h1'=>$h1, 'h2'=>$h2, 'h3'=>$h3, 'h4'=>$h4,
    'billNo'=>$billData['bill_no'], 'dispenseDate'=>$dDate, 'paymentStatus'=>$paymentStatus
];

$oPdf = new PharmacyBillPDF($cfgData);
$oPdf->SetMargins(10, 55, 10);
$oPdf->SetHeaderMargin(5);
$oPdf->SetAutoPageBreak(TRUE, 20);
$oPdf->AddPage();

$html = <<<EOC
<table width="100%" cellpadding="0" cellspacing="0" border="0">
    <tr>
        <td width="49%">
            <table width="100%" cellpadding="5" cellspacing="0" border="1" bordercolor="#127134" style="background-color:#e8f5e9;">
                <tr>
                    <td style="font-weight:bold; font-size:10pt; color:#127134;">
                        PATIENT DETAILS
                    </td>
                </tr>
                <tr>
                    <td style="font-size:9pt; line-height:1.5; background-color:#e8f5e9;">
                        <table border="0" cellpadding="2" cellspacing="0" width="100%">
                            <tr><td width="30%" style="font-weight:bold;">Name</td><td width="5%">:</td><td width="65%">{$patientName}</td></tr>
                            <tr><td width="30%" style="font-weight:bold;">Patient ID</td><td width="5%">:</td><td width="65%">{$patientUhid}</td></tr>
                            <tr><td width="30%" style="font-weight:bold;">Age / Gender</td><td width="5%">:</td><td width="65%">{$patientAge} / {$patientGender}</td></tr>
                            <tr><td width="30%" style="font-weight:bold;">Mobile No.</td><td width="5%">:</td><td width="65%">{$patientMobile}</td></tr>
                            <tr><td width="30%" style="font-weight:bold;">Address</td><td width="5%">:</td><td width="65%">{$patientAddress}</td></tr>
                        </table>
                    </td>
                </tr>
            </table>
        </td>
        <td width="2%"></td>
        <td width="49%">
            <table width="100%" cellpadding="5" cellspacing="0" border="1" bordercolor="#127134" style="background-color:#e8f5e9;">
                <tr>
                    <td style="font-weight:bold; font-size:10pt; color:#127134;">
                        CONSULTATION DETAILS
                    </td>
                </tr>
                <tr>
                    <td style="font-size:9pt; line-height:1.5; background-color:#e8f5e9;">
                        <table border="0" cellpadding="2" cellspacing="0" width="100%">
                            <tr><td width="40%" style="font-weight:bold;">Prescriber</td><td width="5%">:</td><td width="55%">{$doctorName}</td></tr>
                            <tr><td width="40%" style="font-weight:bold;">Dispenser</td><td width="5%">:</td><td width="55%">{$user['name']}</td></tr>
                        </table>
                    </td>
                </tr>
            </table>
        </td>
    </tr>
</table>
<br>
<table width="100%" cellpadding="5" cellspacing="0" border="1" bordercolor="#127134" style="background-color:#e8f5e9;">
    <tr>
        <td style="font-weight:bold; font-size:10pt; color:#127134;">
            BILLING DETAILS
        </td>
    </tr>
    <tr>
        <td style="padding:0; background-color:#e8f5e9;">
            <table width="100%" cellpadding="5" cellspacing="0" border="0" style="font-size:9pt; border-collapse:collapse;">
                <tr style="background-color:#127134; color:#ffffff; font-weight:bold; text-align:center;" nobr="true">
                    <td width="5%" style="border-right:1px solid #ffffff;">Sr</td>
                    <td width="23%" style="border-right:1px solid #ffffff;">Item Name</td>
                    <td width="8%" style="border-right:1px solid #ffffff;">HSN</td>
                    <td width="10%" style="border-right:1px solid #ffffff;">Batch</td>
                    <td width="10%" style="border-right:1px solid #ffffff;">Expiry</td>
                    <td width="6%" style="border-right:1px solid #ffffff;">Qty</td>
                    <td width="8%" style="border-right:1px solid #ffffff;">Rate</td>
                    <td width="10%" style="border-right:1px solid #ffffff;">Discount</td>
                    <td width="10%" style="border-right:1px solid #ffffff;">Tax</td>
                    <td width="10%">Total</td>
                </tr>
EOC;

$sr = 1;
$totalCgst = 0;
$totalSgst = 0;
$grandSub = 0;
$grandDisc = 0;
$grandTax = 0;
$grandTotal = 0;

foreach ($items as $item) {
    $returnedQty = (int)($item['returned_qty'] ?? 0);
    $qty = (int)$item['quantity'] - $returnedQty;
    if ($qty <= 0) continue;
    
    $rate = (float)$item['unit_rate'];
    $disc = (float)$item['discount_pct'];
    $gst = (float)$item['gst_percent'];
    
    $itemSub = $qty * $rate;
    $itemDisc = $itemSub * ($disc / 100);
    $itemTaxable = $itemSub - $itemDisc;
    
    $cgst = $itemTaxable * (($gst/2) / 100);
    $sgst = $itemTaxable * (($gst/2) / 100);
    $itemTax = $cgst + $sgst;
    
    $totalCgst += $cgst;
    $totalSgst += $sgst;
    $grandTax += $itemTax;
    
    $itemTotal = $itemTaxable + $itemTax;
    
    $grandSub += $itemSub;
    $grandDisc += $itemDisc;
    $grandTotal += $itemTotal;
    
    $expiry = $item['expiry_date'] && $item['expiry_date'] != '0000-00-00' ? date('d-m-Y', strtotime($item['expiry_date'])) : 'NA';
    
    $html .= '<tr nobr="true" style="text-align: center; background-color: #fff;">';
    $html .= '<td style="border-right: 1px solid #ccc; border-bottom: 1px solid #ccc;">'.$sr++.'</td>';
    $html .= '<td style="border-right: 1px solid #ccc; border-bottom: 1px solid #ccc; text-align: left;">'.htmlspecialchars($item['name']).'</td>';
    $html .= '<td style="border-right: 1px solid #ccc; border-bottom: 1px solid #ccc;">'.($item['hsn_code'] ?: '-').'</td>';
    $html .= '<td style="border-right: 1px solid #ccc; border-bottom: 1px solid #ccc;">'.htmlspecialchars($item['batch_no']).'</td>';
    $html .= '<td style="border-right: 1px solid #ccc; border-bottom: 1px solid #ccc;">'.$expiry.'</td>';
    $html .= '<td style="border-right: 1px solid #ccc; border-bottom: 1px solid #ccc;">'.$qty.'</td>';
    $html .= '<td style="border-right: 1px solid #ccc; border-bottom: 1px solid #ccc;">'.number_format($rate, 2).'</td>';
    $html .= '<td style="border-right: 1px solid #ccc; border-bottom: 1px solid #ccc;">'.number_format($itemDisc, 2).'<br>('.number_format($disc, 2).'%)</td>';
    $html .= '<td style="border-right: 1px solid #ccc; border-bottom: 1px solid #ccc;">'.number_format($itemTax, 2).'<br>('.number_format($gst, 2).'%)</td>';
    $html .= '<td style="border-bottom: 1px solid #ccc; font-weight: bold;">'.number_format($itemTotal, 2).'</td>';
    $html .= '</tr>';
}

$grandTaxable = $grandSub - $grandDisc;
$isCredit = (strtolower($billData['payment_mode']) === 'credit' || strtolower($billData['status']) === 'pending');
$amountPaid = $isCredit ? 0 : $grandTotal;
$balance = $grandTotal - $amountPaid;
if ($balance < 0) $balance = 0;

$html .= <<<EOC
                <tr style="background-color:#fff;">
                    <td colspan="9" style="text-align: right; font-weight: bold; border-bottom: 1px solid #ccc;">Total Rate (Before Disc.)</td>
                    <td style="text-align: center; font-weight: bold; border-bottom: 1px solid #ccc;">Rs. {$grandSub}</td>
                </tr>
                <tr style="background-color:#fff;">
                    <td colspan="9" style="text-align: right; font-weight: bold; border-bottom: 1px solid #ccc;">Total Discount</td>
                    <td style="text-align: center; font-weight: bold; border-bottom: 1px solid #ccc;">Rs. {$grandDisc}</td>
                </tr>
                <tr style="background-color:#fff;">
                    <td colspan="9" style="text-align: right; font-weight: bold; border-bottom: 1px solid #ccc;">Taxable Value</td>
                    <td style="text-align: center; font-weight: bold; border-bottom: 1px solid #ccc;">Rs. {$grandTaxable}</td>
                </tr>
                <tr style="background-color:#fff;">
                    <td colspan="9" style="text-align: right; font-weight: bold; border-bottom: 1px solid #ccc;">(CGST: Rs. {$totalCgst} | SGST: Rs. {$totalSgst}) Total Tax</td>
                    <td style="text-align: center; font-weight: bold; border-bottom: 1px solid #ccc;">Rs. {$grandTax}</td>
                </tr>
                <tr style="background-color:#127134; color:#fff;">
                    <td colspan="5" style="border-right: none;">E. & O.E</td>
                    <td colspan="4" style="text-align: right; font-weight: bold;">Net Amount</td>
                    <td style="text-align: center; font-weight: bold;">Rs. {$grandTotal}</td>
                </tr>
                <tr style="background-color:#fff;">
                    <td colspan="9" style="text-align: right; font-weight: bold; border-bottom: 1px solid #ccc;">Amount Paid</td>
                    <td style="text-align: center; font-weight: bold; border-bottom: 1px solid #ccc; color: #127134;">Rs. {$amountPaid}</td>
                </tr>
                <tr style="background-color:#fff;">
                    <td colspan="9" style="text-align: right; font-weight: bold;">Balance Due</td>
                    <td style="text-align: center; font-weight: bold; color: #d9534f;">Rs. {$balance}</td>
                </tr>
            </table>
        </td>
    </tr>
</table>
<br><br><br>
<table style="font-size:10pt; width:100%;">
    <tr>
        <td style="width: 50%; text-align: left;">
            <div style="border-top: 1px solid #127134; width: 200px; padding-top: 5px; text-align:center;">
                <strong>Patient Signature</strong>
            </div>
        </td>
        <td style="width: 50%; text-align: right;">
            <strong>Pharmacist Signature:- </strong> {$user['name']}
        </td>
    </tr>
</table>
EOC;

$oPdf->writeHTML($html);

$oPdf->Output('Pharmacy_Bill_'.$billData['bill_no'].'.pdf', 'I');
