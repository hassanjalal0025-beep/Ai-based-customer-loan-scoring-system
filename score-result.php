<?php
require_once 'includes/auth.php';
require_once 'includes/db.php';
requireLogin();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'], $_POST['app_id'])) {
    $appId = (int)$_POST['app_id'];
    $action = $_POST['action'];
    if (in_array($action, ['approved','rejected','review'])) {
        $notes = $conn->real_escape_string($_POST['notes'] ?? '');
        $userId = (int)$_SESSION['user_id'];
        $stmt = $conn->prepare("UPDATE loan_applications SET status=?, officer_notes=?, decided_at=NOW(), decided_by=? WHERE id=?");
        $stmt->bind_param('ssii', $action, $notes, $userId, $appId);
        $stmt->execute();
        $stmt->close();
        logActivity($conn, "Decision: $action", 'loan_application', $appId, $notes);
        $_SESSION['flash'] = "Application has been " . ucfirst($action) . " successfully!";
        header("Location: applications.php?status=$action"); exit;
    }
}

$appId = (int)($_GET['id'] ?? 0);
if (!$appId) { header('Location: applications.php?status=all'); exit; }

$result = $conn->query("
    SELECT a.*, c.full_name, c.cnic, c.phone, c.email, c.employment_type, c.monthly_income,
           c.age, c.experience_years, c.credit_history, c.existing_loans, c.dependents, c.property_owned,
           s.total_score, s.income_score, s.credit_score, s.employment_score, s.age_score, s.ratio_score, s.recommendation
    FROM loan_applications a
    LEFT JOIN customers c ON a.customer_id=c.id
    LEFT JOIN loan_scores s ON a.id=s.application_id
    WHERE a.id=$appId
")->fetch_assoc();

if (!$result) { header('Location: applications.php?status=all'); exit; }

$score = (int)($result['total_score'] ?? 0);
$status = $result['status'] ?? 'pending';
$gaugeColor = scoreColor($score);
$gaugeArc = round(($score / 100) * 180);
$factors = [
    'Monthly Income'=>[(int)$result['income_score'],25],
    'Credit History'=>[(int)$result['credit_score'],25],
    'Employment Type'=>[(int)$result['employment_score'],20],
    'Age & Experience'=>[(int)$result['age_score'],15],
    'Loan-to-Income Ratio'=>[(int)$result['ratio_score'],15],
];
$pageTitle = 'Score Result';
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Score Result — LoanIQ</title>
<link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
<div class="app-layout">
  <?php include 'includes/sidebar.php'; ?>
  <div class="main-content">
    <?php include 'includes/topbar.php'; ?>
    <div class="page-body">
      <?= flashMsg() ?>

      <div style="display:grid;grid-template-columns:1fr 1fr;gap:18px;margin-bottom:18px">
        <div class="card">
          <div class="card-header"><span class="card-title">🎯 AI Credit Score</span></div>
          <div class="card-body">
            <div class="gauge-wrap">
              <svg width="200" height="120" viewBox="0 0 200 120">
                <path d="M20,100 A80,80 0 0,1 180,100" fill="none" stroke="#E2E8F0" stroke-width="16" stroke-linecap="round"/>
                <path d="M20,100 A80,80 0 0,1 180,100" fill="none" stroke="<?= $gaugeColor ?>" stroke-width="16" stroke-linecap="round" stroke-dasharray="<?= $gaugeArc * 1.396 ?> 251.2"/>
                <text x="100" y="90" text-anchor="middle" font-size="32" font-weight="800" fill="<?= $gaugeColor ?>" font-family="Syne,sans-serif"><?= $score ?></text>
                <text x="100" y="108" text-anchor="middle" font-size="11" fill="#94A3B8">out of 100</text>
              </svg>
              <span class="gauge-decision" style="background:<?= $score>=75?'#DCFCE7':($score>=50?'#FEF9C3':'#FEE2E2') ?>;color:<?= $gaugeColor ?>">
                <?= $score>=75?'✅ Recommended: APPROVE':($score>=50?'🔄 Recommended: REVIEW':'❌ Recommended: REJECT') ?>
              </span>
            </div>
            <div style="margin-top:20px">
              <?php foreach ($factors as $name => [$pts,$max]): ?>
              <div class="factor-row">
                <span class="factor-name"><?= $name ?></span>
                <div class="factor-track"><div class="factor-fill" style="width:<?= $max>0?round($pts/$max*100):0 ?>%;background:<?= scoreColor($pts/$max*100) ?>"></div></div>
                <span class="factor-pts"><?= $pts ?>/<?= $max ?></span>
              </div>
              <?php endforeach; ?>
            </div>
          </div>
        </div>

        <div class="card">
          <div class="card-header">
            <span class="card-title">📄 Application Details</span>
            <span class="pill <?= statusPill($status) ?>"><?= ucfirst($status) ?></span>
          </div>
          <div class="card-body">
            <div style="display:grid;grid-template-columns:1fr 1fr;gap:10px;font-size:13px">
              <?php
              $fields = [
                ['👤 Customer', $result['full_name'] ?? 'N/A'],
                ['🪪 CNIC', $result['cnic'] ?? 'N/A'],
                ['📞 Phone', $result['phone'] ?? 'N/A'],
                ['📧 Email', $result['email'] ?? 'N/A'],
                ['💼 Employment', ucfirst($result['employment_type'] ?? 'N/A')],
                ['💰 Income', 'Rs. '.number_format($result['monthly_income'] ?? 0)],
                ['💸 Loan Amount', 'Rs. '.number_format($result['loan_amount'] ?? 0)],
                ['🗓 Tenure', ($result['tenure'] ?? 0).' months'],
                ['📝 Purpose', $result['purpose'] ?? 'N/A'],
                ['💳 Credit', ucfirst($result['credit_history'] ?? 'N/A')],
              ];
              foreach ($fields as [$lbl,$val]): ?>
              <div style="background:var(--bg);border-radius:8px;padding:10px 12px">
                <div style="font-size:11px;color:var(--muted);margin-bottom:3px"><?= $lbl ?></div>
                <div style="font-weight:600"><?= htmlspecialchars($val) ?></div>
              </div>
              <?php endforeach; ?>
            </div>
          </div>
        </div>
      </div>

      <?php if (in_array($status, ['pending','review'])): ?>
      <div class="card">
        <div class="card-header"><span class="card-title">⚖️ Officer Decision</span></div>
        <div class="card-body">
          <div class="alert alert-info">ℹ️ After decision, the application will move to the correct section automatically.</div>
          <form method="POST">
            <input type="hidden" name="app_id" value="<?= $appId ?>">
            <div class="form-group">
              <label class="form-label">Officer Notes (optional)</label>
              <textarea name="notes" class="form-control" rows="3" placeholder="Add notes about this decision..."></textarea>
            </div>
            <div style="display:flex;gap:10px;flex-wrap:wrap">
              <button type="submit" name="action" value="approved" class="btn btn-success" onclick="return confirmDecision('approve')">✅ Approve Loan</button>
              <button type="submit" name="action" value="review" class="btn btn-warning" onclick="return confirmDecision('review')">🔄 Send for Review</button>
              <button type="submit" name="action" value="rejected" class="btn btn-danger" onclick="return confirmDecision('reject')">❌ Reject Application</button>
              <a href="applications.php?status=all" class="btn btn-outline">← Back</a>
            </div>
          </form>
        </div>
      </div>
      <?php else: ?>
      <div class="card">
        <div class="card-header"><span class="card-title">📌 Final Decision</span></div>
        <div class="card-body">
          <?php if ($status === 'approved'): ?>
            <div class="alert alert-success">✅ <strong>APPROVED</strong> — Ready for disbursement.</div>
          <?php elseif ($status === 'rejected'): ?>
            <div class="alert alert-danger">❌ <strong>REJECTED</strong> — Application has been rejected.</div>
          <?php endif; ?>
          <?php if (!empty($result['officer_notes'])): ?>
          <div style="margin-top:10px;background:var(--bg);padding:12px;border-radius:8px;font-size:13px">
            <div style="font-size:11px;color:var(--muted);margin-bottom:4px">Officer Notes:</div>
            <?= htmlspecialchars($result['officer_notes']) ?>
          </div>
          <?php endif; ?>
          <div style="margin-top:14px;display:flex;gap:8px">
            <a href="applications.php?status=<?= $status ?>" class="btn btn-primary btn-sm">View <?= ucfirst($status) ?> →</a>
            <a href="applications.php?status=all" class="btn btn-outline btn-sm">All Applications</a>
          </div>
        </div>
      </div>
      <?php endif; ?>

    </div>
  </div>
</div>
<script src="assets/js/main.js"></script>
</body>
</html>
