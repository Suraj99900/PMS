<?php
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../classes/PmsSession.php';
require_once __DIR__ . '/../../classes/PmsAuth.php';

$pageTitle = 'Add Inventory Stock';
$activeNav = 'inventory';

$stockId = (int)($_GET['id'] ?? $_GET['stock_id'] ?? 0);
$editStock = null;
$editVendor = null;
if ($stockId > 0) {
    $editStock = PmsDB::fetchOne("
        SELECT s.*, m.name as medicine_name, m.gst_percent as med_gst, m.hsn_code as med_hsn, m.brand_name as med_brand
        FROM pms_stock s
        JOIN pms_medicines m ON s.medicine_id = m.id
        WHERE s.id = {$stockId}
    ");
    if ($editStock && $editStock['vendor_id']) {
        $editVendor = PmsDB::fetchOne("SELECT * FROM pms_vendors WHERE id = {$editStock['vendor_id']}");
    }
    $pageTitle = 'Update Inventory Stock';
}

$vendors   = PmsDB::fetchAll("SELECT * FROM pms_vendors WHERE is_active=1 ORDER BY name");
$medicines = PmsDB::fetchAll("SELECT id, name, generic_name, brand_name, hsn_code, dosage_form, strength, unit, purchase_rate, selling_rate, gst_percent FROM pms_medicines WHERE is_active=1 ORDER BY name");

$hideSidebar = true;
require_once __DIR__ . '/../../includes/layout.header.php';
?>
<style>
.section-box{background:#fff;border:1px solid var(--border);border-radius:var(--r-lg);margin-bottom:16px;position:relative;box-shadow:var(--shadow-sm)}
.section-head{background:var(--primary-light);padding:12px 18px;font-size:.78rem;font-weight:700;text-transform:uppercase;letter-spacing:.06em;color:var(--primary);border-bottom:1px solid var(--border);display:flex;align-items:center;gap:8px;border-top-left-radius:calc(var(--r-lg) - 1px);border-top-right-radius:calc(var(--r-lg) - 1px)}
.section-body{padding:20px}
.table-scroll-container {
    width: 100%;
    overflow-x: auto;
    border-radius: var(--r);
    border: 1px solid var(--border);
    margin-bottom: 10px;
}
.stock-tbl{width:100%;border-collapse:collapse;font-size:.75rem;}
.stock-tbl th{background:var(--bg);color:var(--text-secondary);padding:8px 6px;text-align:left;font-size:.7rem;font-weight:700;text-transform:uppercase;letter-spacing:.05em;border-bottom:1px solid var(--border);white-space:nowrap;line-height:1.2}
.stock-tbl td{padding:6px;border-bottom:1px solid var(--border);vertical-align:middle}
.stock-tbl tfoot td{background:var(--bg);font-weight:700;padding:12px 10px;font-size:.82rem;border-top:2px solid var(--border)}

@media (max-width: 1024px) {
  .stock-tbl thead { display: none; }
  .stock-tbl tbody tr { display: block; border: 1px solid var(--border-strong); border-radius: var(--r-lg); margin-bottom: 16px; padding: 12px; background: #fff; box-shadow: var(--shadow-sm); }
  .stock-tbl tbody td { display: flex; justify-content: space-between; align-items: center; border-bottom: 1px dashed var(--border-light); padding: 8px 0; }
  .stock-tbl tbody td:last-child { border-bottom: none; }
  .stock-tbl tbody td::before { content: attr(data-label); font-weight: 700; font-size: .75rem; color: var(--text-secondary); flex: 0 0 40%; text-transform: uppercase; }
  .stock-tbl tbody td > * { flex: 0 0 55%; text-align: left; }
  .stock-tbl tbody td .ti { width: 100% !important; max-width: none !important; }
  .stock-tbl tfoot tr { display: block; padding: 10px; border: 1px solid var(--border-strong); border-radius: var(--r-lg); background: var(--surface); }
  .stock-tbl tfoot td { display: flex; justify-content: space-between; padding: 8px 0; border:none; }
  .table-scroll-container { border: none; overflow: visible; background: transparent; }
}
input.ti{width:100%;padding:6px 10px;font-size:.8rem;border:1px solid var(--border-strong);border-radius:4px;font-family:var(--font-body);background:var(--surface);color:var(--text-primary);transition:all .15s}
input.ti:focus{outline:none;border-color:var(--primary);box-shadow:0 0 0 3px rgba(0,94,184,.12)}
select.ti{width:100%;padding:6px 10px;font-size:.8rem;border:1px solid var(--border-strong);border-radius:4px;font-family:var(--font-body);background:var(--surface);color:var(--text-primary);transition:all .15s}
select.ti:focus{outline:none;border-color:var(--primary);box-shadow:0 0 0 3px rgba(0,94,184,.12)}
.search-wrap{position:relative}
.search-drop{display:none;position:absolute;top:100%;left:0;right:0;background:#fff;border:1px solid var(--border-strong);border-radius:var(--r);box-shadow:var(--shadow);z-index:300;max-height:220px;overflow-y:auto}
.search-item{padding:9px 12px;cursor:pointer;border-bottom:1px solid var(--border);font-size:.81rem}
.search-item:hover{background:var(--primary-light)}
.summary-box{background:var(--surface);border:1px solid var(--border);border-radius:var(--r-lg);padding:20px;box-shadow:var(--shadow-sm)}
.sum-row{display:flex;justify-content:space-between;font-size:.84rem;padding:8px 0;border-bottom:1px solid var(--border)}
.sum-row:last-child{border:none;font-weight:800;font-size:1.05rem;color:var(--primary);margin-top:6px;padding-top:12px;border-top:2px solid var(--primary-light)}
</style>

<div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:14px">
  <h2 class="topbar-title" style="margin:0">Add Inventory Stock</h2>
  <a href="<?= PMS_URL ?>modules/inventory/index.php" class="btn btn-secondary btn-sm">← Back to Inventory</a>
</div>

<!-- BASIC TRANSACTION DETAILS -->
<div class="section-box">
  <div class="section-head">
    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="3" width="18" height="18" rx="2"/><path d="M3 9h18"/></svg>
    Basic Transaction Details
  </div>
  <div class="section-body">
    <div class="form-row">
      <div>
        <div class="form-group">
          <label class="form-label">Vendor *</label>
          <div class="search-wrap">
            <input type="text" id="vendorSearch" class="form-control" placeholder="Search Vendor" autocomplete="off" value="<?= $editStock && $editVendor ? htmlspecialchars($editVendor['name']) : '' ?>">
            <div class="search-drop" id="vendorDrop"></div>
          </div>
          <input type="hidden" id="vendorId" value="<?= $editStock ? $editStock['vendor_id'] : '' ?>">
        </div>
        <div class="form-group">
          <label class="form-label">Vendor Bank Details</label>
          <textarea class="form-control" id="vendorBank" rows="2" placeholder="Enter bank account, IFSC, etc."><?= $editStock && $editVendor ? htmlspecialchars("GST: " . $editVendor['gst_no'] . "\nPhone: " . $editVendor['phone'] . "\nAddress: " . $editVendor['address']) : '' ?></textarea>
        </div>
      </div>
      <div>
        <div class="form-group">
          <label class="form-label">Target Department</label>
          <input type="text" id="targetDept" class="form-control" value="Main Pharmacy">
        </div>
        <div class="form-row" style="gap:12px">
          <div class="form-group">
            <label class="form-label">Purchase Date *</label>
            <input type="date" id="purchaseDate" class="form-control" value="<?= $editStock ? htmlspecialchars($editStock['purchase_date']) : date('Y-m-d') ?>">
          </div>
          <div class="form-group">
            <label class="form-label">Invoice Number *</label>
            <input type="text" id="invoiceNo" class="form-control" placeholder="Invoice No." value="<?= $editStock ? htmlspecialchars($editStock['invoice_no']) : '' ?>">
          </div>
        </div>
        <div class="form-group">
          <label class="form-label">Transaction Notes</label>
          <textarea class="form-control" id="txNotes" rows="2" placeholder="Optional notes…"></textarea>
        </div>
      </div>
    </div>
  </div>
</div>

<!-- PRODUCT ITEMS -->
<div class="section-box">
  <div class="section-head">
    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M20 7H4a2 2 0 00-2 2v10a2 2 0 002 2h16a2 2 0 002-2V9a2 2 0 00-2-2z"/><path d="M16 21V5a2 2 0 00-2-2h-4a2 2 0 00-2 2v16"/></svg>
    Product Items
  </div>
  <div class="table-scroll-container">
    <table class="stock-tbl" id="stockTable">
      <thead>
        <tr>
          <th>Product Selection *</th>
          <th>Brand Name</th>
          <th>HSN Code</th>
          <th>Batch No *</th>
          <th>Expiry Date *</th>
          <th>Packs</th>
          <th>Qty *</th>
          <th>Free Qty</th>
          <th>MRP (1 Qty) *</th>
          <th>Taxable MRP</th>
          <th>Unit Sell Rate *</th>
          <th>Buy Rate *</th>
          <th>GST %</th>
          <th>Disc %</th>
          <th>Total Rate</th>
          <th></th>
        </tr>
      </thead>
      <tbody id="stockBody"></tbody>
      <tfoot>
        <tr>
          <td colspan="14" style="text-align:right;padding:10px 8px;background:var(--bg);font-size:.8rem;color:var(--text-muted)">Grand Total (Before Disc.)</td>
          <td id="grandTotalCell" style="background:var(--bg);font-weight:800;color:var(--primary)">₹0.00</td>
          <td style="background:var(--bg)"></td>
        </tr>
      </tfoot>
    </table>
  </div>
  <div style="padding:12px 18px">
    <button class="btn btn-secondary btn-sm" onclick="addStockRow()">
      <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
      Add Another Row
    </button>
  </div>
</div>

<!-- Summary + Actions -->
<div style="display:flex;justify-content:space-between;align-items:flex-start;gap:20px;flex-wrap:wrap">
  <div style="flex:1;max-width:380px">
    <div class="section-box">
      <div class="section-head">Transaction Summary</div>
      <div class="section-body">
        <div class="sum-row"><span>Total Rate (Before Disc.)</span><span id="sumBeforeDisc">₹0.00</span></div>
        <div class="sum-row"><span>Total Discount</span><span id="sumDisc">₹0.00</span></div>
        <div class="sum-row"><span>Total GST</span><span id="sumGst">₹0.00</span></div>
        <div class="sum-row"><span>CGST</span><span id="sumCgst">₹0.00</span></div>
        <div class="sum-row"><span>SGST</span><span id="sumSgst">₹0.00</span></div>
        <div class="sum-row"><span>Net Payable</span><span id="sumNet">₹0.00</span></div>
      </div>
    </div>
  </div>
  <div style="display:flex;gap:10px;align-items:center;padding-top:8px">
    <a href="<?= PMS_URL ?>modules/inventory/index.php" class="btn btn-secondary">Cancel</a>
    <button class="btn btn-primary" onclick="saveStock()" id="saveStockBtn">
      <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M19 21H5a2 2 0 01-2-2V5a2 2 0 012-2h11l5 5v14a2 2 0 01-2 2z"/><polyline points="17 21 17 13 7 13 7 21"/><polyline points="7 3 7 8 15 8"/></svg>
      Save Stock
    </button>
  </div>
</div>

<script>
const PMS_URL = '<?= PMS_URL ?>';
const CSRF    = document.querySelector('meta[name="csrf-token"]').content;
const medicines = <?= json_encode($medicines) ?>;
const vendors   = <?= json_encode($vendors) ?>;
const editStock = <?= $editStock ? json_encode($editStock) : 'null' ?>;
let rows=[], rowSeq=0;

/* ── Vendor Search ──────────────────────────────────────── */
const vSearch=document.getElementById('vendorSearch');
const vDrop  =document.getElementById('vendorDrop');
vSearch.addEventListener('input',function(){
  const q=this.value.toLowerCase();
  vDrop.innerHTML=''; if(!q){vDrop.style.display='none';return;}
  const matches=vendors.filter(v=>v.name.toLowerCase().includes(q));
  if(!matches.length){vDrop.style.display='none';return;}
  matches.forEach(v=>{
    const d=document.createElement('div'); d.className='search-item';
    d.textContent=v.name;
    d.onmousedown=()=>{
      vSearch.value=v.name;
      document.getElementById('vendorId').value=v.id;
      
      let bankDetails = "GST: " + (v.gst_no || 'NA') + "\n";
      bankDetails += "Phone: " + (v.phone || 'NA') + "\n";
      if (v.bank_details) bankDetails += "Bank Details: " + v.bank_details + "\n";
      document.getElementById('vendorBank').value = bankDetails;
      
      vDrop.style.display='none';
    };
    vDrop.appendChild(d);
  });
  vDrop.style.display='block';
});
document.addEventListener('click',e=>{if(!vSearch.contains(e.target))vDrop.style.display='none';});

/* ── Row Management ─────────────────────────────────────── */
function addStockRow(presetMedId = null){
  rowSeq++;
  const id='r'+rowSeq;
  rows.push(id);
  const tbody=document.getElementById('stockBody');
  const tr=document.createElement('tr'); tr.id=id; tr.dataset.seq=rowSeq;

  tr.innerHTML=`
    <td data-label="Product Selection *">
      <div class="search-wrap">
        <input class="ti med-search" type="text" placeholder="Search Product" autocomplete="off" data-seq="${rowSeq}">
        <div class="search-drop med-drop" id="mdrop_${rowSeq}"></div>
        <input type="hidden" class="med-id" value="">
        <input type="hidden" class="stock-id" value="">
      </div>
    </td>
    <td data-label="Brand Name"><input class="ti" type="text" placeholder="Brand Name" data-field="brand"></td>
    <td data-label="HSN Code"><input class="ti" type="text" placeholder="HSN" data-field="hsn"></td>
    <td data-label="Batch No *"><input class="ti" type="text" placeholder="Batch #" data-field="batch" required></td>
    <td data-label="Expiry Date *"><input class="ti" type="date" data-field="expiry" required></td>
    <td data-label="Packs">
      <div style="display:flex;gap:4px">
        <input class="ti" type="number" value="1" min="1" data-field="pack_size" style="width:50px" oninput="onMrpChange(${rowSeq})">
        <select class="ti" data-field="packs" style="width:70px">
          <option value="strip">Strip</option><option value="box">Box</option>
          <option value="vial">Vial</option><option value="bottle">Bottle</option>
          <option value="nos" selected>Nos</option>
        </select>
      </div>
    </td>
    <td data-label="Qty *">
      <input class="ti" type="number" value="1" min="1" data-field="qty" oninput="recalcRow(${rowSeq})">
      <div style="font-size:10px;color:var(--primary);margin-top:2px;background:#e3f2fd;display:inline-block;padding:2px 6px;border-radius:10px;" class="qty-badge">Units: 1</div>
    </td>
    <td data-label="Free Qty">
      <input class="ti" type="number" value="0" min="0" data-field="free_qty" oninput="recalcRow(${rowSeq})">
      <div style="font-size:10px;color:var(--success);margin-top:2px;background:#e8f5e9;display:inline-block;padding:2px 6px;border-radius:10px;" class="free-qty-badge">Units: 0</div>
    </td>
    <td data-label="MRP (1 Qty) *"><input class="ti" type="number" value="0.00" step="0.01" data-field="mrp" oninput="onMrpChange(${rowSeq})"></td>
    <td data-label="Taxable MRP"><input class="ti" type="number" value="0.00" step="0.01" data-field="taxable_mrp" readonly style="background:#f8f9fa"></td>
    <td data-label="Unit Sell Rate *"><input class="ti" type="number" value="0.00" step="0.01" data-field="sell_rate" readonly style="background:#f8f9fa"></td>
    <td data-label="Buy Rate *"><input class="ti" type="number" value="0.00" step="0.01" data-field="buy_rate" oninput="recalcRow(${rowSeq})"></td>
    <td data-label="GST %"><input class="ti" type="number" value="0" min="0" max="28" data-field="gst" oninput="onGstChange(${rowSeq})" style="width:60px"></td>
    <td data-label="Disc %"><input class="ti" type="number" value="0" min="0" max="100" data-field="disc" oninput="recalcRow(${rowSeq})" style="width:60px"></td>
    <td data-label="Total Rate"><input class="ti total-rate" type="text" value="0.00" readonly style="background:var(--primary-light);font-weight:700;color:var(--primary);width:80px"></td>
    <td data-label="Action"><button onclick="removeRow(${rowSeq})" style="background:var(--danger);border:none;color:#fff;border-radius:4px;padding:5px 8px;cursor:pointer">🗑</button></td>`;
  tbody.appendChild(tr);

  // Medicine search for this row
  const ms=tr.querySelector('.med-search');
  const md=tr.querySelector('.med-drop');
  ms.addEventListener('input',function(){
    const q=this.value.toLowerCase().trim();
    md.innerHTML=''; if(!q){md.style.display='none';return;}
    const m=medicines.filter(x=>x.name.toLowerCase().includes(q)||((x.generic_name||'').toLowerCase().includes(q))).slice(0,12);
    if(!m.length){md.style.display='none';return;}
    m.forEach(med=>{
      const d=document.createElement('div'); d.className='search-item';
      d.innerHTML=`<b>${med.name}</b> <span style="font-size:.72rem;color:var(--text-muted)">${med.dosage_form||''} ${med.strength||''}</span>`;
      d.onmousedown=()=>{
        ms.value=med.name; md.style.display='none';
        tr.querySelector('.med-id').value=med.id;
        setRowField(tr,'brand',med.brand_name||'');
        setRowField(tr,'hsn',med.hsn_code||'');
        setRowField(tr,'mrp',parseFloat(med.selling_rate).toFixed(2));
        setRowField(tr,'sell_rate',parseFloat(med.selling_rate).toFixed(2));
        setRowField(tr,'buy_rate',parseFloat(med.purchase_rate).toFixed(2));
        setRowField(tr,'gst',med.gst_percent);
        
        onMrpChange(rowSeq);
      };
      md.appendChild(d);
    });
    md.style.display='block';
  });
  document.addEventListener('click',e=>{if(!ms.contains(e.target))md.style.display='none';});

  // Pre-fill preset medicine if provided
  if (presetMedId) {
    const med = medicines.find(x => parseInt(x.id) === parseInt(presetMedId));
    if (med) {
      ms.value = med.name;
      tr.querySelector('.med-id').value = med.id;
      setRowField(tr, 'brand', med.brand_name || '');
      setRowField(tr, 'hsn', med.hsn_code || '');
      setRowField(tr, 'mrp', parseFloat(med.selling_rate).toFixed(2));
      setRowField(tr, 'sell_rate', parseFloat(med.selling_rate).toFixed(2));
      setRowField(tr, 'buy_rate', parseFloat(med.purchase_rate).toFixed(2));
      setRowField(tr, 'gst', med.gst_percent);
      
      const currentSeq = rowSeq;
      setTimeout(() => {
        onMrpChange(currentSeq);
      }, 0);
    }
  }
}

function setRowField(tr,field,val){const el=tr.querySelector(`[data-field="${field}"]`);if(el)el.value=val;}
function getRowField(tr,field){const el=tr.querySelector(`[data-field="${field}"]`);return el?el.value:'';}

function onMrpChange(seq) {
  const tr=document.querySelector(`tr[data-seq="${seq}"]`); if(!tr)return;
  const mrp=parseFloat(getRowField(tr,'mrp'))||0;
  const gst=parseFloat(getRowField(tr,'gst'))||0;
  const packSize=parseInt(getRowField(tr,'pack_size'))||1;
  
  // Taxable MRP = MRP - (MRP * GST / 100) (Legacy Logic from CPH)
  const taxAmount = (mrp * gst) / 100;
  const taxableMrp = mrp - taxAmount;
  
  setRowField(tr,'taxable_mrp',taxableMrp.toFixed(2));
  
  // Taxable Unit Sell Rate = Taxable MRP / Pack Size
  setRowField(tr,'sell_rate',(taxableMrp / packSize).toFixed(2));
  
  recalcRow(seq);
}

function onGstChange(seq) {
  onMrpChange(seq);
}

function recalcRow(seq){
  const tr=document.querySelector(`tr[data-seq="${seq}"]`); if(!tr)return;
  const qty=parseFloat(getRowField(tr,'qty'))||0;
  const freeQty=parseFloat(getRowField(tr,'free_qty'))||0;
  const packSize=parseInt(getRowField(tr,'pack_size'))||1;
  const buyRate=parseFloat(getRowField(tr,'buy_rate'))||0;
  const gst=parseFloat(getRowField(tr,'gst'))||0;
  const disc=parseFloat(getRowField(tr,'disc'))||0;
  
  // Update unit badges
  const qBadge=tr.querySelector('.qty-badge'); if(qBadge) qBadge.textContent='Units: '+(qty*packSize);
  const fBadge=tr.querySelector('.free-qty-badge'); if(fBadge) fBadge.textContent='Units: '+(freeQty*packSize);
  
  const base=qty*buyRate;
  const gstAmt=base*(gst/100);
  const discAmt=base*(disc/100);
  const total=(base+gstAmt-discAmt);
  const tEl=tr.querySelector('.total-rate'); if(tEl)tEl.value=total.toFixed(2);
  updateSummary();
}

function removeRow(seq){
  const tr=document.querySelector(`tr[data-seq="${seq}"]`);
  if(tr)tr.remove();
  rows=rows.filter(r=>r!=='r'+seq);
  updateSummary();
}

function updateSummary(){
  let total=0,disc=0,gst=0;
  document.querySelectorAll('#stockBody tr').forEach(tr=>{
    const seq=tr.dataset.seq; if(!seq)return;
    const qty=parseFloat(getRowField(tr,'qty'))||0;
    const buyRate=parseFloat(getRowField(tr,'buy_rate'))||0;
    const gstPct=parseFloat(getRowField(tr,'gst'))||0;
    const discPct=parseFloat(getRowField(tr,'disc'))||0;
    const base=qty*buyRate;
    gst+=base*(gstPct/100);
    disc+=base*(discPct/100);
    total+=base;
  });
  const net=total+gst-disc;
  document.getElementById('sumBeforeDisc').textContent='₹'+total.toFixed(2);
  document.getElementById('sumDisc').textContent='₹'+disc.toFixed(2);
  document.getElementById('sumGst').textContent='₹'+gst.toFixed(2);
  document.getElementById('sumCgst').textContent='₹'+(gst/2).toFixed(2);
  document.getElementById('sumSgst').textContent='₹'+(gst/2).toFixed(2);
  document.getElementById('sumNet').textContent='₹'+net.toFixed(2);
  document.getElementById('grandTotalCell').textContent='₹'+total.toFixed(2);
}

/* ── Save Stock ─────────────────────────────────────────── */
function saveStock(){
  const rows=[];
  let valid=true;
  document.querySelectorAll('#stockBody tr').forEach(tr=>{
    const seq=tr.dataset.seq; if(!seq)return;
    const medId=tr.querySelector('.med-id')?.value;
    const stockId=tr.querySelector('.stock-id')?.value;
    const batch=getRowField(tr,'batch');
    const expiry=getRowField(tr,'expiry');
    const qty=parseInt(getRowField(tr,'qty'))||0;
    if(!medId||!batch||!expiry||qty<1){valid=false;return;}
    rows.push({
      stock_id:stockId||null,
      medicine_id:medId, batch_no:batch, expiry_date:expiry,
      quantity:qty, free_qty:parseInt(getRowField(tr,'free_qty'))||0,
      mrp:getRowField(tr,'mrp'), purchase_rate:getRowField(tr,'buy_rate'),
      selling_rate:getRowField(tr,'sell_rate'), gst_percent:getRowField(tr,'gst'),
      disc_percent:getRowField(tr,'disc'),
      vendor_id:document.getElementById('vendorId').value||null
    });
  });
  if(!rows.length){PMS.toast('Add at least one product row','error');return;}
  if(!valid){PMS.toast('Fill all required fields (Product, Batch, Expiry, Qty)','error');return;}
  const btn=document.getElementById('saveStockBtn');
  btn.disabled=true;
  fetch(PMS_URL+'ajax/stock.ajax.php',{
    method:'POST', headers:{'Content-Type':'application/json'},
    body:JSON.stringify({csrf_token:CSRF,action:'save_stock',
      vendor_id:document.getElementById('vendorId').value||null,
      invoice_no:document.getElementById('invoiceNo').value,
      purchase_date:document.getElementById('purchaseDate').value,
      notes:document.getElementById('txNotes').value,
      rows})
  }).then(r=>r.json()).then(res=>{
    if(res.status){PMS.toast('Stock saved successfully!');setTimeout(()=>location.href=PMS_URL+'modules/inventory/index.php',1400);}
    else{PMS.toast(res.message||'Error','error');btn.disabled=false;}
  }).catch(()=>{PMS.toast('Network error','error');btn.disabled=false;});
}

// Pre-fill / edit flow or default row addition
if (editStock) {
  addStockRow();
  const tr = document.querySelector(`#stockBody tr`);
  if (tr) {
    tr.querySelector('.stock-id').value = editStock.id;
    tr.querySelector('.med-id').value = editStock.medicine_id;
    tr.querySelector('.med-search').value = editStock.medicine_name;
    setRowField(tr, 'brand', editStock.med_brand || '');
    setRowField(tr, 'hsn', editStock.med_hsn || '');
    setRowField(tr, 'batch', editStock.batch_no || '');
    setRowField(tr, 'expiry', editStock.expiry_date || '');
    setRowField(tr, 'qty', editStock.quantity);
    setRowField(tr, 'free_qty', editStock.free_quantity);
    const editGst = parseFloat(editStock.med_gst) || 0;
    const taxableMrp = parseFloat(editStock.selling_rate);
    const mrp = editGst < 100 ? taxableMrp / (1 - (editGst / 100)) : taxableMrp;
    
    setRowField(tr, 'mrp', mrp.toFixed(2));
    setRowField(tr, 'sell_rate', taxableMrp.toFixed(2));
    setRowField(tr, 'buy_rate', parseFloat(editStock.purchase_rate).toFixed(2));
    setRowField(tr, 'gst', editStock.med_gst);
    setRowField(tr, 'disc', editStock.disc_percent);
    
    const seq = tr.dataset.seq;
    setTimeout(() => {
      onMrpChange(seq);
    }, 0);
  }
} else {
  const urlParams = new URLSearchParams(window.location.search);
  const initMedId = urlParams.get('medicine_id');
  addStockRow(initMedId);
}
</script>

<?php require_once __DIR__ . '/../../includes/layout.footer.php'; ?>
