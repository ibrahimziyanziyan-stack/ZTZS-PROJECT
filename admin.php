<?php
session_start();
if(!isset($_SESSION["admin"])) {
    header("Location: adminlogin.php");
    exit;
}

$conn = new mysqli("127.0.0.1", "root", "", "restaurant", 3307);

// Mark as paid
if(isset($_POST["mark_paid"])) {
    $id = (int)$_POST["id"];
    $conn->query("UPDATE orders SET status='Paid' WHERE id=$id");
    header("Location: admin.php"); exit;
}

// Remove order
if(isset($_POST["remove"])) {
    $id = (int)$_POST["id"];
    $conn->query("DELETE FROM orders WHERE id=$id");
    header("Location: admin.php"); exit;
}

$result = $conn->query("SELECT * FROM orders ORDER BY created_at DESC");

// ── ADDED: Stats query ──
$stats = $conn->query("SELECT COUNT(*) as total_orders, SUM(qty * price) as total_revenue FROM orders");
$statsRow = $stats->fetch_assoc();
$totalOrders = $statsRow['total_orders'];
$totalRevenue = $statsRow['total_revenue'] ?? 0;
$today = date("D, d M Y");
// ────────────────────────
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Admin Dashboard</title>
<link href="https://fonts.googleapis.com/css2?family=Outfit:wght@400;500;700&display=swap" rel="stylesheet">
<style>
*{box-sizing:border-box;margin:0;padding:0}
body{background:#081c15;min-height:100vh;font-family:'Outfit',sans-serif;padding:2rem;}
.dash{max-width:1100px;margin:auto;}
.header{text-align:center;margin-bottom:2.5rem;}
.title{font-size:32px;font-weight:700;color:#fff;}
.title span{color:#95d45a}
.top-bar{display:flex;justify-content:space-between;align-items:center;margin-bottom:1rem;}
.refresh-btn{padding:8px 20px;background:#95d45a;border:none;border-radius:20px;cursor:pointer;font-weight:bold;color:#081c15;}
.logout-btn{padding:8px 20px;background:transparent;border:1px solid #f09575;color:#f09575;border-radius:20px;cursor:pointer;font-size:13px;}

/* ── ADDED: Stat card styles ── */
.stats{display:flex;gap:1.2rem;margin-bottom:1.5rem;flex-wrap:wrap;}
.stat-card{flex:1;min-width:160px;background:#0a2318;border:1px solid #1b4332;border-radius:12px;padding:1.2rem 1.5rem;}
.stat-label{color:#6daa3a;font-size:13px;margin-bottom:6px;}
.stat-value{color:#fff;font-size:24px;font-weight:700;}
.stat-value span{color:#95d45a;}
/* ───────────────────────────── */

.tbl-wrap{border:1px solid #1b4332;border-radius:12px;background:#0a2318;overflow:hidden;}
table{width:100%;border-collapse:collapse;font-size:15px;}
th{padding:14px;text-align:left;color:#6daa3a;border-bottom:1px solid #1b4332;}
td{padding:16px 14px;color:#cde8b0;border-bottom:1px solid #122a1c;}
tr:hover{background:#0f2e1c}
.pay-btn,.remove-btn{padding:6px 14px;border-radius:20px;font-size:13px;cursor:pointer;background:transparent;border:1px solid;transition:all 0.2s;}
.pay-btn{border-color:#2d6a4f;color:#95d45a;}
.pay-btn:hover{background:#1b4332;}
.remove-btn{border-color:#f09575;color:#f09575;}
.remove-btn:disabled{opacity:.2;border-color:#444;color:#666;cursor:not-allowed;}
.paid{color:#95d45a;font-size:13px;font-weight:500;}
.empty{text-align:center;padding:2rem;color:#2d6a4f;}
.pending{color:#f0c040;font-size:13px;}
</style>
</head>
<body>
<div class="dash">
  <div class="header">
    <p class="title"><span>Admin</span> Orders</p>
  </div>

  <div class="top-bar">
    <button class="refresh-btn" onclick="location.reload()">🔄 Refresh</button>
    <form method="post" action="adminlogin.php">
      <button class="logout-btn" name="logout">Logout</button>
    </form>
  </div>

  <!-- ── ADDED: Stat cards ── -->
  <div class="stats">
    <div class="stat-card">
      <div class="stat-label">📅 Today</div>
      <div class="stat-value" style="font-size:16px;color:#cde8b0"><?= $today ?></div>
    </div>
    <div class="stat-card">
      <div class="stat-label">🧾 Total Orders</div>
      <div class="stat-value"><span><?= $totalOrders ?></span></div>
    </div>
    <div class="stat-card">
      <div class="stat-label">💰 Total Revenue</div>
      <div class="stat-value">₹<span><?= number_format($totalRevenue, 2) ?></span></div>
    </div>
  </div>
  <!-- ───────────────────────── -->

  <div class="tbl-wrap">
    <table>
      <thead>
        <tr>
          <th>ID</th>
          <th>Table</th>
          <th>Item</th>
         
          <th>Qty</th>
          <th>Price</th>
          <th>Total</th>
          <th>Status</th>
          <th>Time</th>
          <th>Action</th>
        </tr>
      </thead>
      <tbody>
        <?php if($result && $result->num_rows > 0): ?>
          <?php while($row = $result->fetch_assoc()): ?>
          <tr>
            <td>#<?= $row['id'] ?></td>
            <td>Table <?= $row['table_no'] ?></td>
            <td><?= $row['item_name'] ?></td>
            
            <td><?= $row['qty'] ?></td>
            <td>₹<?= $row['price'] ?></td>
            <td>₹<?= $row['qty'] * $row['price'] ?></td>
            <td>
              <?php if($row['status'] == 'Paid'): ?>
                <span class="paid">✓ Paid</span>
              <?php else: ?>
                <span class="pending">⏳ Pending</span>
              <?php endif; ?>
            </td>
            <td><?= $row['created_at'] ?></td>
            <td>
              <?php if($row['status'] != 'Paid'): ?>
                <form method="post" style="display:inline">
                  <input type="hidden" name="id" value="<?= $row['id'] ?>">
                  <button class="pay-btn" name="mark_paid">Mark Paid</button>
                </form>
              <?php endif; ?>
              <form method="post" style="display:inline">
                <input type="hidden" name="id" value="<?= $row['id'] ?>">
                <button class="remove-btn" name="remove"
                  <?= $row['status'] != 'Paid' ? 'disabled' : '' ?>>
                  Remove
                </button>
              </form>
            </td>
          </tr>
          <?php endwhile; ?>
        <?php else: ?>
          <tr><td colspan="10" class="empty">No active orders in queue</td></tr>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>
</body>
</html>
<?php $conn->close(); ?>