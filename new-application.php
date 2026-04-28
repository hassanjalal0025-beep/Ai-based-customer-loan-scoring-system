<?php
require_once 'includes/auth.php';
require_once 'includes/db.php';
requireLogin();
$pageTitle = 'New Application';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $cfg = loadScoringConfig($conn);

    // Save customer
    $fn = $conn->real_escape_string(trim($_POST['full_name'] ?? ''));
    $cn = $conn->real_escape_string(trim($_POST['cnic'] ?? ''));
    $ph = $conn->real_escape_string(trim($_POST['phone'] ?? ''));
    $em = $conn->real_escape_string(trim($_POST['email'] ?? ''));
    $ad = $conn->real_escape_string(trim($_POST['address'] ?? ''));
    $age = (int)($_POST['age'] ?? 0);
    $emp = $conn->real_escape_string($_POST['employment_type'] ?? '');
    $inc = (float)($_POST['monthly_income'] ?? 0);
    $exp = (int)($_POST['experience_years'] ?? 0);
    $cr = $conn->real_escape_string($_POST['credit_history'] ?? 'none');
    $exL = (int)($_POST['existing_loans'] ?? 0);
    $dep = (int)($_POST['dependents'] ?? 0);
    $prop = (int)($_POST['property_owned'] ?? 0);

    // Find or create customer
    $exists = $conn->query("SELECT id FROM customers WHERE cnic='$cn' AND cnic!='' LIMIT 1")->fetch_assoc();
    if ($exists) {
        $custId = $exists['id'];
        $conn->query("UPDATE customers SET full_name='$fn',phone='$ph',email='$em',address='$ad',age=$age,
            employment_type='$emp',monthly_income=$inc,experience_years=$exp,credit_history='$cr',
            existing_loans=$exL,dependents=$dep,property_owned=$prop WHERE id=$custId");
    } else {
        $conn->query("INSERT INTO customers (full_name,cnic,phone,email,address,age,employment_type,monthly_income,
            experience_years,credit_history,existing_loans,dependents,property_owned,created_at)
            VALUES ('$fn','$cn','$ph','$em','$ad',$age,'$emp',$inc,$exp,'$cr',$exL,$dep,$prop,NOW())");
        $custId = $conn->insert_id;
    }

    // Application
    $la = (float)($_POST['loan_amount'] ?? 0);
    $pu = $conn->real_escape_string($_POST['purpose'] ?? '');
    $te = (int)($_POST['tenure'] ?? 12);
    $rate = (float)($_POST['interest_rate'] ?? 12);
    $userId = (int)$_SESSION['user_id'];
    $conn->query("INSERT INTO loan_applications (customer_id,loan_amount,purpose,tenure,interest_rate,status,submitted_by,created_at)
                  VALUES ($custId,$la,'$pu',$te,$rate,'pending',$userId,NOW())");
    $appId = $conn->insert_id;

    // Calculate score using current config
    $score = calculateScore([
        'monthly_income'=>$inc,'credit_history'=>$_POST['credit_history']??'',
        'employment_type'=>$_POST['employment_type']??'','age'=>$age,'experience_years'=>$exp,
        'loan_amount'=>$la,'existing_loans'=>$exL,'dependents'=>$dep,'property_owned'=>$prop
    ], $cfg);

    $conn->query("INSERT INTO loan_scores (application_id,total_score,income_score,credit_score,employment_score,age_score,ratio_score,recommendation,created_at)
                  VALUES ($appId,{$score['total_score']},{$score['income_score']},{$score['credit_score']},{$score['employment_score']},{$score['age_score']},{$score['ratio_score']},'{$score['recommendation']}',NOW())");

    logActivity($conn, 'Submitted new application', 'loan_application', $appId, $fn);
    $_SESSION['flash'] = "Application submitted! AI Score: {$score['total_score']}/100 — {$score['recommendation']}";
    header("Location: score-result.php?id=$appId"); exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>New Application — LoanIQ</title>
<link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
<div class="app-layout">
  <?php include 'includes/sidebar.php'; ?>
  <div class="main-content">
    <?php include 'includes/topbar.php'; ?>
    <div class="page-body">
      <?= flashMsg() ?>
      <div class="card" style="max-width:820px;margin:0 auto">
        <div class="card-header"><span class="card-title">➕ New Loan Application</span></div>
        <div class="card-body">
          <div class="stepper">
            <div class="step-item"><div class="step-circle active" id="sc1">1</div><div class="step-label active" id="sl1">Customer</div><div class="step-connector" id="conn1"></div></div>
            <div class="step-item"><div class="step-circle" id="sc2">2</div><div class="step-label" id="sl2">Financial</div><div class="step-connector" id="conn2"></div></div>
            <div class="step-item"><div class="step-circle" id="sc3">3</div><div class="step-label" id="sl3">Loan</div></div>
          </div>
          <form method="POST">
            <!-- STEP 1 -->
            <div class="step-pane active" id="step1">
              <div class="form-row">
                <div class="form-group"><label class="form-label">Full Name *</label><input type="text" name="full_name" class="form-control" required></div>
                <div class="form-group"><label class="form-label">CNIC *</label><input type="text" name="cnic" class="form-control" placeholder="xxxxx-xxxxxxx-x" required></div>
              </div>
              <div class="form-row">
                <div class="form-group"><label class="form-label">Phone *</label><input type="text" name="phone" class="form-control" placeholder="03xxxxxxxxx" required></div>
                <div class="form-group"><label class="form-label">Email</label><input type="email" name="email" class="form-control"></div>
              </div>
              <div class="form-group"><label class="form-label">Address</label><textarea name="address" class="form-control" rows="2"></textarea></div>
              <div class="form-row">
                <div class="form-group"><label class="form-label">Age *</label><input type="number" name="age" class="form-control" min="18" max="70" required></div>
                <div class="form-group"><label class="form-label">Dependents</label><input type="number" name="dependents" class="form-control" min="0" max="10" value="0"></div>
              </div>
              <div style="display:flex;justify-content:flex-end"><button type="button" class="btn btn-primary" onclick="goToStep(2)">Next →</button></div>
            </div>

            <!-- STEP 2 -->
            <div class="step-pane" id="step2">
              <div class="form-group">
                <label class="form-label">Employment Type *</label>
                <select name="employment_type" class="form-control form-select" required>
                  <option value="">Select...</option>
                  <option value="government">Government Employee</option>
                  <option value="salaried">Salaried (Private)</option>
                  <option value="business">Business Owner</option>
                  <option value="freelance">Freelancer</option>
                  <option value="other">Other</option>
                </select>
              </div>
              <div class="form-row">
                <div class="form-group">
                  <label class="form-label">Monthly Income (Rs.) *</label>
                  <input type="number" name="monthly_income" id="monthly_income" class="form-control" oninput="updateIncomeHint(this.value);updateLoanCalc()" required>
                  <div class="form-hint" id="income_hint"></div>
                </div>
                <div class="form-group">
                  <label class="form-label">Credit History *</label>
                  <select name="credit_history" class="form-control form-select" required>
                    <option value="">Select...</option>
                    <option value="good">Good (no defaults)</option>
                    <option value="average">Average</option>
                    <option value="poor">Poor (defaults)</option>
                    <option value="none">No History</option>
                  </select>
                </div>
              </div>
              <div class="form-row">
                <div class="form-group"><label class="form-label">Experience (years) *</label><input type="number" name="experience_years" class="form-control" min="0" required></div>
                <div class="form-group"><label class="form-label">Existing Loans</label><input type="number" name="existing_loans" class="form-control" min="0" max="10" value="0"></div>
              </div>
              <div class="form-group">
                <label class="form-label">Property Owned?</label>
                <select name="property_owned" class="form-control form-select">
                  <option value="0">No</option>
                  <option value="1">Yes</option>
                </select>
              </div>
              <div style="display:flex;justify-content:space-between">
                <button type="button" class="btn btn-outline" onclick="goToStep(1)">← Back</button>
                <button type="button" class="btn btn-primary" onclick="goToStep(3)">Next →</button>
              </div>
            </div>

            <!-- STEP 3 -->
            <div class="step-pane" id="step3">
              <div class="form-row">
                <div class="form-group"><label class="form-label">Loan Amount (Rs.) *</label><input type="number" name="loan_amount" id="loan_amount" class="form-control" oninput="updateLoanCalc()" required></div>
                <div class="form-group"><label class="form-label">Tenure (months) *</label><input type="number" name="tenure" id="loan_tenure" class="form-control" value="12" min="3" max="360" oninput="updateLoanCalc()" required></div>
              </div>
              <div class="form-row">
                <div class="form-group">
                  <label class="form-label">Purpose *</label>
                  <select name="purpose" class="form-control form-select" required>
                    <option value="">Select...</option>
                    <option>Home Purchase</option><option>Car Loan</option><option>Business Expansion</option>
                    <option>Education</option><option>Medical</option><option>Personal</option>
                  </select>
                </div>
                <div class="form-group"><label class="form-label">Interest Rate (%)</label><input type="number" name="interest_rate" id="interest_rate" class="form-control" value="12" step="0.1" oninput="updateLoanCalc()"></div>
              </div>
              <div class="calc-box">
                <div style="font-size:11px;font-weight:700;color:var(--muted);margin-bottom:7px;text-transform:uppercase">📊 Loan Calculator</div>
                <div class="calc-row"><span>Monthly EMI</span><strong id="calc_emi">Rs. 0</strong></div>
                <div class="calc-row"><span>Total Payable</span><span id="calc_total" style="font-weight:600">Rs. 0</span></div>
                <div class="calc-row"><span>Total Interest</span><span id="calc_interest" style="font-weight:600;color:var(--red)">Rs. 0</span></div>
              </div>
              <div style="display:flex;justify-content:space-between;margin-top:14px">
                <button type="button" class="btn btn-outline" onclick="goToStep(2)">← Back</button>
                <button type="submit" class="btn btn-primary">🤖 Calculate Score & Submit →</button>
              </div>
            </div>
          </form>
        </div>
      </div>
    </div>
  </div>
</div>
<script src="assets/js/main.js"></script>
</body>
</html>
