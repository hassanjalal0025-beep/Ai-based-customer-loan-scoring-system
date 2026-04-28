<?php
require_once 'includes/auth.php';
require_once 'includes/db.php';
requireLogin();

// ════════════════════════════════════════════════════════════
// HANDLE ALL POST ACTIONS (Approve/Reject/Review/Delete/Edit)
// ════════════════════════════════════════════════════════════
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $appId  = (int)($_POST['app_id'] ?? 0);

    if ($appId > 0) {
        // ── DECISION ACTIONS (Approve / Reject / Review) ──
        if (in_array($action, ['approved','rejected','review'])) {
            $notes = $conn->real_escape_string($_POST['notes'] ?? '');
            $userId = (int)$_SESSION['user_id'];
            $stmt = $conn->prepare("UPDATE loan_applications
                SET status=?, officer_notes=?, decided_at=NOW(), decided_by=?
                WHERE id=?");
            $stmt->bind_param('ssii', $action, $notes, $userId, $appId);
            if ($stmt->execute()) {
                logActivity($conn, "Application $action", 'loan_application', $appId, $notes);
                $_SESSION['flash'] = "Application #$appId has been " . ucfirst($action) . " successfully.";
            }
            $stmt->close();
            header("Location: applications.php?status=$action"); exit;
        }

        // ── DELETE ──
        if ($action === 'delete') {
            $conn->query("DELETE FROM loan_scores WHERE application_id=$appId");
            $conn->query("DELETE FROM loan_applications WHERE id=$appId");
            logActivity($conn, 'Deleted application', 'loan_application', $appId);
            $_SESSION['flash'] = "Application #$appId deleted successfully.";
            header("Location: applications.php?status=" . ($_POST['return_status'] ?? 'all')); exit;
        }

        // ── UPDATE (edit details) ──
        if ($action === 'update') {
            $amount  = (float)($_POST['loan_amount'] ?? 0);
            $purpose = $conn->real_escape_string($_POST['purpose'] ?? '');
            $tenure  = (int)($_POST['tenure'] ?? 12);
            $rate    = (float)($_POST['interest_rate'] ?? 12);
            $stmt = $conn->prepare("UPDATE loan_applications
                SET loan_amount=?, purpose=?, tenure=?, interest_rate=?
                WHERE id=?");
            $stmt->bind_param('dsidi', $amount, $purpose, $tenure, $rate, $appId);
            $stmt->execute(); $stmt->close();
            logActivity($conn, 'Updated application', 'loan_application', $appId);
            $_SESSION['flash'] = "Application #$appId updated successfully.";
            header("Location: applications.php?status=" . ($_POST['return_status'] ?? 'all')); exit;
        }
    }
}

// ════════════════════════════════════════════════════════════
// FILTER BY STATUS
// ════════════════════════════════════════════════════════════
$validStatuses = ['all','pending','approved','rejected','review'];
$activeStatus  = in_array($_GET['status'] ?? '', $validStatuses) ? $_GET['status'] : 'all';

// Counts for tabs
function getCount($conn, $status) {
    $where = $status === 'all' ? '' : "WHERE status='$status'";
    return $conn->query("SELECT COUNT(*) c FROM loan_applications $where")->fetch_assoc()['c'] ?? 0;
}
$counts = [
    'all'=>getCount($conn,'all'), 'pending'=>getCount($conn,'pending'),
    'approved'=>getCount($conn,'approved'), 'rejected'=>getCount($conn,'rejected'),
    'review'=>getCount($conn,'review'),
];

$where = $activeStatus === 'all' ? '' : "WHERE a.status='$activeStatus'";
$apps  = $conn->query("
    SELECT a.id, c.full_name, c.cnic, a.loan_amount, a.purpose, a.tenure, a.interest_rate,
           a.status, a.created_at, a.decided_at, COALESCE(s.total_score,0) AS score
    FROM loan_applications a
    LEFT JOIN customers c ON a.customer_id=c.id
    LEFT JOIN loan_scores s ON a.id=s.application_id
    $where ORDER BY a.created_at DESC
");

$pageTitle = match($activeStatus) {
    'approved'=>'Approved Applications','rejected'=>'Rejected Applications',
    'review'=>'Under Review','pending'=>'Pending Applications',
    default=>'All Applications'
};
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title><?= $pageTitle ?> — LoanIQ</title>
<link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
<div class="app-layout">
  <?php include 'includes/sidebar.php'; ?>
  <div class="main-content">
    <?php include 'includes/topbar.php'; ?>
    <div class="page-body">
      <?= flashMsg() ?>

      <!-- FILTER TABS -->
      <div class="card" style="margin-bottom:20px">
        <div class="card-body" style="padding:12px 16px">
          <div style="display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:10px">
            <div class="filter-tabs">
              <?php foreach ([
                'all'=>['📋','All'],'pending'=>['⏳','Pending'],
                'approved'=>['✅','Approved'],'rejected'=>['❌','Rejected'],
                'review'=>['🔄','Review']
              ] as $key=>[$ic,$lbl]): ?>
                <a href="applications.php?status=<?= $key ?>" class="filter-tab <?= $activeStatus===$key?'active':'' ?>">
                  <?= $ic ?> <?= $lbl ?> <span style="opacity:.6;font-size:10px">(<?= $counts[$key] ?>)</span>
                </a>
              <?php endforeach; ?>
            </div>
            <a href="new-application.php" class="btn btn-primary btn-sm">➕ New Application</a>
          </div>
        </div>
      </div>

      <!-- BANNER -->
      <?php
      $banners = [
        'approved'=>['#DCFCE7','#BBF7D0','#15803D','✅','Approved loan applications.'],
        'rejected'=>['#FEE2E2','#FECACA','#DC2626','❌','Rejected loan applications.'],
        'review'=>['#FEF9C3','#FDE68A','#B45309','🔄','Applications under manual review.'],
        'pending'=>['#DBEAFE','#BFDBFE','#1D4ED8','⏳','Applications pending decision.'],
      ];
      if (isset($banners[$activeStatus])):
        [$bg,$br,$col,$ic,$msg] = $banners[$activeStatus];
      ?>
      <div style="background:<?= $bg ?>;border:1px solid <?= $br ?>;border-radius:10px;padding:10px 16px;margin-bottom:16px;font-size:13px;color:<?= $col ?>;display:flex;align-items:center;gap:8px">
        <?= $ic ?> <strong><?= $pageTitle ?>:</strong> <?= $msg ?>
        <span style="margin-left:auto;font-weight:700"><?= $counts[$activeStatus] ?> record(s)</span>
      </div>
      <?php endif; ?>

      <!-- TABLE -->
      <div class="card">
        <div class="card-header">
          <span class="card-title">📋 <?= $pageTitle ?></span>
          <input type="text" class="form-control" style="width:220px;padding:6px 10px;font-size:12.5px" placeholder="🔍 Search..." onkeyup="filterTable('appsTbl',this.value)">
        </div>
        <div class="card-body" style="padding:0">
          <div class="table-wrap"><table class="data-table" id="appsTbl">
            <thead><tr><th>#</th><th>Customer</th><th>Amount</th><th>Purpose</th><th>Tenure</th><th>Score</th><th>Status</th><th>Date</th><th>Actions</th></tr></thead>
            <tbody>
              <?php if($apps && $apps->num_rows>0): while($r=$apps->fetch_assoc()): ?>
              <tr data-search="<?= htmlspecialchars(strtolower(($r['full_name']??'').' '.($r['cnic']??'').' '.($r['purpose']??''))) ?>">
                <td style="color:var(--muted);font-size:12px;font-weight:600">#<?= $r['id'] ?></td>
                <td>
                  <div style="display:flex;align-items:center;gap:9px">
                    <div class="avatar" style="background:var(--primary);font-size:11px"><?= getInitials($r['full_name']??'U') ?></div>
                    <div>
                      <div style="font-weight:600;font-size:13px"><?= htmlspecialchars($r['full_name']??'N/A') ?></div>
                      <div style="font-size:11px;color:var(--muted)"><?= htmlspecialchars($r['cnic']??'') ?></div>
                    </div>
                  </div>
                </td>
                <td style="font-weight:700">Rs. <?= number_format($r['loan_amount']) ?></td>
                <td><?= htmlspecialchars($r['purpose']??'') ?></td>
                <td><?= $r['tenure'] ?> mo.</td>
                <td>
                  <div class="score-bar-wrap">
                    <div class="score-bar-track"><div class="score-bar-fill" style="width:<?= $r['score'] ?>%;background:<?= scoreColor($r['score']) ?>"></div></div>
                    <span class="score-num" style="color:<?= scoreColor($r['score']) ?>"><?= $r['score'] ?></span>
                  </div>
                </td>
                <td><span class="pill <?= statusPill($r['status']) ?>"><?= ucfirst($r['status']) ?></span></td>
                <td style="color:var(--muted);font-size:12px"><?= date('d M Y', strtotime($r['created_at'])) ?></td>
                <td>
                  <div style="display:flex;gap:4px;flex-wrap:wrap">
                    <a href="score-result.php?id=<?= $r['id'] ?>" class="btn btn-primary btn-xs" title="View details">👁 View</a>

                    <?php if(in_array($r['status'],['pending','review'])): ?>
                    <!-- ✅ APPROVE BUTTON -->
                    <form method="POST" style="display:inline" onsubmit="return confirmDecision('approve')">
                      <input type="hidden" name="action" value="approved">
                      <input type="hidden" name="app_id" value="<?= $r['id'] ?>">
                      <input type="hidden" name="notes" value="Approved via quick action">
                      <button type="submit" class="btn btn-success btn-xs" title="Approve">✅</button>
                    </form>
                    <!-- ❌ REJECT BUTTON -->
                    <form method="POST" style="display:inline" onsubmit="return confirmDecision('reject')">
                      <input type="hidden" name="action" value="rejected">
                      <input type="hidden" name="app_id" value="<?= $r['id'] ?>">
                      <input type="hidden" name="notes" value="Rejected via quick action">
                      <button type="submit" class="btn btn-danger btn-xs" title="Reject">❌</button>
                    </form>
                    <!-- 🔄 REVIEW BUTTON -->
                    <?php if($r['status']!=='review'): ?>
                    <form method="POST" style="display:inline" onsubmit="return confirmDecision('review')">
                      <input type="hidden" name="action" value="review">
                      <input type="hidden" name="app_id" value="<?= $r['id'] ?>">
                      <input type="hidden" name="notes" value="Sent for review">
                      <button type="submit" class="btn btn-warning btn-xs" title="Review">🔄</button>
                    </form>
                    <?php endif; ?>
                    <?php endif; ?>

                    <!-- ✏️ EDIT -->
                    <button class="btn btn-outline btn-xs" onclick="openEditModal(<?= $r['id'] ?>,<?= $r['loan_amount'] ?>,'<?= addslashes($r['purpose']??'') ?>',<?= $r['tenure'] ?>,<?= $r['interest_rate']??12 ?>)" title="Edit">✏️</button>

                    <!-- 🗑 DELETE -->
                    <form method="POST" style="display:inline" onsubmit="return confirmDecision('delete')">
                      <input type="hidden" name="action" value="delete">
                      <input type="hidden" name="app_id" value="<?= $r['id'] ?>">
                      <input type="hidden" name="return_status" value="<?= $activeStatus ?>">
                      <button type="submit" class="btn btn-danger btn-xs" title="Delete">🗑</button>
                    </form>
                  </div>
                </td>
              </tr>
              <?php endwhile; else: ?>
              <tr><td colspan="9" style="text-align:center;padding:40px;color:var(--muted)">
                <?php
                $msgs=['approved'=>'✅ No approved applications.','rejected'=>'❌ No rejected applications.','review'=>'🔄 No applications under review.','pending'=>'⏳ No pending applications.','all'=>'📋 No applications. <a href="new-application.php">Submit one →</a>'];
                echo $msgs[$activeStatus] ?? 'No records.';
                ?>
              </td></tr>
              <?php endif; ?>
            </tbody>
          </table></div>
        </div>
      </div>

    </div>
  </div>
</div>

<!-- EDIT MODAL -->
<div class="modal-bg" id="editModal">
  <div class="modal-card">
    <div class="modal-head">
      <h3>✏️ Edit Application</h3>
      <button class="modal-close" onclick="closeModal('editModal')">×</button>
    </div>
    <form method="POST">
      <input type="hidden" name="action" value="update">
      <input type="hidden" name="app_id" id="edit_id">
      <input type="hidden" name="return_status" value="<?= $activeStatus ?>">
      <div class="modal-body">
        <div class="form-group"><label class="form-label">Loan Amount (Rs.)</label><input type="number" name="loan_amount" id="edit_amount" class="form-control" required></div>
        <div class="form-group"><label class="form-label">Purpose</label>
          <select name="purpose" id="edit_purpose" class="form-control form-select" required>
            <option>Home Purchase</option><option>Car Loan</option><option>Business Expansion</option>
            <option>Education</option><option>Medical</option><option>Personal</option>
          </select>
        </div>
        <div class="form-row">
          <div class="form-group"><label class="form-label">Tenure (months)</label><input type="number" name="tenure" id="edit_tenure" class="form-control" min="3" max="360" required></div>
          <div class="form-group"><label class="form-label">Interest Rate (%)</label><input type="number" name="interest_rate" id="edit_rate" class="form-control" step="0.1" min="1" max="50" required></div>
        </div>
      </div>
      <div class="modal-foot">
        <button type="button" class="btn btn-outline" onclick="closeModal('editModal')">Cancel</button>
        <button type="submit" class="btn btn-primary">💾 Save Changes</button>
      </div>
    </form>
  </div>
</div>

<script src="assets/js/main.js"></script>
<script>
function openEditModal(id, amount, purpose, tenure, rate){
  document.getElementById('edit_id').value=id;
  document.getElementById('edit_amount').value=amount;
  document.getElementById('edit_purpose').value=purpose;
  document.getElementById('edit_tenure').value=tenure;
  document.getElementById('edit_rate').value=rate;
  openModal('editModal');
}
</script>
</body>
</html>
