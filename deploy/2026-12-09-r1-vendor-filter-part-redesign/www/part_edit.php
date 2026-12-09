<?php
require_once __DIR__ . '/connect.php';
require_once __DIR__ . '/inventory_session_actor.php';
header('Content-Type: text/html; charset=UTF-8');
@setlocale(LC_TIME, 'th_TH.UTF-8', 'th_TH', 'tha');

$h = static function ($s) { return htmlspecialchars((string) $s, ENT_QUOTES, 'UTF-8'); };

$part_id = isset($_GET['part_id']) ? (int) $_GET['part_id'] : 0;

$sqlPart = "SELECT * FROM part INNER JOIN production_formula ON part.[part_id] = production_formula.[part_id] WHERE part.[part_id] = " . $part_id;
$exePart = db_exec($connect, $sqlPart) or die("Error Query");
$resultPart = db_fetch_array($exePart);

$sqlCT = "SELECT * FROM part INNER JOIN categories_product ON part.[part_categories] = categories_product.[ct_id] WHERE part.[part_id] = " . $part_id;
$exeCT = db_exec($connect, $sqlCT) or die("Error Query");
$resultCT = db_fetch_array($exeCT);

$arrayVD = array();
$sqlVD = "SELECT * FROM tbl_vendor ORDER BY vname ASC";
$exeVD = db_exec($connect, $sqlVD) or die("Error Query");
while ($resultVD = db_fetch_array($exeVD)) {
    $arrayVD[] = $resultVD['vname'];
}

$actorName = inventory_actor_name();
?>
<!DOCTYPE html>
<html lang="th">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>แก้ไข Part — <?php echo $h($resultPart['part_name']); ?></title>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/4.6.3/css/font-awesome.min.css">
<?php require_once __DIR__ . '/inventory_ui_head.php'; ?>
<script src="js/jquery-3.5.1.min.js"></script>
<style>
.pe-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 1rem 1.5rem; }
.pe-grid .pe-full { grid-column: 1 / -1; }
.pe-field label { display: block; margin-bottom: 0.3rem; font-size: 0.78rem; font-weight: 600; color: var(--inv-muted); text-transform: uppercase; letter-spacing: 0.03em; }
.pe-field input[type="text"],
.pe-field input[type="number"],
.pe-field input[type="date"],
.pe-field select,
.pe-field textarea { width: 100%; padding: 0.55rem 0.75rem; font-family: inherit; font-size: 0.95rem; color: var(--inv-text); background: #fff; border: 1px solid var(--inv-border); border-radius: 8px; transition: border-color 0.15s, box-shadow 0.15s; }
.pe-field input:focus,
.pe-field select:focus,
.pe-field textarea:focus { outline: none; border-color: var(--inv-primary); box-shadow: 0 0 0 3px rgba(30,90,138,.15); }
.pe-field textarea { resize: vertical; min-height: 3rem; }
.pe-check { display: flex; align-items: center; gap: 0.5rem; padding-top: 1.6rem; }
.pe-check input[type="checkbox"] { width: 1.1rem; height: 1.1rem; accent-color: var(--inv-accent); cursor: pointer; }
.pe-check label { margin: 0; font-size: 0.9rem; font-weight: 500; color: var(--inv-text); text-transform: none; letter-spacing: 0; cursor: pointer; }
.pe-actions { display: flex; align-items: center; gap: 1rem; padding: 1rem 1.25rem; background: #f8fafc; border-top: 1px solid var(--inv-border); }
.pe-actions__actor { font-size: 0.85rem; color: var(--inv-muted); }
.pe-actions__actor strong { color: var(--inv-text); font-weight: 600; }
.pe-actions__right { margin-left: auto; display: flex; gap: 0.75rem; }
.pe-back { display: inline-flex; align-items: center; gap: 0.4rem; color: var(--inv-muted); font-size: 0.9rem; text-decoration: none; font-weight: 500; transition: color 0.15s; }
.pe-back:hover { color: var(--inv-primary); }

.search-box-user { position: relative; }
.search-box-user .result { position: absolute; z-index: 10; background: #fff; border: 1px solid var(--inv-border); border-radius: 8px; box-shadow: var(--inv-shadow-lg); max-height: 200px; overflow-y: auto; left: 0; right: 0; top: 100%; }
.search-box-user .result p { margin: 0; padding: 0.5rem 0.75rem; cursor: pointer; font-size: 0.9rem; }
.search-box-user .result p:hover { background: #f1f5f9; }
</style>
<script>
function save_job(){
  if(!document.getElementById("part_name").value){ alert("กรุณากรอกชื่อ Part"); document.getElementById("part_name").focus(); return; }
  if(!document.getElementById("part_amount").value){ alert("กรุณากรอกจำนวน Stock"); document.getElementById("part_amount").focus(); return; }
  if(!document.getElementById("part_min_alert").value){ alert("กรุณากรอกจำนวนขั้นต่ำ"); document.getElementById("part_min_alert").focus(); return; }
  if(!document.getElementById("part_price").value){ alert("กรุณากรอกราคา"); document.getElementById("part_price").focus(); return; }
  document.getElementById("form_part").submit();
}

function delete_part(){
  var name = document.getElementById("part_name").value;
  var id = document.getElementById("part_id").value;
  if(!confirm("ต้องการลบ Part นี้ใช่หรือไม่?\n\nID: "+id+"\nชื่อ: "+name+"\n\nการลบไม่สามารถย้อนกลับได้")) return;
  document.getElementById("form_part_delete").submit();
}

$(function(){
  $(".search-box-user input[type='text']").on("keyup input",function(){
    var v=$(this).val(), r=$(this).siblings(".result");
    if(v.length){ $.get("search_cusname.php",{term:v},function(d){r.html(d);}); } else { r.empty(); }
  });
  $(document).on("click",".result p",function(){
    $(this).parents(".search-box-user").find("input[type='text']").val($(this).text());
    $(this).parent(".result").empty();
  });
});
</script>
</head>
<body class="inv-app">
<?php require "title-h.php"; ?>
<main class="inv-main">
  <header class="inv-page-header">
    <a href="stock_overview.php" class="pe-back"><i class="fa fa-arrow-left"></i> กลับภาพรวม Stock</a>
    <h1 class="inv-page-title" style="margin-top:0.5rem;">แก้ไข Part</h1>
  </header>

<form id="form_part" name="form_part" method="post" action="part_save.php">
<input type="hidden" name="status" value="update" />
<input type="hidden" name="part_id" id="part_id" value="<?php echo $h($part_id); ?>">
<input type="hidden" name="part_by" id="part_by" value="<?php echo $h($actorName); ?>" />

  <!-- ข้อมูลทั่วไป -->
  <section class="inv-card">
    <div class="inv-card__head"><i class="fa fa-info-circle"></i> ข้อมูลทั่วไป</div>
    <div class="inv-card__body">
      <div class="pe-grid">
        <div class="pe-field">
          <label for="part_name">ชื่อ Part</label>
          <input type="text" name="part_name" id="part_name" value="<?php echo $h($resultPart['part_name']); ?>">
        </div>
        <div class="pe-field">
          <label for="part_stock_no">Stock No.</label>
          <input type="text" name="part_stock_no" id="part_stock_no" value="<?php echo $h($resultPart['part_stock_no']); ?>">
        </div>
        <div class="pe-field">
          <label for="part_product">Product</label>
          <input type="text" name="part_product" id="part_product" value="<?php echo $h($resultPart['pd_name']); ?>">
        </div>
        <div class="pe-field">
          <label for="part_categories">Categories</label>
          <input type="text" name="part_categories" id="part_categories" value="<?php echo $h($resultCT['ct_name']); ?>">
        </div>
        <div class="pe-field">
          <label for="part_amount">จำนวน Stock</label>
          <input type="number" name="part_amount" id="part_amount" value="<?php echo $h($resultPart['part_amount']); ?>">
        </div>
        <div class="pe-field">
          <label for="part_image">รูปภาพ</label>
          <input type="text" name="part_image" id="part_image" value="<?php echo $h($resultPart['part_image']); ?>">
        </div>
      </div>
    </div>
  </section>

  <!-- สต็อกและการแจ้งเตือน -->
  <section class="inv-card">
    <div class="inv-card__head"><i class="fa fa-bell"></i> สต็อกและการแจ้งเตือน</div>
    <div class="inv-card__body">
      <div class="pe-grid">
        <div class="pe-field">
          <label for="part_min_alert">จำนวนขั้นต่ำ Stock</label>
          <input type="number" name="part_min_alert" id="part_min_alert" value="<?php echo $h($resultPart['part_min_alert']); ?>">
        </div>
        <div class="pe-check">
          <input type="checkbox" name="part_line_alert" id="part_line_alert" value="1" <?php if (!empty($resultPart['part_line_alert'])) { ?>checked<?php } ?>>
          <label for="part_line_alert">แจ้งเตือน Line เมื่อสต็อกต่ำ (ส่งวันละครั้ง)</label>
        </div>
      </div>
    </div>
  </section>

  <!-- การสั่งซื้อ -->
  <section class="inv-card">
    <div class="inv-card__head"><i class="fa fa-shopping-cart"></i> การสั่งซื้อ</div>
    <div class="inv-card__body">
      <div class="pe-grid">
        <div class="pe-field search-box-user">
          <label for="part_vendor">ร้าน Vendor</label>
          <input type="text" name="part_vendor" id="part_vendor" autocomplete="off" value="<?php echo $h($resultPart['part_vendor']); ?>">
          <div class="result"></div>
        </div>
        <div class="pe-field">
          <label for="part_puchase_quantity">จำนวนซื้อ/ครั้ง</label>
          <input type="number" name="part_puchase_quantity" id="part_puchase_quantity" value="<?php echo $h($resultPart['part_puchase_quantity']); ?>">
        </div>
        <div class="pe-field">
          <label for="part_price">ราคา</label>
          <input type="text" name="part_price" id="part_price" value="<?php echo $h($resultPart['part_price']); ?>">
        </div>
        <div class="pe-field">
          <label for="part_link">Link สั่งซื้อ</label>
          <input type="text" name="part_link" id="part_link" value="<?php echo $h($resultPart['part_link']); ?>">
        </div>
        <div class="pe-field">
          <label for="part_shipment">การจัดส่ง</label>
          <select name="part_shipment" id="part_shipment">
            <option value="<?php echo $h($resultPart['part_shipment']); ?>"><?php echo $h($resultPart['part_shipment']); ?></option>
            <option value="ในประเทศ">ในประเทศ</option>
            <option value="ต่างประเทศ">ต่างประเทศ</option>
          </select>
        </div>
        <div class="pe-field">
          <label for="part_transport_company">บริษัทขนส่ง</label>
          <input type="text" name="part_transport_company" id="part_transport_company" value="<?php echo $h($resultPart['part_transport_company']); ?>">
        </div>
        <div class="pe-field">
          <label for="part_leadtime">ระยะเวลาจัดส่ง (วัน)</label>
          <input type="number" name="part_leadtime" id="part_leadtime" value="<?php echo $h($resultPart['part_leadtime']); ?>">
        </div>
        <div class="pe-field">
          <label for="part_period_use">ระยะเวลาใช้ (วัน)</label>
          <input type="number" name="part_period_use" id="part_period_use" value="<?php echo $h($resultPart['part_period_use']); ?>">
        </div>
        <div class="pe-check">
          <input type="checkbox" name="part_check_draft" id="part_check_draft" value="Yes" <?php if (!empty($resultPart['part_check_draft'])) { ?>checked<?php } ?>>
          <label for="part_check_draft">ต้องตรวจร่างก่อน</label>
        </div>
      </div>
    </div>
  </section>

  <!-- สถานะและหมายเหตุ -->
  <section class="inv-card">
    <div class="inv-card__head"><i class="fa fa-clipboard"></i> สถานะและหมายเหตุ</div>
    <div class="inv-card__body">
      <div class="pe-grid">
        <div class="pe-field">
          <label for="part_status_purchase">สถานะสั่งซื้อ</label>
          <select name="part_status_purchase" id="part_status_purchase">
            <option value="<?php echo $h($resultPart['part_status_purchase']); ?>"><?php echo $h($resultPart['part_status_purchase']); ?></option>
            <option value="ยังไม่ได้สั่งซื้อ">ยังไม่ได้สั่งซื้อ</option>
            <option value="สั่งซื้อแล้ว">สั่งซื้อแล้ว</option>
            <option value="ยกเลิกใช้">ยกเลิกใช้</option>
          </select>
        </div>
        <div class="pe-field">
          <label for="part_date_purchase">วันที่สั่งซื้อ</label>
          <input type="date" name="part_date_purchase" id="part_date_purchase" value="<?php echo $h(!empty($resultPart['part_date_purchase']) ? $resultPart['part_date_purchase'] : date('Y-m-d')); ?>">
        </div>
        <div class="pe-field pe-full">
          <label for="part_remarks">หมายเหตุ</label>
          <textarea name="part_remarks" id="part_remarks" rows="2"><?php echo $h($resultPart['part_remarks']); ?></textarea>
        </div>
      </div>
    </div>
    <div class="pe-actions">
      <span class="pe-actions__actor"><i class="fa fa-user"></i> ผู้บันทึก: <strong><?php echo $h($actorName !== '' ? $actorName : '—'); ?></strong></span>
      <div class="pe-actions__right">
        <button type="button" class="inv-btn inv-btn--danger" onclick="delete_part();"><i class="fa fa-trash"></i> ลบ</button>
        <button type="button" class="inv-btn inv-btn--primary" onclick="save_job();"><i class="fa fa-save"></i> บันทึก</button>
      </div>
    </div>
  </section>
</form>

<form id="form_part_delete" name="form_part_delete" method="post" action="part_delete.php">
  <input type="hidden" name="part_id" value="<?php echo $h($part_id); ?>">
</form>
</main>
</body>
</html>
