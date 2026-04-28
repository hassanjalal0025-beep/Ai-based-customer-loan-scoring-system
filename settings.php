<?php
require_once 'includes/auth.php';
require_once 'includes/db.php';
requireAdmin();
$pageTitle = 'Predictor Settings';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'save') {
        $w1 = (int)($_POST['weight_income'] ?? 25);
        $w2 = (int)($_POST['weight_credit'] ?? 25);
        $w3 = (int)($_POST['weight_employment'] ?? 20);
        $w4 = (int)($_POST['weight_age'] ?? 15);
        $w5 = (int)($_POST['weight_ratio'] ?? 15);
        $tApp = (int)($_POST['threshold_approve'] ?? 75);
        $tRev = (int)($_POST['threshold_review'] ?? 50);
        $cg = (int)($_POST['credit_good'] ?? 25);
        $ca = (int)($_POST['credit_average'] ?? 15);
        $cp = (int)($_POST['credit_poor'] ?? 5);
        $cn = (int)($_POST['credit_none'] ?? 10);
        $bp = (int)($_POST['bonus_property'] ?? 3);
        $bn = (int)($_POST['bonus_noloan'] ?? 2);
        $pl = (int)($_POST['penalty_loans'] ?? 5);
        $pd = (int)($_POST['penalty_dependents'] ?? 3);
        $aMin = (int)($_POST['age_min'] ?? 25);
        $aMax = (int)($_POST['age_max'] ?? 45);
        $rEx = (float)($_POST['ratio_excellent'] ?? 0.30);
        $rGd = (float)($_POST['ratio_good'] ?? 0.50);
        $rAv = (float)($_POST['ratio_average'] ?? 0.70);

        $totalW = $w1+$w2+$w3+$w4+$w5;
        if ($totalW !== 100) {
            $_SESSION['flash_error'] = "Factor weights must total exactly 100. Current total: $totalW";
        } else {
            $sql = "UPDATE scoring_config SET
                weight_income=$w1, weight_credit=$w2, weight_employment=$w3, weight_age=$w4, weight_ratio=$w5,
                threshold_approve=$tApp, threshold_review=$tRev,
                credit_good=$cg, credit_average=$ca, credit_poor=$cp, credit_none=$cn,
                bonus_property=$bp, bonus_noloan=$bn, penalty_loans=$pl, penalty_dependents=$pd,
                age_min=$aMin, age_max=$aMax,
                ratio_excellent=$rEx, ratio_good=$rGd, ratio_average=$rAv
                WHERE id=1";
            if ($conn->query($sql)) {
                logActivity($conn, 'Updated predictor settings', 'settings');
                $_SESSION['flash'] = '✅ Predictor settings saved successfully!';
            } else {
                $_SESSION['flash_error'] = 'Save failed: ' . $conn->error;
            }
        }
        header('Location: settings.php'); exit;
    }

    if ($action === 'reset') {
        $conn->query("UPDATE scoring_config SET
            weight_income=25, weight_credit=25, weight_employment=20, weight_age=15, weight_ratio=15,
            threshold_approve=75, threshold_review=50,
            credit_good=25, credit_average=15, credit_poor=5, credit_none=10,
            bonus_property=3, bonus_noloan=2, penalty_loans=5, penalty_dependents=3,
            age_min=25, age_max=45,
            ratio_excellent=0.30, ratio_good=0.50, ratio_average=0.70
            WHERE id=1");
        logActivity($conn, 'Reset predictor settings to defaults');
        $_SESSION['flash'] = '↺ Settings reset to defaults!';
        header('Location: settings.php'); exit;
    }
}

$cfg = loadScoringConfig($conn);
$datasetCount = $conn->query("SELECT COUNT(*) c FROM dataset_records")->fetch_assoc()['c'] ?? 0;
$datasetApproved = $conn->query("SELECT COUNT(*) c FROM dataset_records WHERE final_decision='approved'")->fetch_assoc()['c'] ?? 0;
$datasetReview = $conn->query("SELECT COUNT(*) c FROM dataset_records WHERE final_decision='review'")->fetch_assoc()['c'] ?? 0;
$datasetRejected = $conn->query("SELECT COUNT(*) c FROM dataset_records WHERE final_decision='rejected'")->fetch_assoc()['c'] ?? 0;
$avgScore = $conn->query("SELECT AVG(total_ai_score) a FROM dataset_records")->fetch_assoc()['a'] ?? 0;
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Predictor Settings — LoanIQ Admin</title>
<link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
<div class="app-layout">
  <?php include 'includes/sidebar.php'; ?>
  <div class="main-content">
    <?php include 'includes/topbar.php'; ?>
    <div class="page-body">
      <?= flashMsg() ?>

      <!-- HEADER -->
      <div style="background:linear-gradient(135deg,#1E293B,#2563EB);border-radius:14px;padding:22px 24px;margin-bottom:20px;color:#fff;display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:12px">
        <div>
          <div style="font-family:var(--font-head);font-size:18px;font-weight:800;margin-bottom:4px">🎛️ Predictor Settings</div>
          <div style="font-size:12.5px;opacity:.85">Customize the AI scoring engine — Trained on <strong><?= $datasetCount ?: '1,000' ?> records</strong> from LoanIQ Dataset v1.0</div>
        </div>
        <form method="POST" style="display:flex;gap:8px">
          <button type="submit" name="action" value="reset" class="btn" style="background:rgba(255,255,255,.15);color:#fff;border:1px solid rgba(255,255,255,.3)" onclick="return confirm('Reset all settings to defaults?')">↺ Reset Defaults</button>
        </form>
      </div>

      <!-- DATASET INFO -->
      <div class="card" style="margin-bottom:18px">
        <div class="card-header"><span class="card-title">📊 Training Dataset — LoanIQ Dataset v1.0</span><a href="dataset.php" class="btn btn-outline btn-sm">View Dataset →</a></div>
        <div class="card-body">
          <div style="display:grid;grid-template-columns:repeat(5,1fr);gap:12px">
            <div style="background:#EFF6FF;padding:14px;border-radius:10px;text-align:center;border:1px solid #BFDBFE">
              <div style="font-family:var(--font-head);font-size:22px;font-weight:800;color:#2563EB"><?= number_format($datasetCount) ?></div>
              <div style="font-size:11px;color:var(--muted);margin-top:2px">Total Records</div>
            </div>
            <div style="background:#F0FDF4;padding:14px;border-radius:10px;text-align:center;border:1px solid #BBF7D0">
              <div style="font-family:var(--font-head);font-size:22px;font-weight:800;color:#059669"><?= $datasetApproved ?></div>
              <div style="font-size:11px;color:var(--muted);margin-top:2px">Approved</div>
            </div>
            <div style="background:#FEF9C3;padding:14px;border-radius:10px;text-align:center;border:1px solid #FDE68A">
              <div style="font-family:var(--font-head);font-size:22px;font-weight:800;color:#B45309"><?= $datasetReview ?></div>
              <div style="font-size:11px;color:var(--muted);margin-top:2px">Review</div>
            </div>
            <div style="background:#FEF2F2;padding:14px;border-radius:10px;text-align:center;border:1px solid #FECACA">
              <div style="font-family:var(--font-head);font-size:22px;font-weight:800;color:#DC2626"><?= $datasetRejected ?></div>
              <div style="font-size:11px;color:var(--muted);margin-top:2px">Rejected</div>
            </div>
            <div style="background:#FAF5FF;padding:14px;border-radius:10px;text-align:center;border:1px solid #DDD6FE">
              <div style="font-family:var(--font-head);font-size:22px;font-weight:800;color:#7C3AED"><?= number_format($avgScore, 1) ?></div>
              <div style="font-size:11px;color:var(--muted);margin-top:2px">Avg Score</div>
            </div>
          </div>
        </div>
      </div>

      <form method="POST" id="settingsForm">
        <input type="hidden" name="action" value="save">

        <div style="display:grid;grid-template-columns:1fr 1fr;gap:16px;margin-bottom:16px">

          <!-- FACTOR WEIGHTS -->
          <div class="card">
            <div class="card-header">
              <span class="card-title">⚖️ Factor Weights (Total = 100)</span>
              <span id="totalWeightBadge" class="pill pill-green">100 / 100</span>
            </div>
            <div class="card-body">
              <div id="weightWarn" class="alert alert-danger" style="display:none">⚠️ Total must equal 100!</div>

              <?php
              $factors = [
                ['weight_income','💰 Monthly Income','#2563EB','w1', 'Based on income brackets: <15K=2pts · 80K=20pts · 150K+=25pts'],
                ['weight_credit','💳 Credit History','#059669','w2', 'Good=max · Average=60% · Poor=20% · None=40%'],
                ['weight_employment','💼 Employment','#7C3AED','w3', 'Govt=max · Salaried=80% · Business=65% · Freelance=40%'],
                ['weight_age','👤 Age & Experience','#D97706','w4', 'Age 25-45 preferred · 5yr+ exp = bonus'],
                ['weight_ratio','📊 Loan/Income Ratio','#0891B2','w5', '≤0.3=max · ≤0.5=good · ≤0.7=avg'],
              ];
              foreach ($factors as [$key,$label,$color,$slug,$hint]):
                $val = $cfg[$key];
              ?>
              <div class="form-group">
                <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:6px">
                  <label class="form-label" style="margin:0"><?= $label ?></label>
                  <span style="font-family:var(--font-head);font-size:16px;font-weight:800;color:<?= $color ?>" id="<?= $slug ?>val"><?= $val ?></span>
                </div>
                <input type="range" name="<?= $key ?>" id="<?= $slug ?>" class="range-slider" min="3" max="40" value="<?= $val ?>" oninput="updateWeights()" style="accent-color:<?= $color ?>">
                <div class="form-hint"><?= $hint ?></div>
              </div>
              <?php endforeach; ?>
            </div>
          </div>

          <!-- THRESHOLDS -->
          <div class="card">
            <div class="card-header"><span class="card-title">🎯 Decision Thresholds</span></div>
            <div class="card-body">

              <div style="background:linear-gradient(135deg,#DCFCE7,#F0FDF4);border:1px solid #BBF7D0;border-radius:10px;padding:14px;margin-bottom:12px">
                <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:8px">
                  <div style="font-weight:700;color:#15803D;font-size:13px">✅ APPROVE threshold</div>
                  <span style="font-family:var(--font-head);font-size:18px;font-weight:800;color:#059669" id="t_approve_val"><?= $cfg['threshold_approve'] ?></span>
                </div>
                <input type="range" name="threshold_approve" id="t_approve" min="60" max="95" value="<?= $cfg['threshold_approve'] ?>" oninput="updateThresholds()" style="width:100%;accent-color:#059669">
                <div style="font-size:11px;color:#15803D;margin-top:4px">Score ≥ <span id="t_approve_lbl"><?= $cfg['threshold_approve'] ?></span> → Auto Approve</div>
              </div>

              <div style="background:linear-gradient(135deg,#FEF9C3,#FFFBEB);border:1px solid #FDE68A;border-radius:10px;padding:14px;margin-bottom:12px">
                <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:8px">
                  <div style="font-weight:700;color:#B45309;font-size:13px">🔄 REVIEW threshold</div>
                  <span style="font-family:var(--font-head);font-size:18px;font-weight:800;color:#D97706" id="t_review_val"><?= $cfg['threshold_review'] ?></span>
                </div>
                <input type="range" name="threshold_review" id="t_review" min="30" max="74" value="<?= $cfg['threshold_review'] ?>" oninput="updateThresholds()" style="width:100%;accent-color:#D97706">
                <div style="font-size:11px;color:#B45309;margin-top:4px">Score ≥ <span id="t_review_lbl"><?= $cfg['threshold_review'] ?></span> → Manual Review</div>
              </div>

              <div style="background:linear-gradient(135deg,#FEE2E2,#FEF2F2);border:1px solid #FECACA;border-radius:10px;padding:14px">
                <div style="display:flex;justify-content:space-between;align-items:center">
                  <div style="font-weight:700;color:#DC2626;font-size:13px">❌ REJECT threshold</div>
                  <span style="font-family:var(--font-head);font-size:18px;font-weight:800;color:#DC2626" id="t_reject_val">&lt;<?= $cfg['threshold_review'] ?></span>
                </div>
              </div>

              <!-- LIVE PREVIEW -->
              <div style="margin-top:14px;background:var(--bg);border-radius:10px;padding:12px;border:1px solid var(--border)">
                <div style="font-size:11px;font-weight:700;color:var(--muted);text-transform:uppercase;letter-spacing:.5px;margin-bottom:10px">🔍 Live Score Preview</div>
                <div style="display:flex;align-items:center;gap:8px;margin-bottom:8px">
                  <input type="range" id="previewScore" min="0" max="100" value="70" oninput="updatePreview()" style="flex:1;accent-color:#2563EB">
                  <span style="font-family:var(--font-head);font-size:18px;font-weight:800;min-width:32px" id="previewScoreVal">70</span>
                </div>
                <div id="previewResult" style="text-align:center;padding:8px;border-radius:8px;font-weight:700;font-size:13px;background:#FEF9C3;color:#B45309">🔄 UNDER REVIEW</div>
              </div>
            </div>
          </div>

        </div>

        <!-- CREDIT POINTS & EMPLOYMENT -->
        <div style="display:grid;grid-template-columns:1fr 1fr;gap:16px;margin-bottom:16px">

          <div class="card">
            <div class="card-header"><span class="card-title">💳 Credit History Points</span></div>
            <div class="card-body">
              <table class="data-table">
                <thead><tr><th>Status</th><th>Points</th></tr></thead>
                <tbody>
                  <tr><td><span class="pill pill-green">Good</span></td><td><input type="number" name="credit_good" class="form-control" value="<?= $cfg['credit_good'] ?>" min="0" max="40" style="width:90px"></td></tr>
                  <tr><td><span class="pill pill-yellow">Average</span></td><td><input type="number" name="credit_average" class="form-control" value="<?= $cfg['credit_average'] ?>" min="0" max="40" style="width:90px"></td></tr>
                  <tr><td><span class="pill pill-red">Poor</span></td><td><input type="number" name="credit_poor" class="form-control" value="<?= $cfg['credit_poor'] ?>" min="0" max="40" style="width:90px"></td></tr>
                  <tr><td><span class="pill pill-gray">None</span></td><td><input type="number" name="credit_none" class="form-control" value="<?= $cfg['credit_none'] ?>" min="0" max="40" style="width:90px"></td></tr>
                </tbody>
              </table>
            </div>
          </div>

          <div class="card">
            <div class="card-header"><span class="card-title">🎁 Bonus & Penalty Rules</span></div>
            <div class="card-body">
              <div style="display:flex;flex-direction:column;gap:10px">
                <div style="display:flex;justify-content:space-between;align-items:center;padding:10px;background:#F0FDF4;border-radius:8px;border:1px solid #BBF7D0">
                  <div><div style="font-size:12.5px;font-weight:600;color:#15803D">🏠 Property Owned Bonus</div></div>
                  <input type="number" name="bonus_property" class="form-control" value="<?= $cfg['bonus_property'] ?>" min="0" max="15" style="width:80px;text-align:center">
                </div>
                <div style="display:flex;justify-content:space-between;align-items:center;padding:10px;background:#EFF6FF;border-radius:8px;border:1px solid #BFDBFE">
                  <div><div style="font-size:12.5px;font-weight:600;color:#1D4ED8">✨ No Existing Loans Bonus</div></div>
                  <input type="number" name="bonus_noloan" class="form-control" value="<?= $cfg['bonus_noloan'] ?>" min="0" max="15" style="width:80px;text-align:center">
                </div>
                <div style="display:flex;justify-content:space-between;align-items:center;padding:10px;background:#FEF2F2;border-radius:8px;border:1px solid #FECACA">
                  <div><div style="font-size:12.5px;font-weight:600;color:#DC2626">⚠️ 2+ Existing Loans Penalty</div></div>
                  <input type="number" name="penalty_loans" class="form-control" value="<?= $cfg['penalty_loans'] ?>" min="0" max="15" style="width:80px;text-align:center">
                </div>
                <div style="display:flex;justify-content:space-between;align-items:center;padding:10px;background:#FEF2F2;border-radius:8px;border:1px solid #FECACA">
                  <div><div style="font-size:12.5px;font-weight:600;color:#DC2626">👨‍👩‍👧‍👦 4+ Dependents Penalty</div></div>
                  <input type="number" name="penalty_dependents" class="form-control" value="<?= $cfg['penalty_dependents'] ?>" min="0" max="15" style="width:80px;text-align:center">
                </div>
              </div>
            </div>
          </div>
        </div>

        <!-- ADVANCED -->
        <div class="card" style="margin-bottom:16px">
          <div class="card-header"><span class="card-title">⚙️ Advanced Parameters</span></div>
          <div class="card-body">
            <div class="form-row">
              <div class="form-group">
                <label class="form-label">Preferred Age Range</label>
                <div style="display:flex;gap:8px;align-items:center">
                  <input type="number" name="age_min" class="form-control" value="<?= $cfg['age_min'] ?>" min="18" max="40" style="width:90px">
                  <span style="color:var(--muted)">to</span>
                  <input type="number" name="age_max" class="form-control" value="<?= $cfg['age_max'] ?>" min="35" max="65" style="width:90px">
                  <span style="color:var(--muted);font-size:12px">years</span>
                </div>
              </div>
              <div class="form-group">
                <label class="form-label">Loan-to-Income Thresholds</label>
                <div style="display:grid;grid-template-columns:1fr 1fr 1fr;gap:6px">
                  <div><div style="font-size:10.5px;color:var(--green);margin-bottom:3px">Excellent (≤)</div><input type="number" name="ratio_excellent" class="form-control" value="<?= $cfg['ratio_excellent'] ?>" step="0.05" min="0.1" max="0.5" style="padding:5px"></div>
                  <div><div style="font-size:10.5px;color:var(--gold);margin-bottom:3px">Good (≤)</div><input type="number" name="ratio_good" class="form-control" value="<?= $cfg['ratio_good'] ?>" step="0.05" min="0.2" max="0.7" style="padding:5px"></div>
                  <div><div style="font-size:10.5px;color:var(--red);margin-bottom:3px">Average (≤)</div><input type="number" name="ratio_average" class="form-control" value="<?= $cfg['ratio_average'] ?>" step="0.05" min="0.4" max="0.9" style="padding:5px"></div>
                </div>
              </div>
            </div>
          </div>
        </div>

        <!-- SUBMIT -->
        <div style="display:flex;justify-content:flex-end;gap:8px">
          <a href="dashboard.php" class="btn btn-outline">Cancel</a>
          <button type="submit" class="btn btn-primary">💾 Save All Settings</button>
        </div>

      </form>
    </div>
  </div>
</div>
<script src="assets/js/main.js"></script>
<script>
updateWeights();
updateThresholds();
updatePreview();
</script>
</body>
</html>
