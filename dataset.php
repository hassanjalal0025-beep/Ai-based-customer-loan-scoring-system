<?php
require_once 'includes/auth.php';
require_once 'includes/db.php';
requireAdmin();
$pageTitle = 'Training Dataset';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'import') {
    $csvPath = __DIR__ . '/data/loaniq_dataset.csv';
    if (file_exists($csvPath)) {
        $conn->query("TRUNCATE TABLE dataset_records");
        $h = fopen($csvPath, 'r');
        $headers = fgetcsv($h); $count = 0;
        while (($row = fgetcsv($h)) !== false) {
            $d = array_combine($headers, $row);
            $sql = "INSERT INTO dataset_records (applicant_id,full_name,age,employment_type,monthly_income,credit_history,experience_years,loan_amount,loan_purpose,loan_tenure_months,existing_loans,dependents,property_owned,loan_income_ratio,income_score,credit_score,employment_score,age_exp_score,ratio_score,total_ai_score,final_decision) VALUES ('".$conn->real_escape_string($d['applicant_id'])."','".$conn->real_escape_string($d['full_name'])."',".(int)$d['age'].",'".$conn->real_escape_string($d['employment_type'])."',".(float)$d['monthly_income'].",'".$conn->real_escape_string($d['credit_history'])."',".(int)$d['experience_years'].",".(float)$d['loan_amount'].",'".$conn->real_escape_string($d['loan_purpose'])."',".(int)$d['loan_tenure_months'].",".(int)$d['existing_loans'].",".(int)$d['dependents'].",".(int)$d['property_owned'].",".(float)$d['loan_income_ratio'].",".(int)$d['income_score'].",".(int)$d['credit_score'].",".(int)$d['employment_score'].",".(int)$d['age_exp_score'].",".(int)$d['ratio_score'].",".(int)$d['total_ai_score'].",'".$conn->real_escape_string($d['final_decision'])."')";
            if ($conn->query($sql)) $count++;
        }
        fclose($h);
        logActivity($conn, "Imported $count dataset records");
        $_SESSION['flash'] = "✅ Imported $count records successfully!";
    } else {
        $_SESSION['flash_error'] = "CSV file not found.";
    }
    header('Location: dataset.php'); exit;
}

$page = max(1, (int)($_GET['page'] ?? 1)); $perPage = 25; $offset = ($page-1)*$perPage;
$df = $_GET['decision'] ?? 'all';
$where = $df!=='all' ? "WHERE final_decision='".$conn->real_escape_string($df)."'" : "";
$total = $conn->query("SELECT COUNT(*) c FROM dataset_records $where")->fetch_assoc()['c'] ?? 0;
$totalPages = max(1, ceil($total/$perPage));
$rows = $conn->query("SELECT * FROM dataset_records $where ORDER BY id LIMIT $perPage OFFSET $offset");

$counts = [
    'all'=>$conn->query("SELECT COUNT(*) c FROM dataset_records")->fetch_assoc()['c']??0,
    'approved'=>$conn->query("SELECT COUNT(*) c FROM dataset_records WHERE final_decision='approved'")->fetch_assoc()['c']??0,
    'review'=>$conn->query("SELECT COUNT(*) c FROM dataset_records WHERE final_decision='review'")->fetch_assoc()['c']??0,
    'rejected'=>$conn->query("SELECT COUNT(*) c FROM dataset_records WHERE final_decision='rejected'")->fetch_assoc()['c']??0,
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Dataset — LoanIQ</title>
<link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
<div class="app-layout">
  <?php include 'includes/sidebar.php'; ?>
  <div class="main-content">
    <?php include 'includes/topbar.php'; ?>
    <div class="page-body">
      <?= flashMsg() ?>

      <div style="background:linear-gradient(135deg,#1E293B,#7C3AED);border-radius:14px;padding:20px;margin-bottom:18px;color:#fff;display:flex;justify-content:space-between;flex-wrap:wrap;gap:10px;align-items:center">
        <div>
          <div style="font-family:var(--font-head);font-size:18px;font-weight:800">🗂️ LoanIQ Training Dataset v1.0</div>
          <div style="font-size:12px;opacity:.85;margin-top:3px">AI training data — <?= number_format($counts['all']) ?> records loaded</div>
        </div>
        <form method="POST" style="display:flex;gap:8px">
          <input type="hidden" name="action" value="import">
          <a href="data/loaniq_dataset.csv" download class="btn" style="background:rgba(255,255,255,.15);color:#fff;border:1px solid rgba(255,255,255,.3)">📥 Download CSV</a>
          <button type="submit" class="btn" style="background:#fff;color:#1E293B;font-weight:700" onclick="return confirm('Re-import dataset from CSV?')">↻ Import Dataset</button>
        </form>
      </div>

      <div class="stats-grid" style="margin-bottom:16px">
        <div class="stat-card" style="cursor:default">
          <div class="stat-top"><div class="stat-icon" style="background:#EFF6FF">📊</div></div>
          <div class="stat-value"><?= number_format($counts['all']) ?></div><div class="stat-label">Total Records</div>
        </div>
        <div class="stat-card" style="cursor:default">
          <div class="stat-top"><div class="stat-icon" style="background:#F0FDF4">✅</div></div>
          <div class="stat-value" style="color:var(--green)"><?= $counts['approved'] ?></div><div class="stat-label">Approved</div>
        </div>
        <div class="stat-card" style="cursor:default">
          <div class="stat-top"><div class="stat-icon" style="background:#FEF9C3">🔄</div></div>
          <div class="stat-value" style="color:var(--gold)"><?= $counts['review'] ?></div><div class="stat-label">Review</div>
        </div>
        <div class="stat-card" style="cursor:default">
          <div class="stat-top"><div class="stat-icon" style="background:#FEF2F2">❌</div></div>
          <div class="stat-value" style="color:var(--red)"><?= $counts['rejected'] ?></div><div class="stat-label">Rejected</div>
        </div>
      </div>

      <div class="card">
        <div class="card-header">
          <span class="card-title">📋 Dataset Records</span>
          <div class="filter-tabs">
            <a href="?decision=all" class="filter-tab <?= $df==='all'?'active':'' ?>">All</a>
            <a href="?decision=approved" class="filter-tab <?= $df==='approved'?'active':'' ?>">✅ Approved</a>
            <a href="?decision=review" class="filter-tab <?= $df==='review'?'active':'' ?>">🔄 Review</a>
            <a href="?decision=rejected" class="filter-tab <?= $df==='rejected'?'active':'' ?>">❌ Rejected</a>
          </div>
        </div>
        <div class="card-body" style="padding:0">
          <div class="table-wrap"><table class="data-table">
            <thead><tr><th>ID</th><th>Name</th><th>Age</th><th>Employment</th><th>Income</th><th>Credit</th><th>Loan</th><th>Score</th><th>Decision</th></tr></thead>
            <tbody>
              <?php if($rows && $rows->num_rows>0): while($r=$rows->fetch_assoc()): ?>
              <tr>
                <td style="font-family:monospace;font-size:11.5px;color:var(--primary)"><?= htmlspecialchars($r['applicant_id']) ?></td>
                <td style="font-weight:600;font-size:12.5px"><?= htmlspecialchars($r['full_name']) ?></td>
                <td><?= $r['age'] ?></td>
                <td><span class="pill pill-blue"><?= ucfirst($r['employment_type']) ?></span></td>
                <td style="font-weight:600">Rs.<?= number_format($r['monthly_income']) ?></td>
                <td><span class="pill <?= $r['credit_history']==='good'?'pill-green':($r['credit_history']==='average'?'pill-yellow':($r['credit_history']==='poor'?'pill-red':'pill-gray')) ?>"><?= $r['credit_history'] ?></span></td>
                <td>Rs.<?= number_format($r['loan_amount']) ?></td>
                <td><span style="font-weight:800;color:<?= scoreColor($r['total_ai_score']) ?>"><?= $r['total_ai_score'] ?></span></td>
                <td><span class="pill <?= statusPill($r['final_decision']) ?>"><?= ucfirst($r['final_decision']) ?></span></td>
              </tr>
              <?php endwhile; else: ?>
              <tr><td colspan="9" style="text-align:center;padding:30px;color:var(--muted)">No dataset records. Click <strong>Import Dataset</strong> button.</td></tr>
              <?php endif; ?>
            </tbody>
          </table></div>
        </div>
        <?php if($totalPages>1): ?>
        <div style="padding:14px 20px;display:flex;justify-content:space-between;align-items:center;border-top:1px solid var(--border)">
          <div style="font-size:12px;color:var(--muted)">Page <?= $page ?> of <?= $totalPages ?></div>
          <div style="display:flex;gap:5px">
            <?php if($page>1): ?><a href="?page=<?= $page-1 ?>&decision=<?= $df ?>" class="btn btn-outline btn-xs">← Prev</a><?php endif; ?>
            <?php for($i=max(1,$page-2);$i<=min($totalPages,$page+2);$i++): ?>
              <a href="?page=<?= $i ?>&decision=<?= $df ?>" class="btn <?= $i==$page?'btn-primary':'btn-outline' ?> btn-xs"><?= $i ?></a>
            <?php endfor; ?>
            <?php if($page<$totalPages): ?><a href="?page=<?= $page+1 ?>&decision=<?= $df ?>" class="btn btn-outline btn-xs">Next →</a><?php endif; ?>
          </div>
        </div>
        <?php endif; ?>
      </div>
    </div>
  </div>
</div>
<script src="assets/js/main.js"></script>
</body>
</html>
