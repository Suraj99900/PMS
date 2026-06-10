<?php
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../classes/PmsSession.php';

// Load composer autoloader from root for PhpSpreadsheet
require_once __DIR__ . '/../../vendor/autoload.php';

PmsSession::requireLogin();

$pageTitle = 'Help & Documentation';
$activeNav = 'docs';

require_once __DIR__ . '/../../includes/layout.header.php';
?>

<div style="max-width: 1000px; margin: 0 auto; line-height: 1.6; color: var(--text-primary);">
    <div style="margin-bottom: 30px;">
        <h1 style="color: var(--primary); font-size: 1.8rem; margin-bottom: 10px;">PharmaFlow - Application Documentation</h1>
        <p style="color: var(--text-secondary); font-size: 1rem;">This guide provides a comprehensive overview of the core workflows in the Pharmacy Management System (PMS). Follow these instructions to properly manage medicines, stock, and dispense bills.</p>
    </div>

    <!-- 1. Medicine Add and Update -->
    <div class="card" style="margin-bottom: 25px;">
        <h2 style="color: var(--primary); font-size: 1.3rem; margin-top: 0; border-bottom: 1px solid var(--border); padding-bottom: 10px;">1. Medicine Addition & Update Flow</h2>
        <div style="padding-top: 10px;">
            <p><strong>Adding a New Medicine (Manual):</strong></p>
            <ol>
                <li>Navigate to <strong>Administration > Drug Management</strong>.</li>
                <li>Click the <strong style="color:var(--success);">+ Add New Drug</strong> button.</li>
                <li>Fill in the mandatory details: <em>Medicine Name</em>, <em>Dosage Form</em>, and <em>Strength</em>. These three fields form the unique identifier for a drug.</li>
                <li>Enter the default <em>Purchase Rate</em>, <em>Selling Rate (MRP)</em>, and <em>GST Percent</em>.</li>
                <li>Click <strong>Save Medicine</strong>. The drug is now available, but it cannot be dispensed until Stock (Batches) are added.</li>
            </ol>
            <p><strong>Updating a Medicine:</strong></p>
            <ul style="list-style-type: disc; margin-left: 20px;">
                <li>From the Drug Management list, click the blue <strong>Edit (✎)</strong> button next to any medicine.</li>
                <li>You can update details such as the Brand, HSN Code, or base rates. Note: Changing the base rates here does <em>not</em> retroactively change the rates on existing stock batches.</li>
            </ul>
        </div>
    </div>

    <!-- 2. Bulk Upload and Update -->
    <div class="card" style="margin-bottom: 25px;">
        <h2 style="color: var(--primary); font-size: 1.3rem; margin-top: 0; border-bottom: 1px solid var(--border); padding-bottom: 10px;">2. Bulk Upload & Inventory Update Flow</h2>
        <div style="padding-top: 10px;">
            <p>The Bulk Upload tool allows you to instantly import hundreds of medicines and their stock batches simultaneously.</p>
            <ol>
                <li>Navigate to <strong>Pharmacy > Bulk Upload</strong>.</li>
                <li>Click the green <strong>Download Excel Template</strong> button at the top right.</li>
                <li>Open the downloaded `.xlsx` file. Do not change the header row.</li>
                <li>Fill out the rows. Mandatory columns are <em>Medicine Name</em>, <em>Batch No</em>, <em>Quantity</em>, and <em>Expiry Date</em>.</li>
                <li>Upload the file and click <strong>Process Bulk Import</strong>.</li>
            </ol>
            
            <div style="background: rgba(var(--primary-rgb), 0.05); border-left: 4px solid var(--primary); padding: 15px; margin-top: 15px; border-radius: 0 var(--r) var(--r) 0;">
                <strong style="color: var(--primary); display:block; margin-bottom: 5px;">Smart Deduplication (How Updates Work):</strong>
                If the Excel row contains a Medicine Name, Dosage Form, and Strength that already exists in the system:
                <ul style="margin: 5px 0 0 20px;">
                    <li>The system will <strong>update</strong> the master medicine record with the newest generic/brand details and rates.</li>
                    <li>If the <em>Batch No</em> also matches an existing stock batch for that drug, it will <strong>add</strong> the new quantity to the existing quantity.</li>
                    <li>If the <em>Batch No</em> is new, it will append a <strong>new stock batch</strong> under the existing medicine.</li>
                </ul>
            </div>
        </div>
    </div>

    <!-- 3. Drug Dispense and Update -->
    <div class="card" style="margin-bottom: 25px;">
        <h2 style="color: var(--primary); font-size: 1.3rem; margin-top: 0; border-bottom: 1px solid var(--border); padding-bottom: 10px;">3. Drug Dispensing & Bill Update Flow</h2>
        <div style="padding-top: 10px;">
            <p><strong>Creating a New Dispense Bill:</strong></p>
            <ol>
                <li>Navigate to <strong>Pharmacy > Drug Dispense</strong>.</li>
                <li>Search for a <strong>Patient</strong> and a <strong>Doctor</strong>. If they are not found, a blue <em>+ Add New</em> button will appear in the dropdown. Click it to add them instantly via the pop-up modal.</li>
                <li>Search for a <strong>Medicine</strong>. The system will automatically pull up available batches with active stock. Select the appropriate batch.</li>
                <li>Specify the quantity and click <strong>Add Item</strong> to place it in the cart. Ensure the quantity does not exceed available batch stock.</li>
                <li>The system automatically calculates the Subtotal, GST, and Net Amount.</li>
                <li>Enter the final Paid Amount. <em>Important:</em> If the payment mode is anything other than 'Credit', the Paid Amount must cover the full Net Amount.</li>
                <li>Click <strong>DISPENSE</strong> to finalize the bill and deduct the items from the stock.</li>
            </ol>

            <p style="margin-top: 20px;"><strong>Updating/Returning Items on a Bill:</strong></p>
            <ul style="list-style-type: disc; margin-left: 20px;">
                <li>Navigate to <strong>Pharmacy > Dispense Reports</strong> and click <strong>View</strong> on a completed bill.</li>
                <li>To process a return, enter the quantity being returned in the "Return Qty" box next to the respective item.</li>
                <li>Click the red <strong>Process Selected Returns</strong> button.</li>
                <li>The system will automatically refund the cost, recalculate the bill totals (Net Amount, GST), and <strong>restore the inventory quantity</strong> back to the respective stock batch.</li>
            </ul>
        </div>
    </div>

</div>

<?php require_once __DIR__ . '/../../includes/layout.footer.php'; ?>
