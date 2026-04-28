<?php
require_once 'includes/auth.php';
require_once 'includes/db.php';
requireLogin();
$pageTitle = 'Dashboard';

$total    = $conn->query("SELECT COUNT(*) c FROM loan_applications")->fetch_assoc()['c'] ?? 0;
$pending  = $conn->query("SELECT COUNT(*) c FROM loan_applications WHERE status='pending'")->fetch_assoc()['c'] ?? 0;
$approved = $conn->query("SELECT COUNT(*) c FROM loan_applications WHERE status='approved'")->fetch_assoc()['c'] ?? 0;
$rejected = $conn->query("SELECT COUNT(*) c FROM loan_applications WHERE status='rejected'")->fetch_assoc()['c'] ?? 0;
$review   = $conn->query("SELECT COUNT(*) c FROM loan_applications WHERE status='review'")->fetch_assoc()['c'] ?? 0;
$customers= $conn->query("SELECT COUNT(*) c FROM customers")->fetch_assoc()['c'] ?? 0;

$recent = $conn->query("
    SELECT a.id, c.full_name, a.loan_amount, a.purpose, a.status, COALESCE(s.total_score,0) AS score, a.created_at
    FROM loan_applications a LEFT JOIN customers c ON a.customer_id=c.id
    LEFT JOIN loan_scores s ON a.id=s.application_id
    ORDER BY a.created_at DESC LIMIT 5
");
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Dashboard — LoanIQ</title>
<link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
<div class="app-layout">
  <?php include 'includes/sidebar.php'; ?>
  <div class="main-content">
    <?php include 'includes/topbar.php'; ?>
    <div class="page-body">
      <?= flashMsg() ?>

      <div class="stats-grid">
        <a href="applications.php?status=all" class="stat-card">
          <div class="stat-top"><div class="stat-icon" style="background:#EFF6FF">📋</div><span class="stat-change neutral">Total</span></div>
          <div class="stat-value"><?= $total ?></div><div class="stat-label">Total Applications</div><div class="stat-footer">→ View all</div>
        </a>
        <a href="applications.php?status=approved" class="stat-card">
          <div class="stat-top"><div class="stat-icon" style="background:#F0FDF4">✅</div><span class="stat-change up">+<?= $approved ?></span></div>
          <div class="stat-value" style="color:var(--green)"><?= $approved ?></div><div class="stat-label">Approved</div><div class="stat-footer">→ View approved</div>
        </a>
        <a href="applications.php?status=rejected" class="stat-card">
          <div class="stat-top"><div class="stat-icon" style="background:#FEF2F2">❌</div><span class="stat-change down"><?= $rejected ?></span></div>
          <div class="stat-value" style="color:var(--red)"><?= $rejected ?></div><div class="stat-label">Rejected</div><div class="stat-footer">→ View rejected</div>
        </a>
        <a href="applications.php?status=pending" class="stat-card">
          <div class="stat-top"><div class="stat-icon" style="background:#FFFBEB">⏳</div><span class="stat-change neutral"><?= $pending ?></span></div>
          <div class="stat-value" style="color:var(--gold)"><?= $pending ?></div><div class="stat-label">Pending</div><div class="stat-footer">→ Awaiting decision</div>
        </a>
      </div>

      <div class="card" style="margin-bottom:22px">
        <div class="card-header"><span class="card-title">⚡ Quick Actions</span></div>
        <div class="card-body">
          <div class="quick-actions-grid">
            <a href="new-application.php" class="quick-action-btn qa-blue"><div class="qa-icon" style="background:#EFF6FF">➕</div><div class="qa-label">New Application</div><div class="qa-sub">Submit loan request</div></a>
            <a href="applications.php?status=pending" class="quick-action-btn qa-gold"><div class="qa-icon" style="background:#FFFBEB">⏳</div><div class="qa-label">Pending (<?= $pending ?>)</div><div class="qa-sub">Awaiting decision</div></a>
            <a href="applications.php?status=review" class="quick-action-btn qa-teal"><div class="qa-icon" style="background:#F0FDFA">🔄</div><div class="qa-label">Review (<?= $review ?>)</div><div class="qa-sub">Manual evaluation</div></a>
            <a href="customers.php" class="quick-action-btn qa-green"><div class="qa-icon" style="background:#F0FDF4">👥</div><div class="qa-label">Customers (<?= $customers ?>)</div><div class="qa-sub">View all</div></a>
            <a href="applications.php?status=approved" class="quick-action-btn qa-green"><div class="qa-icon" style="background:#F0FDF4">✅</div><div class="qa-label">Approved (<?= $approved ?>)</div><div class="qa-sub">Disbursed</div></a>
            <a href="applications.php?status=rejected" class="quick-action-btn qa-red"><div class="qa-icon" style="background:#FEF2F2">❌</div><div class="qa-label">Rejected (<?= $rejected ?>)</div><div class="qa-sub">Declined</div></a>
            <a href="applications.php?status=all" class="quick-action-btn qa-blue"><div class="qa-icon" style="background:#EFF6FF">📋</div><div class="qa-label">All Applications</div><div class="qa-sub">Complete history</div></a>
            <?php if (isAdmin()): ?>
            <a href="employees.php" class="quick-action-btn qa-purple"><div class="qa-icon" style="background:#FAF5FF">👔</div><div class="qa-label">Employees</div><div class="qa-sub">Manage staff</div></a>
            <?php else: ?>
            <a href="new-application.php" class="quick-action-btn qa-teal"><div class="qa-icon" style="background:#F0FDFA">👤</div><div class="qa-label">Add Customer</div><div class="qa-sub">New application</div></a>
            <?php endif; ?>
          </div>
        </div>
      </div>

      <div class="charts-row">
        <div class="card">
          <div class="card-header"><span class="card-title">📈 Monthly Trend</span></div>
          <div class="card-body"><canvas id="barChart" height="180"></canvas></div>
        </div>
        <div class="card">
          <div class="card-header"><span class="card-title">🍩 Status Distribution</span></div>
          <div class="card-body" style="display:flex;flex-direction:column;align-items:center">
            <canvas id="donutChart" height="200" width="200"></canvas>
            <div style="display:flex;flex-wrap:wrap;gap:8px;margin-top:12px;justify-content:center;font-size:12px">
              <span style="display:flex;align-items:center;gap:4px"><span style="width:10px;height:10px;border-radius:50%;background:#059669"></span>Approved</span>
              <span style="display:flex;align-items:center;gap:4px"><span style="width:10px;height:10px;border-radius:50%;background:#DC2626"></span>Rejected</span>
              <span style="display:flex;align-items:center;gap:4px"><span style="width:10px;height:10px;border-radius:50%;background:#D97706"></span>Pending</span>
              <span style="display:flex;align-items:center;gap:4px"><span style="width:10px;height:10px;border-radius:50%;background:#0891B2"></span>Review</span>
            </div>
          </div>
        </div>
      </div>

      <div class="card">
        <div class="card-header"><span class="card-title">📋 Recent Applications</span><a href="applications.php?status=all" class="btn btn-outline btn-sm">View All →</a></div>
        <div class="card-body" style="padding:0">
          <div class="table-wrap"><table class="data-table">
            <thead><tr><th>#</th><th>Customer</th><th>Amount</th><th>Purpose</th><th>Score</th><th>Status</th><th>Date</th><th>Action</th></tr></thead>
            <tbody>
              <?php if($recent && $recent->num_rows>0): while($r=$recent->fetch_assoc()): ?>
              <tr>
                <td style="color:var(--muted);font-size:12px">#<?= $r['id'] ?></td>
                <td><div style="display:flex;align-items:center;gap:8px"><div class="avatar" style="background:var(--primary);font-size:11px"><?= getInitials($r['full_name']??'U') ?></div><span style="font-weight:600"><?= htmlspecialchars($r['full_name']??'N/A') ?></span></div></td>
                <td style="font-weight:700">Rs. <?= number_format($r['loan_amount']) ?></td>
                <td><?= htmlspecialchars($r['purpose']??'') ?></td>
                <td>
                  <div class="score-bar-wrap">
                    <div class="score-bar-track"><div class="score-bar-fill" style="width:<?= $r['score'] ?>%;background:<?= scoreColor($r['score']) ?>"></div></div>
                    <span class="score-num" style="color:<?= scoreColor($r['score']) ?>"><?= $r['score'] ?></span>
                  </div>
                </td>
                <td><span class="pill <?= statusPill($r['status']) ?>"><?= ucfirst($r['status']) ?></span></td>
                <td style="color:var(--muted);font-size:12px"><?= date('d M Y', strtotime($r['created_at'])) ?></td>
                <td><a href="score-result.php?id=<?= $r['id'] ?>" class="btn btn-primary btn-xs">View</a></td>
              </tr>
              <?php endwhile; else: ?>
              <tr><td colspan="8" style="text-align:center;padding:30px;color:var(--muted)">No applications yet. <a href="new-application.php">Submit one →</a></td></tr>
              <?php endif; ?>
            </tbody>
          </table></div>
        </div>
      </div>
    </div>
  </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/chart.js@4/dist/chart.umd.min.js"></script>
<script src="assets/js/main.js"></script>
<script>
new Chart(document.getElementById('barChart'),{type:'bar',data:{labels:['Jan','Feb','Mar','Apr','May','Jun','Jul','Aug','Sep','Oct','Nov','Dec'],datasets:[{label:'Apps',data:[4,7,5,9,12,8,11,14,10,13,15,9],backgroundColor:'#2563EB',borderRadius:6}]},options:{responsive:true,plugins:{legend:{display:false}},scales:{y:{grid:{color:'#F1F5F9'}},x:{grid:{display:false}}}}});
new Chart(document.getElementById('donutChart'),{type:'doughnut',data:{labels:['Approved','Rejected','Pending','Review'],datasets:[{data:[<?= $approved ?>,<?= $rejected ?>,<?= $pending ?>,<?= $review ?>],backgroundColor:['#059669','#DC2626','#D97706','#0891B2'],borderWidth:0}]},options:{responsive:true,cutout:'68%',plugins:{legend:{display:false}}}});
</script>
</body>
</html>
