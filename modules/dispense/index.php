<?php
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../classes/PmsSession.php';

$pageTitle = 'Drug Dispense';
$activeNav = 'dispense';

$dispenseId = isset($_GET['id']) ? (int)$_GET['id'] : (isset($_GET['iDispenseID']) ? (int)$_GET['iDispenseID'] : 0);
$billData = null;
$billItems = [];

if ($dispenseId > 0) {
    $billData = PmsDB::fetchOne("SELECT * FROM pms_dispense WHERE id = {$dispenseId}");
    if ($billData) {
        if ($billData['status'] !== 'pending') {
            header("Location: " . PMS_URL . "modules/dispense/viewDrugDispenseNew.php?iDispenseID=" . $dispenseId);
            exit;
        }
        // Load items
        $itemsRaw = PmsDB::fetchAll("SELECT di.*, m.name, m.generic_name, m.dosage_form, m.strength, m.hsn_code, m.selling_rate as med_selling_rate, m.purchase_rate as med_purchase_rate, m.unit
            FROM pms_dispense_items di 
            JOIN pms_medicines m ON di.medicine_id = m.id 
            WHERE di.dispense_id = {$dispenseId}");
        foreach ($itemsRaw as $r) {
            $billItems[] = [
                'id' => (int)$r['medicine_id'],
                'name' => $r['name'],
                'generic_name' => $r['generic_name'],
                'dosage_form' => $r['dosage_form'],
                'strength' => $r['strength'],
                'hsn_code' => $r['hsn_code'],
                'selling_rate' => (float)$r['med_selling_rate'],
                'stock' => 9999, 
                'unit' => $r['unit'],
                'stock_id' => $r['stock_id'],
                'batch_no' => $r['batch_no'],
                'expiry_date' => $r['expiry_date'],
                'quantity' => (int)$r['quantity'],
                'unit_rate' => (float)$r['unit_rate'],
                'discount_pct' => (float)$r['discount_pct'],
                'gst_percent' => (float)$r['gst_percent']
            ];
        }
    }
}

$last   = PmsDB::fetchOne("SELECT bill_no FROM pms_dispense ORDER BY id DESC LIMIT 1");
$num    = $last ? intval(substr($last['bill_no'],4))+1 : 1;
$billNo = $billData ? $billData['bill_no'] : 'BILL'.str_pad($num,6,'0',STR_PAD_LEFT);

$hideSidebar = true;
require_once __DIR__ . '/../../includes/layout.header.php';
?>
<style>
.section-box{background:#fff;border:1px solid var(--border);border-radius:var(--r-lg);margin-bottom:16px;position:relative}
.section-head{background:var(--bg);padding:10px 18px;font-size:.78rem;font-weight:700;text-transform:uppercase;letter-spacing:.06em;color:var(--text-muted);border-bottom:1px solid var(--border);display:flex;align-items:center;gap:8px;border-top-left-radius:calc(var(--r-lg) - 1px);border-top-right-radius:calc(var(--r-lg) - 1px)}
.section-body{padding:16px 18px}
.pt-info{display:flex;gap:16px;align-items:center;flex-wrap:wrap}
.pt-badge{background:var(--primary-light);color:var(--primary);padding:3px 10px;border-radius:20px;font-size:.75rem;font-weight:700}
.pt-badge.female{background:#fce7f3;color:#be185d}
.tbl-dispense{width:100%;border-collapse:collapse;font-size:.82rem}
.tbl-dispense th{background:var(--primary);color:#fff;padding:8px 10px;text-align:left;font-size:.72rem;font-weight:600;white-space:nowrap}
.tbl-dispense td{padding:7px 10px;border-bottom:1px solid var(--border);vertical-align:middle}
.tbl-dispense tr:hover td{background:#f8faff}
.calc-box{background:var(--bg);border:1px solid var(--border);border-radius:var(--r);padding:14px 16px}
.calc-row{display:flex;justify-content:space-between;font-size:.84rem;padding:4px 0}
.calc-row.total{font-size:1.05rem;font-weight:800;color:var(--primary);border-top:2px solid var(--primary);margin-top:6px;padding-top:10px}
.search-wrap{position:relative}
.search-drop{display:none;position:absolute;top:100%;left:0;right:0;background:#fff;border:1px solid var(--border);border-radius:var(--r);box-shadow:var(--shadow);z-index:300;max-height:220px;overflow-y:auto}
.search-item{padding:10px 14px;cursor:pointer;border-bottom:1px solid var(--border);font-size:.83rem}
.search-item:hover{background:var(--primary-light)}
input.mini{padding:5px 8px;font-size:.8rem;border:1px solid var(--border);border-radius:4px;width:100%;font-family:var(--font-body)}
input.mini:focus{outline:none;border-color:var(--primary)}
.pay-row{display:grid;grid-template-columns:1.2fr 1fr 1.1fr;gap:8px;align-items:center;padding:8px 0;border-bottom:1px solid var(--border)}
</style>

<!-- Top bar: Bill info -->
<div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:14px">
  <div>
    <span style="font-size:.8rem;color:var(--text-muted)">Bill No:</span>
    <span class="mono" style="font-size:.95rem;font-weight:800;color:var(--primary);margin-left:6px" id="billNoDisplay"><?= htmlspecialchars($billNo) ?></span>
    <span style="font-size:.78rem;color:var(--text-muted);margin-left:14px"><?= date('d-m-Y H:i') ?></span>
  </div>
  <a href="<?= PMS_URL ?>modules/dispense/list.php" class="btn btn-secondary btn-sm">View All Bills</a>
</div>

<div style="display:grid;grid-template-columns:1fr 340px;gap:16px;align-items:start">
<div>

<!-- Patient Details -->
<div class="section-box">
  <div class="section-head">
    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="8" r="4"/><path d="M4 20c0-4 3.6-7 8-7s8 3 8 7"/></svg>
    Patient Details
  </div>
  <div class="section-body">
    <div class="form-row-3" style="gap:12px;margin-bottom:10px">
      <div>
        <label class="form-label">Search Patient (UHID / Name / Phone)</label>
        <div class="search-wrap">
          <input type="text" id="patSearch" class="form-control" placeholder="Type to search…" autocomplete="off">
          <div class="search-drop" id="patDrop"></div>
        </div>
      </div>
      <div>
        <label class="form-label">Doctor</label>
        <div class="search-wrap">
          <input type="text" id="doctorName" class="form-control" placeholder="Search or type name…" autocomplete="off">
          <div class="search-drop" id="docDrop"></div>
        </div>
      </div>
      <div>
        <label class="form-label">Pharmacy Name</label>
        <input type="text" id="pharmacyName" class="form-control" value="Main Pharmacy">
      </div>
    </div>
    <!-- Patient info display -->
    <div id="patientInfoBar" style="display:none;background:var(--primary-light);border-radius:var(--r);padding:10px 14px">
      <div class="pt-info">
        <strong id="ptName" style="font-size:.92rem"></strong>
        <span id="ptUhid" class="pt-badge"></span>
        <span id="ptAge" style="font-size:.82rem;color:var(--text-muted)"></span>
        <span id="ptGender" class="pt-badge"></span>
        <span id="ptPhone" style="font-size:.82rem">📞 <span id="ptPhoneVal"></span></span>
        <button onclick="clearPatient()" class="btn btn-secondary btn-sm" style="margin-left:auto">× Clear</button>
      </div>
    </div>
    <input type="hidden" id="patientId" value="">
    <input type="hidden" id="patientNameHidden" value="Walk-in">
    <div style="margin-top:10px">
      <label class="form-label">Dispense Notes</label>
      <textarea id="dispenseNotes" class="form-control" rows="1" placeholder="Optional notes…"></textarea>
    </div>
  </div>
</div>

<!-- Add Item Row -->
<div class="section-box">
  <div class="section-head">
    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
    Add Item
  </div>
  <div class="section-body">
    <div style="display:grid;grid-template-columns:2fr 1.2fr 80px 80px;gap:10px;align-items:end">
      <div>
        <label class="form-label">Search Item</label>
        <div class="search-wrap">
          <input type="text" id="medSearch" class="form-control" placeholder="Search medicine…" autocomplete="off">
          <div class="search-drop" id="medDrop"></div>
        </div>
      </div>
      <div>
        <label class="form-label">Batch</label>
        <select id="batchSel" class="form-control" onchange="onBatchChange()">
          <option value="">Select Batch</option>
        </select>
      </div>
      <div>
        <label class="form-label">Qty</label>
        <input type="number" id="addQty" class="form-control" value="1" min="1">
      </div>
      <div>
        <button class="btn btn-primary" style="width:100%" onclick="addItemToCart()">
          <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
          Add
        </button>
      </div>
    </div>
    <!-- Selected medicine info -->
    <div id="medInfoBar" style="display:none;margin-top:10px;padding:8px 12px;background:#f0fdf4;border-radius:var(--r);border:1px solid #bbf7d0;font-size:.8rem">
      <span id="medInfoText"></span>
    </div>
  </div>
</div>

<!-- Bill Items Table -->
<div class="section-box">
  <div class="section-head">Product Items</div>
  <div style="overflow-x:auto">
    <table class="tbl-dispense" id="billTable">
      <thead>
        <tr>
          <th>#</th><th>Item Name / Batch</th><th>Batch Info</th>
          <th>Qty</th><th>MRP</th><th>Disc%</th>
          <th>GST?</th><th>GST%</th><th>Tax Amt</th>
          <th>Inst./Freq.</th><th>Total</th><th></th>
        </tr>
      </thead>
      <tbody id="billBody">
        <tr id="emptyRow">
          <td colspan="12" style="text-align:center;padding:28px;color:var(--text-muted)">
            Search and add medicines above
          </td>
        </tr>
      </tbody>
    </table>
  </div>
</div>

</div><!-- left col -->

<!-- Right: Calculations + Payment -->
<div style="position:sticky;top:72px">

  <div class="section-box">
    <div class="section-head">Calculations &amp; Payment Details</div>
    <div class="section-body">
      <div class="calc-box" style="margin-bottom:14px">
        <div class="calc-row"><span>Sub Total</span><span id="cSubTotal">₹0.00</span></div>
        <div class="calc-row" style="color:var(--text-muted)">
          <span>GST Total</span><span id="cGstTotal">₹0.00</span>
        </div>
        <div class="calc-row" style="font-size:.78rem;color:var(--text-muted);padding-left:12px">
          <span>CGST</span><span id="cCgst">₹0.00</span>
        </div>
        <div class="calc-row" style="font-size:.78rem;color:var(--text-muted);padding-left:12px">
          <span>SGST</span><span id="cSgst">₹0.00</span>
        </div>
        <div class="calc-row" style="color:var(--danger)">
          <span>Discount</span><span id="cDisc">-₹0.00</span>
        </div>
        <div class="calc-row total">
          <span>Net Amount</span><span id="cNet">₹0.00</span>
        </div>
      </div>

      <!-- Payments -->
      <div style="margin-bottom:10px">
        <div style="font-size:.78rem;font-weight:700;text-transform:uppercase;color:var(--text-muted);margin-bottom:8px">PAYMENTS</div>
        <div id="paymentRows">
          <div class="pay-row" data-idx="0">
            <input type="date" class="form-control" style="padding:6px 8px;font-size:.8rem" value="<?= date('Y-m-d') ?>" id="payDate_0">
            <input type="number" class="form-control" style="padding:6px 8px;font-size:.8rem" placeholder="Amount" id="payAmt_0" oninput="syncPayAmount()">
            <select class="form-control" style="padding:6px 8px;font-size:.8rem" id="payMode_0">
              <option value="cash">Cash</option>
              <option value="card">Card</option>
              <option value="upi">UPI</option>
              <option value="credit">Credit</option>
              <option value="insurance">Insurance</option>
            </select>
          </div>
        </div>
      </div>

      <div style="display:grid;grid-template-columns:1fr 1fr;gap:10px">
        <button class="btn btn-secondary btn-block" onclick="saveBill('pending')" id="draftBtn">
          <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M19 21H5a2 2 0 01-2-2V5a2 2 0 012-2h11l5 5v14a2 2 0 01-2 2z"/><polyline points="17 21 17 13 7 13 7 21"/><polyline points="7 3 7 8 15 8"/></svg>
          SAVE DRAFT
        </button>
        <button class="btn btn-primary btn-block" onclick="saveBill('completed')" id="dispenseBtn">
          <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="20 6 9 17 4 12"/></svg>
          DISPENSE
        </button>
      </div>
    </div>
  </div>

</div>
</div><!-- grid -->

<!-- Add Patient Modal -->
<div id="addPatientModal" style="display:none;position:fixed;top:0;left:0;right:0;bottom:0;background:rgba(0,0,0,0.5);z-index:9999;align-items:center;justify-content:center;">
    <div style="background:#fff;border-radius:var(--r-lg);width:400px;padding:20px;box-shadow:var(--shadow-lg);">
        <h3 style="margin:0 0 15px 0;font-size:1.1rem;color:var(--primary);">Add New Patient</h3>
        <div style="margin-bottom:10px;">
            <label class="form-label">Full Name *</label>
            <input type="text" id="newPatName" class="form-control" placeholder="Enter patient name">
        </div>
        <div style="display:flex;gap:10px;margin-bottom:10px;">
            <div style="flex:1;">
                <label class="form-label">Age *</label>
                <input type="number" id="newPatAge" class="form-control" placeholder="Age" min="1">
            </div>
            <div style="flex:1;">
                <label class="form-label">Gender *</label>
                <select id="newPatGender" class="form-control">
                    <option value="M">Male</option>
                    <option value="F">Female</option>
                    <option value="O">Other</option>
                </select>
            </div>
        </div>
        <div style="margin-bottom:15px;">
            <label class="form-label">Phone Number *</label>
            <input type="text" id="newPatPhone" class="form-control" placeholder="10-digit mobile number">
        </div>
        <div style="display:flex;justify-content:flex-end;gap:10px;">
            <button class="btn btn-secondary" onclick="closeModals()">Cancel</button>
            <button class="btn btn-primary" onclick="saveNewPatient()">Save Patient</button>
        </div>
    </div>
</div>

<!-- Add Doctor Modal -->
<div id="addDoctorModal" style="display:none;position:fixed;top:0;left:0;right:0;bottom:0;background:rgba(0,0,0,0.5);z-index:9999;align-items:center;justify-content:center;">
    <div style="background:#fff;border-radius:var(--r-lg);width:400px;padding:20px;box-shadow:var(--shadow-lg);">
        <h3 style="margin:0 0 15px 0;font-size:1.1rem;color:var(--primary);">Add New Doctor</h3>
        <div style="margin-bottom:10px;">
            <label class="form-label">Doctor Name *</label>
            <input type="text" id="newDocName" class="form-control" placeholder="e.g. Dr. John Doe">
        </div>
        <div style="margin-bottom:10px;">
            <label class="form-label">Specialty</label>
            <input type="text" id="newDocSpec" class="form-control" placeholder="e.g. General Physician">
        </div>
        <div style="margin-bottom:15px;">
            <label class="form-label">Phone</label>
            <input type="text" id="newDocPhone" class="form-control" placeholder="Optional">
        </div>
        <div style="display:flex;justify-content:flex-end;gap:10px;">
            <button class="btn btn-secondary" onclick="closeModals()">Cancel</button>
            <button class="btn btn-primary" onclick="saveNewDoctor()">Save Doctor</button>
        </div>
    </div>
</div>

<script>
const PMS_URL = '<?= PMS_URL ?>';
const CSRF    = document.querySelector('meta[name="csrf-token"]').content;
const initialBill = <?= json_encode($billData) ?>;
const initialItems = <?= json_encode($billItems) ?>;
let dispenseId = <?= $dispenseId ?>;
let selectedMed = null, selectedBatch = null, cartItems = [], seq = 0;

/* ── Patient Search ─────────────────────────────────────── */
const patSearch = document.getElementById('patSearch');
const patDrop   = document.getElementById('patDrop');
patSearch.addEventListener('input', debounce(function(){
  if(this.value.length < 2){patDrop.style.display='none';return;}
  fetch(PMS_URL+'ajax/patient.search.php?q='+encodeURIComponent(this.value))
    .then(r=>r.json()).then(list=>{
      patDrop.innerHTML='';
      if(!list.length){
        patDrop.innerHTML = `<div class="search-item" style="color:var(--primary);text-align:center;font-weight:bold" onmousedown="showAddPatientModal('${this.value}')">+ Add New Patient</div>`;
        patDrop.style.display='block';
        return;
      }
      list.forEach(p=>{
        const d=document.createElement('div');
        d.className='search-item';
        d.innerHTML=`<strong>${p.name}</strong> <span style="color:var(--text-muted);font-size:.75rem">${p.uhid||''}</span><br><span style="font-size:.75rem">${p.gender=='M'?'Male':'Female'}, ${p.age||'?'}yr · ${p.phone||''}</span>`;
        d.onmousedown=()=>selectPatient(p);
        patDrop.appendChild(d);
      });
      patDrop.style.display='block';
    });
},300));
document.addEventListener('click',e=>{if(!patSearch.contains(e.target))patDrop.style.display='none';});

function selectPatient(p){
  patSearch.value=p.name; patDrop.style.display='none';
  document.getElementById('patientId').value=p.id;
  document.getElementById('patientNameHidden').value=p.name;
  document.getElementById('ptName').textContent=p.name;
  document.getElementById('ptUhid').textContent=p.uhid||'No UHID';
  document.getElementById('ptAge').textContent=p.age+'yr';
  const gEl=document.getElementById('ptGender');
  gEl.textContent=p.gender=='M'?'Male':'Female';
  gEl.className='pt-badge '+(p.gender=='F'?'female':'');
  document.getElementById('ptPhoneVal').textContent=p.phone||'—';
  document.getElementById('patientInfoBar').style.display='block';
}
function clearPatient(){
  document.getElementById('patientId').value='';
  document.getElementById('patientNameHidden').value='Walk-in';
  document.getElementById('patSearch').value='';
  document.getElementById('patientInfoBar').style.display='none';
}

/* ── Doctor Search ──────────────────────────────────────── */
const docSearch = document.getElementById('doctorName');
const docDrop   = document.getElementById('docDrop');
docSearch.addEventListener('input', debounce(function(){
  fetch(PMS_URL+'ajax/doctor.search.php?q='+encodeURIComponent(this.value))
    .then(r=>r.json()).then(list=>{
      docDrop.innerHTML='';
      if(!list.length){
        docDrop.innerHTML = `<div class="search-item" style="color:var(--primary);text-align:center;font-weight:bold" onmousedown="showAddDoctorModal('${this.value}')">+ Add New Doctor</div>`;
        docDrop.style.display='block';
        return;
      }
      list.forEach(doc=>{
        const d=document.createElement('div');
        d.className='search-item';
        d.innerHTML=`<strong>${doc.name}</strong> <span style="font-size:.75rem;color:var(--text-muted)">(${doc.specialty||'General'})</span>`;
        d.onmousedown=()=>{
          docSearch.value=doc.name;
          docDrop.style.display='none';
        };
        docDrop.appendChild(d);
      });
      docDrop.style.display='block';
    });
},250));
document.addEventListener('click',e=>{
  if(!docSearch.contains(e.target)) docDrop.style.display='none';
});

/* ── Medicine Search ────────────────────────────────────── */
const medSearch=document.getElementById('medSearch');
const medDrop=document.getElementById('medDrop');
medSearch.addEventListener('input', debounce(function(){
  if(!this.value.trim()){medDrop.style.display='none';selectedMed=null;return;}
  fetch(PMS_URL+'ajax/medicine.search.php?q='+encodeURIComponent(this.value))
    .then(r=>r.json()).then(list=>{
      medDrop.innerHTML='';
      if(!list.length){medDrop.style.display='none';return;}
      list.forEach(m=>{
        const d=document.createElement('div');
        d.className='search-item';
        d.innerHTML=`<strong>${m.name}</strong> <span style="font-size:.72rem;color:var(--text-muted)">${m.dosage_form||''} ${m.strength||''}</span><br><span style="font-size:.72rem">Stock: <b style="color:${m.stock>0?'var(--secondary)':'var(--danger)'}">${m.stock} ${m.unit}</b> · GST: ${m.gst_percent}%</span>`;
        d.onmousedown=()=>selectMed(m);
        medDrop.appendChild(d);
      });
      medDrop.style.display='block';
    });
},250));
document.addEventListener('click',e=>{if(!medSearch.contains(e.target))medDrop.style.display='none';});

function selectMed(m){
  selectedMed=m; medSearch.value=m.name; medDrop.style.display='none';
  // Load batches
  const bSel=document.getElementById('batchSel');
  bSel.innerHTML='<option value="">Loading…</option>';
  fetch(PMS_URL+'ajax/medicine.search.php?medicine_id='+m.id)
    .then(r=>r.json()).then(batches=>{
      bSel.innerHTML='<option value="">Select Batch</option>';
      batches.forEach(b=>{
        const opt=document.createElement('option');
        opt.value=b.stock_id;
        opt.textContent=`${b.batch_no} | ${b.quantity} | ${b.expiry_date}`;
        opt.dataset.batch=JSON.stringify(b);
        bSel.appendChild(opt);
      });
      if(batches.length===1){bSel.selectedIndex=1;onBatchChange();}
    });
  document.getElementById('medInfoBar').style.display='block';
  document.getElementById('medInfoText').innerHTML=`<b>${m.name}</b> · ${m.dosage_form||''} ${m.strength||''} · HSN: ${m.hsn_code||'N/A'} · MRP: ₹${parseFloat(m.selling_rate).toFixed(2)} · GST: ${m.gst_percent}%`;
}

function onBatchChange(){
  const sel=document.getElementById('batchSel');
  const opt=sel.options[sel.selectedIndex];
  if(!opt||!opt.dataset.batch)return;
  selectedBatch=JSON.parse(opt.dataset.batch);
}

function addItemToCart(){
  if(!selectedMed){PMS.toast('Select a medicine first','error');return;}
  const qty=parseInt(document.getElementById('addQty').value)||1;
  const batch=selectedBatch;
  const batchNo  = batch?batch.batch_no:'';
  const expiry   = batch?batch.expiry_date:'';
  const stockId  = batch?batch.stock_id:null;
  const mrp      = batch?parseFloat(batch.selling_rate):parseFloat(selectedMed.selling_rate);
  const batchQty = batch?parseInt(batch.quantity):parseInt(selectedMed.stock);
  if(qty>batchQty){PMS.toast(`Only ${batchQty} available in this batch`,'error');return;}
  seq++;
  cartItems.push({seq,med:selectedMed,stockId,batchNo,expiry,qty,mrp,disc:0,gst:parseFloat(selectedMed.gst_percent),applyGst:true,instr:''});
  renderCart();
  // Reset
  selectedMed=null; selectedBatch=null;
  medSearch.value=''; document.getElementById('batchSel').innerHTML='<option>Select Batch</option>';
  document.getElementById('addQty').value=1; document.getElementById('medInfoBar').style.display='none';
}

/* ── Cart Render ────────────────────────────────────────── */
function renderCart(){
  const tbody=document.getElementById('billBody');
  tbody.innerHTML='';
  if(!cartItems.length){
    tbody.innerHTML='<tr id="emptyRow"><td colspan="12" style="text-align:center;padding:28px;color:var(--text-muted)">No items added</td></tr>';
    updateTotals(); return;
  }
  cartItems.forEach((item,i)=>{
    const base=item.qty*item.mrp;
    const discAmt=base*(item.disc/100);
    const taxable=base-discAmt;
    const taxAmt=item.applyGst?(taxable*(item.gst/100)):0;
    const total=taxable+taxAmt;
    item._taxAmt=taxAmt; item._total=total;
    const tr=document.createElement('tr');
    tr.innerHTML=`
      <td>${i+1}</td>
      <td><b>${item.med.name}</b><br><span style="font-size:.72rem;color:var(--text-muted)">${item.med.dosage_form||''} ${item.med.strength||''}</span></td>
      <td style="font-size:.75rem;color:var(--text-muted)">${item.batchNo} | ${item.qty} | ${item.expiry||'N/A'}</td>
      <td><input class="mini" type="number" value="${item.qty}" min="1" style="width:60px" onchange="updateCart(${item.seq},'qty',+this.value)"></td>
      <td><input class="mini" type="number" value="${item.mrp.toFixed(2)}" step="0.01" style="width:70px" onchange="updateCart(${item.seq},'mrp',+this.value)"></td>
      <td><input class="mini" type="number" value="${item.disc}" min="0" max="100" style="width:55px" onchange="updateCart(${item.seq},'disc',+this.value)"></td>
      <td style="text-align:center"><input type="checkbox" ${item.applyGst?'checked':''} onchange="updateCart(${item.seq},'applyGst',this.checked)"></td>
      <td>${item.gst}%</td>
      <td style="color:var(--primary)">₹${taxAmt.toFixed(2)}</td>
      <td><input class="mini" value="${item.instr}" placeholder="e.g. 1-0-1" style="width:80px" onchange="updateCart(${item.seq},'instr',this.value)"></td>
      <td><b>₹${total.toFixed(2)}</b></td>
      <td><button onclick="removeCart(${item.seq})" style="background:var(--danger);border:none;color:#fff;border-radius:4px;padding:4px 8px;cursor:pointer">🗑</button></td>`;
    tbody.appendChild(tr);
  });
  updateTotals();
}

function updateCart(s,field,val){const i=cartItems.find(x=>x.seq===s);if(i){i[field]=val;renderCart();}}
function removeCart(s){cartItems=cartItems.filter(x=>x.seq!==s);renderCart();}

function updateTotals(){
  let sub=0,disc=0,gst=0;
  cartItems.forEach(i=>{
    const base=i.qty*i.mrp; const d=base*(i.disc/100);
    sub+=base; disc+=d;
    if(i.applyGst) gst+=(base-d)*(i.gst/100);
  });
  const net=sub-disc+gst;
  document.getElementById('cSubTotal').textContent='₹'+sub.toFixed(2);
  document.getElementById('cGstTotal').textContent='₹'+gst.toFixed(2);
  document.getElementById('cCgst').textContent='₹'+(gst/2).toFixed(2);
  document.getElementById('cSgst').textContent='₹'+(gst/2).toFixed(2);
  document.getElementById('cDisc').textContent='-₹'+disc.toFixed(2);
  document.getElementById('cNet').textContent='₹'+net.toFixed(2);
  
  const pa=document.getElementById('payAmt_0');
  if(pa&&pa.value==='') pa.value=net.toFixed(2);
}

function syncPayAmount(){}

/* ── Save Bill ──────────────────────────────────────────── */
function saveBill(status){
  if(!cartItems.length){PMS.toast('Add at least one item','error');return;}
  
  // VALIDATIONS
  const dName = document.getElementById('doctorName').value.trim();
  if(!dName) { PMS.toast('Doctor name is required', 'error'); return; }
  
  if(status === 'completed') {
      const netStr = document.getElementById('cNet').textContent.replace('₹','');
      const netAmt = parseFloat(netStr) || 0;
      const payAmt = parseFloat(document.getElementById('payAmt_0').value) || 0;
      
      if(payAmt < netAmt && document.getElementById('payMode_0').value !== 'credit') {
          PMS.toast('Payment must be completed in full before dispensing!', 'error');
          return;
      }
  }

  const btn=document.getElementById('dispenseBtn');
  const dbtn=document.getElementById('draftBtn');
  btn.disabled=true; dbtn.disabled=true;
  
  const payload={
    csrf_token:CSRF,
    dispense_id: dispenseId,
    status: status,
    patient_id:document.getElementById('patientId').value||null,
    patient_name:document.getElementById('patientNameHidden').value||'Walk-in',
    doctor_name:dName,
    notes:document.getElementById('dispenseNotes').value,
    payment_mode:document.getElementById('payMode_0').value,
    items:cartItems.map(i=>({
      id:i.med.id, stock_id:i.stockId,
      batch_no:i.batchNo, expiry_date:i.expiry,
      qty:i.qty, rate:i.mrp, disc:i.disc,
      gst:i.gst, apply_gst:i.applyGst,
      instr:i.instr
    }))
  };
  
  fetch(PMS_URL+'ajax/dispense.ajax.php',{
    method:'POST', headers:{'Content-Type':'application/json'},
    body:JSON.stringify(payload)
  }).then(r=>r.json()).then(res=>{
    if(res.status){
      PMS.toast('Bill saved successfully!');
      setTimeout(()=>location.href=PMS_URL+'modules/dispense/viewDrugDispenseNew.php?iDispenseID='+res.dispense_id,1400);
    } else {
      PMS.toast(res.message||'Error','error');
      btn.disabled=false; dbtn.disabled=false;
    }
  }).catch(()=>{PMS.toast('Network error','error');btn.disabled=false; dbtn.disabled=false;});
}

// Pre-fill initial draft data if editing
window.addEventListener('DOMContentLoaded', () => {
  if (initialBill) {
    document.getElementById('doctorName').value = initialBill.doctor_name || '';
    document.getElementById('dispenseNotes').value = initialBill.notes || '';
    document.getElementById('payMode_0').value = initialBill.payment_mode || 'cash';
    if (initialBill.patient_id) {
      document.getElementById('patientId').value = initialBill.patient_id;
      document.getElementById('patientNameHidden').value = initialBill.patient_name;
      document.getElementById('ptName').textContent = initialBill.patient_name;
      document.getElementById('ptUhid').textContent = 'Patient ID: ' + initialBill.patient_id;
      document.getElementById('patientInfoBar').style.display = 'block';
    } else {
      document.getElementById('patSearch').value = initialBill.patient_name || '';
      document.getElementById('patientNameHidden').value = initialBill.patient_name || 'Walk-in';
    }
  }
  
  if (initialItems && initialItems.length > 0) {
    initialItems.forEach(item => {
      seq++;
      cartItems.push({
        seq: seq,
        med: {
          id: item.id,
          name: item.name,
          dosage_form: item.dosage_form,
          strength: item.strength,
          hsn_code: item.hsn_code,
          selling_rate: item.selling_rate,
          stock: item.stock,
          unit: item.unit
        },
        stockId: item.stock_id,
        batchNo: item.batch_no,
        expiry: item.expiry_date,
        qty: item.quantity,
        mrp: parseFloat(item.unit_rate),
        disc: parseFloat(item.discount_pct),
        gst: parseFloat(item.gst_percent),
        applyGst: true,
        instr: ''
      });
    });
    renderCart();
  }
});

/* ── Modal Functions ────────────────────────────────────── */
function showAddPatientModal(nameStr = '') {
    document.getElementById('newPatName').value = nameStr;
    document.getElementById('newPatAge').value = '';
    document.getElementById('newPatPhone').value = '';
    document.getElementById('addPatientModal').style.display = 'flex';
}

function showAddDoctorModal(nameStr = '') {
    document.getElementById('newDocName').value = nameStr;
    document.getElementById('newDocSpec').value = '';
    document.getElementById('newDocPhone').value = '';
    document.getElementById('addDoctorModal').style.display = 'flex';
}

function closeModals() {
    document.getElementById('addPatientModal').style.display = 'none';
    document.getElementById('addDoctorModal').style.display = 'none';
}

function saveNewPatient() {
    const name = document.getElementById('newPatName').value.trim();
    const age = document.getElementById('newPatAge').value;
    const gender = document.getElementById('newPatGender').value;
    const phone = document.getElementById('newPatPhone').value.trim();

    if(!name || !age || !phone) {
        PMS.toast('Please fill all required patient fields', 'error');
        return;
    }

    fetch(PMS_URL + 'ajax/patient.add.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ csrf_token: CSRF, name, age, gender, phone })
    }).then(r=>r.json()).then(res=>{
        if(res.status) {
            PMS.toast('Patient added successfully!');
            selectPatient(res.data);
            closeModals();
        } else {
            PMS.toast(res.message || 'Error adding patient', 'error');
        }
    }).catch(()=>PMS.toast('Network error', 'error'));
}

function saveNewDoctor() {
    const name = document.getElementById('newDocName').value.trim();
    const spec = document.getElementById('newDocSpec').value.trim();
    const phone = document.getElementById('newDocPhone').value.trim();

    if(!name) {
        PMS.toast('Doctor name is required', 'error');
        return;
    }

    fetch(PMS_URL + 'ajax/doctor.add.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ csrf_token: CSRF, name, specialty: spec, phone })
    }).then(r=>r.json()).then(res=>{
        if(res.status) {
            PMS.toast('Doctor added successfully!');
            document.getElementById('doctorName').value = res.data.name;
            closeModals();
        } else {
            PMS.toast(res.message || 'Error adding doctor', 'error');
        }
    }).catch(()=>PMS.toast('Network error', 'error'));
}

function debounce(fn,ms){let t;return function(...a){clearTimeout(t);t=setTimeout(()=>fn.apply(this,a),ms);};}
</script>

<?php require_once __DIR__ . '/../../includes/layout.footer.php'; ?>
