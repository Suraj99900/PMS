<?php
ob_start();
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../classes/PmsSession.php';
require_once __DIR__ . '/../../vendor/autoload.php';

PmsSession::requireLogin();
$user = PmsSession::currentUser();

$invoiceNo = isset($_GET['invoice_no']) ? PmsDB::escape($_GET['invoice_no']) : '';
$vendorId = isset($_GET['vendor_id']) ? (int)$_GET['vendor_id'] : 0;
$stockId = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($stockId > 0) {
    // Lookup invoice and vendor from this specific stock id
    $stockData = PmsDB::fetchOne("SELECT invoice_no, vendor_id FROM pms_stock WHERE id = {$stockId}");
    if ($stockData) {
        $invoiceNo = PmsDB::escape($stockData['invoice_no']);
        $vendorId = (int)$stockData['vendor_id'];
    }
}

if (!$invoiceNo || !$vendorId) {
    die("Invalid Purchase Entry Request");
}

$vendor = PmsDB::fetchOne("SELECT * FROM pms_vendors WHERE id = {$vendorId}");
if (!$vendor) {
    die("Vendor not found.");
}

$items = PmsDB::fetchAll("
    SELECT s.*, m.name, m.hsn_code 
    FROM pms_stock s
    LEFT JOIN pms_medicines m ON s.medicine_id = m.id
    WHERE s.invoice_no = '{$invoiceNo}' AND s.vendor_id = {$vendorId}
");

if (count($items) === 0) {
    die("No items found for this invoice.");
}

$purchaseDate = $items[0]['purchase_date'] ?: date('Y-m-d');
$entryDate = $items[0]['created_at'] ? date('d-m-Y', strtotime($items[0]['created_at'])) : date('d-m-Y');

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

class PurchaseVoucherPDF extends TCPDF {
    protected $cfg;
    public function __construct($cfg) {
        parent::__construct();
        $this->cfg = $cfg;
    }
    
    function Header() {
        $this->Ln(5);
        $sHeaderlogo = __DIR__ . '/../../assets/images/logo.png';
        $logo1 = file_exists($sHeaderlogo) ? '<img src="'.$sHeaderlogo.'" width="60" height="60">' : '';

        $h1 = htmlspecialchars($this->cfg['h1']);
        $h2 = htmlspecialchars($this->cfg['h2']);
        $h3 = htmlspecialchars($this->cfg['h3']);
        $h4 = htmlspecialchars($this->cfg['h4']);

        $sHeaderContent = <<<EOC
<table border="0" cellpadding="2" cellspacing="0" width="100%">
    <tr>
        <td width="12%" align="center">{$logo1}</td>
        <td width="48%" align="left">
            <span style="font-size:18pt; color:#127134; font-weight:bold;">{$h1}</span><br>
            <span style="font-size:11pt; color:#333333;">Medicine & Healthcare Store</span><br><br>
            <span style="font-size:9pt; color:#000000;">{$h2}</span><br>
            <span style="font-size:9pt; color:#000000;">{$h3}</span><br>
            <span style="font-size:9pt; color:#000000;">{$h4}</span>
        </td>
        <td width="40%" align="right">
            <table border="0" cellpadding="2" cellspacing="0" width="100%">
                <tr>
                    <td colspan="3" align="center" style="background-color:#127134; color:#ffffff; font-weight:bold; font-size:11pt;">
                        <br>VENDOR PURCHASE ENTRY<br>
                    </td>
                </tr>
                <tr><td colspan="3" style="font-size:4pt;">&nbsp;</td></tr>
                <tr>
                    <td width="35%" align="left" style="font-weight:bold; font-size:9pt;">Request No.</td>
                    <td width="5%" align="center">:</td>
                    <td width="60%" align="left" style="font-size:9pt;">RQ-{$this->cfg['vendorId']}-{$this->cfg['stockId']}</td>
                </tr>
                <tr>
                    <td width="35%" align="left" style="font-weight:bold; font-size:9pt;">Invoice No.</td>
                    <td width="5%" align="center">:</td>
                    <td width="60%" align="left" style="font-size:9pt;">{$this->cfg['invoiceNo']}</td>
                </tr>
                <tr>
                    <td width="35%" align="left" style="font-weight:bold; font-size:9pt;">Purchase Date</td>
                    <td width="5%" align="center">:</td>
                    <td width="60%" align="left" style="font-size:9pt;">{$this->cfg['purchaseDate']}</td>
                </tr>
                <tr>
                    <td width="35%" align="left" style="font-weight:bold; font-size:9pt;">Entry Date</td>
                    <td width="5%" align="center">:</td>
                    <td width="60%" align="left" style="font-size:9pt;">{$this->cfg['entryDate']}</td>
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

$dDate = date('d-m-Y', strtotime($purchaseDate));
$cfgData = [
    'h1'=>$h1, 'h2'=>$h2, 'h3'=>$h3, 'h4'=>$h4,
    'vendorId'=>$vendorId, 'stockId'=>$items[0]['id'],
    'invoiceNo'=>$invoiceNo, 'purchaseDate'=>$dDate, 'entryDate'=>$entryDate
];

$oPdf = new PurchaseVoucherPDF($cfgData);
$oPdf->SetMargins(10, 50, 10);
$oPdf->SetHeaderMargin(5);
$oPdf->SetAutoPageBreak(TRUE, 20);
$oPdf->AddPage();

$dDate = date('d-m-Y', strtotime($purchaseDate));
$bankDetailsHtml = nl2br(htmlspecialchars($vendor['bank_details'] ?: 'NA'));

$html = <<<EOC
<table width="100%" cellpadding="0" cellspacing="0" border="0">
    <tr>
        <td width="49%">
            <table width="100%" cellpadding="5" cellspacing="0" border="1" bordercolor="#127134" style="background-color:#e8f5e9;">
                <tr>
                    <td style="font-weight:bold; font-size:10pt; color:#127134;">
                        DETAILS OF CONSIGNEE (RECEIVED FROM)
                    </td>
                </tr>
                <tr>
                    <td style="font-size:9pt; line-height:1.5; background-color:#e8f5e9;">
                        <table border="0" cellpadding="2" cellspacing="0" width="100%">
                            <tr><td width="30%" style="font-weight:bold;">Name</td><td width="5%">:</td><td width="65%">{$vendor['name']}</td></tr>
                            <tr><td width="30%" style="font-weight:bold;">Email</td><td width="5%">:</td><td width="65%">{$vendor['email']}</td></tr>
                            <tr><td width="30%" style="font-weight:bold;">Address</td><td width="5%">:</td><td width="65%">{$vendor['address']}</td></tr>
                            <tr><td width="30%" style="font-weight:bold;">City</td><td width="5%">:</td><td width="65%">Pune</td></tr>
                            <tr><td width="30%" style="font-weight:bold;">State</td><td width="5%">:</td><td width="65%">Maharashtra</td></tr>
                            <tr><td width="30%" style="font-weight:bold;">Mobile No.</td><td width="5%">:</td><td width="65%">{$vendor['phone']}</td></tr>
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
                        VENDOR BANK DETAILS
                    </td>
                </tr>
                <tr>
                    <td style="font-size:9pt; line-height:1.5; background-color:#e8f5e9;">
                        {$bankDetailsHtml}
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
            DEPARTMENT PAYMENT DETAILS
        </td>
    </tr>
    <tr>
        <td style="padding:0; background-color:#e8f5e9;">
            <table width="100%" cellpadding="5" cellspacing="0" border="0" style="font-size:9pt; border-collapse:collapse;">
                <tr style="background-color:#127134; color:#ffffff; font-weight:bold; text-align:center;" nobr="true">
                    <td width="5%" style="border-right:1px solid #ffffff;">Sr No.</td>
                    <td width="22%" style="border-right:1px solid #ffffff;">Product Name</td>
                    <td width="8%" style="border-right:1px solid #ffffff;">HSN</td>
                    <td width="8%" style="border-right:1px solid #ffffff;">Packs</td>
                    <td width="6%" style="border-right:1px solid #ffffff;">Qty</td>
                    <td width="6%" style="border-right:1px solid #ffffff;">Free Qty</td>
                    <td width="10%" style="border-right:1px solid #ffffff;">Buy Rate</td>
                    <td width="10%" style="border-right:1px solid #ffffff;">Discount</td>
                    <td width="10%" style="border-right:1px solid #ffffff;">GST</td>
                    <td width="15%">Total Rate</td>
                </tr>
EOC;

$sr = 1;
$grandSub = 0;
$grandDisc = 0;
$grandTax = 0;
$grandTotal = 0;

foreach ($items as $item) {
    $qty = (int)$item['quantity'];
    $free = (int)$item['free_quantity'];
    $buy = (float)$item['purchase_rate'];
    
    // Attempt to lookup med_gst from medicines to calculate tax, or use 0
    $med = PmsDB::fetchOne("SELECT gst_percent FROM pms_medicines WHERE id = {$item['medicine_id']}");
    $gst = $med ? (float)$med['gst_percent'] : 0;
    $disc = (float)$item['disc_percent'];
    
    $itemSub = $qty * $buy;
    $itemDisc = $itemSub * ($disc / 100);
    $itemTaxable = $itemSub - $itemDisc;
    $itemTax = $itemTaxable * ($gst / 100);
    $itemTotal = $itemTaxable + $itemTax;
    
    $grandSub += $itemSub;
    $grandDisc += $itemDisc;
    $grandTax += $itemTax;
    $grandTotal += $itemTotal;
    
    $html .= '<tr nobr="true" style="text-align: center; background-color: #fff;">';
    $html .= '<td style="border-right: 1px solid #ccc; border-bottom: 1px solid #ccc;">'.$sr++.'</td>';
    $html .= '<td style="border-right: 1px solid #ccc; border-bottom: 1px solid #ccc; text-align: left;">'.htmlspecialchars($item['name']).'</td>';
    $html .= '<td style="border-right: 1px solid #ccc; border-bottom: 1px solid #ccc;">'.($item['hsn_code'] ?: '-').'</td>';
    $html .= '<td style="border-right: 1px solid #ccc; border-bottom: 1px solid #ccc;">1</td>';
    $html .= '<td style="border-right: 1px solid #ccc; border-bottom: 1px solid #ccc;">'.$qty.'</td>';
    $html .= '<td style="border-right: 1px solid #ccc; border-bottom: 1px solid #ccc;">'.$free.'</td>';
    $html .= '<td style="border-right: 1px solid #ccc; border-bottom: 1px solid #ccc;">'.number_format($buy, 2).'</td>';
    $html .= '<td style="border-right: 1px solid #ccc; border-bottom: 1px solid #ccc;">'.number_format($itemDisc, 2).'<br>('.number_format($disc, 2).'%)</td>';
    $html .= '<td style="border-right: 1px solid #ccc; border-bottom: 1px solid #ccc;">'.number_format($itemTax, 2).'<br>('.number_format($gst, 2).'%)</td>';
    $html .= '<td style="border-bottom: 1px solid #ccc; font-weight: bold;">'.number_format($itemTotal, 2).'</td>';
    $html .= '</tr>';
}

$grandTaxable = $grandSub - $grandDisc;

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
                    <td colspan="9" style="text-align: right; font-weight: bold; border-bottom: 1px solid #ccc;">Total Tax</td>
                    <td style="text-align: center; font-weight: bold; border-bottom: 1px solid #ccc;">Rs. {$grandTax}</td>
                </tr>
                <tr style="background-color:#127134; color:#fff;">
                    <td colspan="9" style="text-align: right; font-weight: bold;">Grand Total</td>
                    <td style="text-align: center; font-weight: bold;">Rs. {$grandTotal}</td>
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
                <strong>Signature</strong>
            </div>
        </td>
        <td style="width: 50%; text-align: right;">
            <strong>Requested By:- </strong> {$user['name']}
        </td>
    </tr>
</table>
EOC;

$oPdf->writeHTML($html);

$oPdf->Output('Vendor_Purchase_Entry_'.$invoiceNo.'.pdf', 'I');
