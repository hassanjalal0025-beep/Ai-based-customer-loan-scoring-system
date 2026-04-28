<?php
require_once 'includes/auth.php';
require_once 'includes/db.php';
requireLogin();
$pageTitle = 'Customers';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isAdmin()) {
    $action = $_POST['action'] ?? '';
    $id = (int)($_POST['cust_id'] ?? 0);
    if ($action === 'delete' && $id) {
        $conn->query("DELETE FROM loan_scores WHERE application_id IN (SELECT id FROM loan_applications WHERE customer_id=$id)");
        $conn->query("DELETE FROM loan_applications WHERE customer_id=$id");
        $conn->query("DELETE FROM customers WHERE id=$id");
        logActivity($conn, 'Deleted customer', 'customer', $id);
        $_SESSION['flash'] = "Customer #$id deleted.";
        header('Location: customers.php'); exit;
    }
}

$customers = $conn->query("
    SELECT c.*, COUNT(a.id) AS total_apps,
           SUM(CASE WHEN a.status='approved' THEN 1 ELSE 0 END) AS approved_apps
    FROM customers c
    LEFT JOIN loan_applications a ON c.id = a.customer_id
    GROUP BY c.id ORDER BY c.created_at DESC
");
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Customers — LoanIQ</title>
<link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
<div class="app-layout">
  <?php include 'includes/sidebar.php'; ?>
  <div class="main-content">
    <?php include 'includes/topbar.php'; ?>
    <div class="page-body">
      <?= flashMsg() ?>
      <div class="card">
        <div class="card-header">
          <span class="card-title">👥 All Customers</span>
          <div style="display:flex;gap:8px">
            <input type="text" class="form-control" style="width:220px;padding:6px 10px;font-size:12.5px" placeholder="🔍 Search..." onkeyup="filterTable('custTbl',this.value)">
            <a href="new-application.php" class="btn btn-primary btn-sm">➕ New Application</a>
          </div>
        </div>
        <div class="card-body" style="padding:0">
          <div class="table-wrap"><table class="data-table" id="custTbl">
            <thead><tr><th>#</th><th>Customer</th><th>CNIC</th><th>Phone</th><th>Employment</th><th>Apps</th><th>Approved</th><th>Action</th></tr></thead>
            <tbody>
              <?php if($customers && $customers->num_rows>0):
                $colors=['#2563EB','#059669','#7C3AED','#0891B2','#D97706','#DC2626']; $i=0;
                while($c=$customers->fetch_assoc()): $col=$colors[$i++%6]; ?>
              <tr data-search="<?= htmlspecialchars(strtolower($c['full_name'].' '.$c['cnic'].' '.$c['phone'])) ?>">
                <td style="color:var(--muted)"><?= $c['id'] ?></td>
                <td>
                  <div style="display:flex;align-items:center;gap:9px">
                    <div class="avatar" style="background:<?= $col ?>"><?= getInitials($c['full_name']) ?></div>
                    <div>
                      <div style="font-weight:600"><?= htmlspecialchars($c['full_name']) ?></div>
                      <div style="font-size:11px;color:var(--muted)"><?= htmlspecialchars($c['email'] ?? '') ?></div>
                    </div>
                  </div>
                </td>
                <td style="font-family:monospace;font-size:12px"><?= htmlspecialchars($c['cnic'] ?? '') ?></td>
                <td><?= htmlspecialchars($c['phone'] ?? '') ?></td>
                <td><span class="pill pill-blue"><?= ucfirst($c['employment_type'] ?? 'N/A') ?></span></td>
                <td style="font-weight:700;text-align:center"><?= $c['total_apps'] ?></td>
                <td style="text-align:center"><span class="pill pill-green"><?= $c['approved_apps'] ?></span></td>
                <td>
                  <div style="display:flex;gap:4px">
                    <a href="applications.php?status=all" class="btn btn-outline btn-xs">View Apps</a>
                    <?php if (isAdmin()): ?>
                    <form method="POST" style="display:inline" onsubmit="return confirmDecision('delete')">
                      <input type="hidden" name="action" value="delete">
                      <input type="hidden" name="cust_id" value="<?= $c['id'] ?>">
                      <button type="submit" class="btn btn-danger btn-xs" title="Delete">🗑</button>
                    </form>
                    <?php endif; ?>
                  </div>
                </td>
              </tr>
              <?php endwhile; else: ?>
              <tr><td colspan="8" style="text-align:center;padding:40px;color:var(--muted)">No customers. <a href="new-application.php">Add one →</a></td></tr>
              <?php endif; ?>
            </tbody>
          </table></div>
        </div>
      </div>
    </div>
  </div>
</div>
<script src="assets/js/main.js"></script>
</body>
</html>
