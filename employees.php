<?php
require_once 'includes/auth.php';
require_once 'includes/db.php';
requireAdmin();  // ← Admin only access!
$pageTitle = 'Employees';

// ── HANDLE CRUD ──
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    // ── ADD NEW EMPLOYEE ──
    if ($action === 'add') {
        $code = $conn->real_escape_string(trim($_POST['emp_code'] ?? ''));
        $name = $conn->real_escape_string(trim($_POST['full_name'] ?? ''));
        $email= $conn->real_escape_string(trim($_POST['email'] ?? ''));
        $phone= $conn->real_escape_string(trim($_POST['phone'] ?? ''));
        $desg = $conn->real_escape_string(trim($_POST['designation'] ?? ''));
        $dept = $conn->real_escape_string(trim($_POST['department'] ?? ''));
        $sal  = (float)($_POST['salary'] ?? 0);
        $jd   = $conn->real_escape_string($_POST['joining_date'] ?? date('Y-m-d'));
        $st   = $conn->real_escape_string($_POST['status'] ?? 'active');
        $notes= $conn->real_escape_string($_POST['notes'] ?? '');

        $exists = $conn->query("SELECT id FROM employees WHERE emp_code='$code'")->fetch_assoc();
        if ($exists) {
            $_SESSION['flash_error'] = "Employee code '$code' already exists.";
        } else {
            $sql = "INSERT INTO employees (emp_code,full_name,email,phone,designation,department,salary,joining_date,status,notes,created_at)
                    VALUES ('$code','$name','$email','$phone','$desg','$dept',$sal,'$jd','$st','$notes',NOW())";
            if ($conn->query($sql)) {
                logActivity($conn, 'Added employee', 'employee', $conn->insert_id, $name);
                $_SESSION['flash'] = "Employee '$name' added successfully.";
            } else {
                $_SESSION['flash_error'] = "Error: " . $conn->error;
            }
        }
        header('Location: employees.php'); exit;
    }

    // ── UPDATE EMPLOYEE ──
    if ($action === 'update') {
        $id   = (int)($_POST['emp_id'] ?? 0);
        $code = $conn->real_escape_string(trim($_POST['emp_code'] ?? ''));
        $name = $conn->real_escape_string(trim($_POST['full_name'] ?? ''));
        $email= $conn->real_escape_string(trim($_POST['email'] ?? ''));
        $phone= $conn->real_escape_string(trim($_POST['phone'] ?? ''));
        $desg = $conn->real_escape_string(trim($_POST['designation'] ?? ''));
        $dept = $conn->real_escape_string(trim($_POST['department'] ?? ''));
        $sal  = (float)($_POST['salary'] ?? 0);
        $jd   = $conn->real_escape_string($_POST['joining_date'] ?? date('Y-m-d'));
        $st   = $conn->real_escape_string($_POST['status'] ?? 'active');
        $notes= $conn->real_escape_string($_POST['notes'] ?? '');

        $sql = "UPDATE employees SET emp_code='$code',full_name='$name',email='$email',phone='$phone',
                designation='$desg',department='$dept',salary=$sal,joining_date='$jd',
                status='$st',notes='$notes' WHERE id=$id";
        if ($conn->query($sql)) {
            logActivity($conn, 'Updated employee', 'employee', $id, $name);
            $_SESSION['flash'] = "Employee '$name' updated successfully.";
        } else {
            $_SESSION['flash_error'] = "Update failed: " . $conn->error;
        }
        header('Location: employees.php'); exit;
    }

    // ── DELETE EMPLOYEE ──
    if ($action === 'delete') {
        $id = (int)($_POST['emp_id'] ?? 0);
        $emp = $conn->query("SELECT full_name FROM employees WHERE id=$id")->fetch_assoc();
        if ($conn->query("DELETE FROM employees WHERE id=$id")) {
            logActivity($conn, 'Deleted employee', 'employee', $id, $emp['full_name'] ?? '');
            $_SESSION['flash'] = "Employee deleted successfully.";
        }
        header('Location: employees.php'); exit;
    }
}

// ── FETCH ALL EMPLOYEES ──
$employees = $conn->query("SELECT * FROM employees ORDER BY created_at DESC");

// Stats
$total  = $conn->query("SELECT COUNT(*) c FROM employees")->fetch_assoc()['c'] ?? 0;
$active = $conn->query("SELECT COUNT(*) c FROM employees WHERE status='active'")->fetch_assoc()['c'] ?? 0;
$inact  = $conn->query("SELECT COUNT(*) c FROM employees WHERE status='inactive'")->fetch_assoc()['c'] ?? 0;
$totalSalary = $conn->query("SELECT SUM(salary) s FROM employees WHERE status='active'")->fetch_assoc()['s'] ?? 0;
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Employees — LoanIQ Admin</title>
<link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
<div class="app-layout">
  <?php include 'includes/sidebar.php'; ?>
  <div class="main-content">
    <?php include 'includes/topbar.php'; ?>
    <div class="page-body">
      <?= flashMsg() ?>

      <!-- Admin badge -->
      <div class="alert alert-warning" style="margin-bottom:18px">
        🔒 <strong>Admin-Only Section</strong> — This page manages employee records. Officers cannot access this.
      </div>

      <!-- STATS -->
      <div class="stats-grid">
        <div class="stat-card" style="cursor:default">
          <div class="stat-top"><div class="stat-icon" style="background:#EFF6FF">👔</div><span class="stat-change neutral">Total</span></div>
          <div class="stat-value"><?= $total ?></div><div class="stat-label">Total Employees</div>
        </div>
        <div class="stat-card" style="cursor:default">
          <div class="stat-top"><div class="stat-icon" style="background:#F0FDF4">✅</div><span class="stat-change up">Active</span></div>
          <div class="stat-value" style="color:var(--green)"><?= $active ?></div><div class="stat-label">Active Staff</div>
        </div>
        <div class="stat-card" style="cursor:default">
          <div class="stat-top"><div class="stat-icon" style="background:#FEF2F2">⏸</div><span class="stat-change down">Inactive</span></div>
          <div class="stat-value" style="color:var(--red)"><?= $inact ?></div><div class="stat-label">Inactive</div>
        </div>
        <div class="stat-card" style="cursor:default">
          <div class="stat-top"><div class="stat-icon" style="background:#FFFBEB">💰</div><span class="stat-change neutral">Monthly</span></div>
          <div class="stat-value" style="color:var(--gold);font-size:20px">Rs.<?= number_format($totalSalary) ?></div><div class="stat-label">Total Payroll</div>
        </div>
      </div>

      <!-- TABLE -->
      <div class="card">
        <div class="card-header">
          <span class="card-title">👔 Employee Records</span>
          <div style="display:flex;gap:8px;align-items:center">
            <input type="text" class="form-control" style="width:220px;padding:6px 10px;font-size:12.5px" placeholder="🔍 Search..." onkeyup="filterTable('empTbl',this.value)">
            <button class="btn btn-primary btn-sm" onclick="openAddModal()">➕ Add Employee</button>
          </div>
        </div>
        <div class="card-body" style="padding:0">
          <div class="table-wrap"><table class="data-table" id="empTbl">
            <thead><tr><th>Code</th><th>Name</th><th>Designation</th><th>Department</th><th>Phone</th><th>Salary</th><th>Joined</th><th>Status</th><th>Actions</th></tr></thead>
            <tbody>
              <?php if($employees && $employees->num_rows>0):
                $colors=['#2563EB','#059669','#7C3AED','#0891B2','#D97706','#DC2626']; $i=0;
                while($e=$employees->fetch_assoc()): $col=$colors[$i++%6]; ?>
              <tr data-search="<?= htmlspecialchars(strtolower($e['emp_code'].' '.$e['full_name'].' '.$e['designation'].' '.$e['department'])) ?>">
                <td style="font-family:monospace;font-weight:700;color:var(--primary)"><?= htmlspecialchars($e['emp_code']) ?></td>
                <td>
                  <div style="display:flex;align-items:center;gap:9px">
                    <div class="avatar" style="background:<?= $col ?>"><?= getInitials($e['full_name']) ?></div>
                    <div>
                      <div style="font-weight:600"><?= htmlspecialchars($e['full_name']) ?></div>
                      <div style="font-size:11px;color:var(--muted)"><?= htmlspecialchars($e['email']) ?></div>
                    </div>
                  </div>
                </td>
                <td><?= htmlspecialchars($e['designation']) ?></td>
                <td><span class="pill pill-blue"><?= htmlspecialchars($e['department']) ?></span></td>
                <td style="font-size:12.5px"><?= htmlspecialchars($e['phone']) ?></td>
                <td style="font-weight:700">Rs. <?= number_format($e['salary']) ?></td>
                <td style="color:var(--muted);font-size:12px"><?= $e['joining_date'] ? date('d M Y', strtotime($e['joining_date'])) : '—' ?></td>
                <td><span class="pill <?= statusPill($e['status']) ?>"><?= ucfirst($e['status']) ?></span></td>
                <td>
                  <div style="display:flex;gap:4px">
                    <button class="btn btn-outline btn-xs" onclick='openEditModal(<?= json_encode($e) ?>)' title="Edit">✏️</button>
                    <form method="POST" style="display:inline" onsubmit="return confirmDecision('delete')">
                      <input type="hidden" name="action" value="delete">
                      <input type="hidden" name="emp_id" value="<?= $e['id'] ?>">
                      <button type="submit" class="btn btn-danger btn-xs" title="Delete">🗑</button>
                    </form>
                  </div>
                </td>
              </tr>
              <?php endwhile; else: ?>
              <tr><td colspan="9" style="text-align:center;padding:40px;color:var(--muted)">No employees yet. Click "Add Employee" to start.</td></tr>
              <?php endif; ?>
            </tbody>
          </table></div>
        </div>
      </div>

    </div>
  </div>
</div>

<!-- ADD/EDIT MODAL -->
<div class="modal-bg" id="empModal">
  <div class="modal-card" style="max-width:640px">
    <div class="modal-head">
      <h3 id="modalTitle">➕ Add Employee</h3>
      <button class="modal-close" onclick="closeModal('empModal')">×</button>
    </div>
    <form method="POST">
      <input type="hidden" name="action" id="modalAction" value="add">
      <input type="hidden" name="emp_id" id="modalEmpId" value="">
      <div class="modal-body">
        <div class="form-row">
          <div class="form-group"><label class="form-label">Employee Code *</label><input type="text" name="emp_code" id="m_code" class="form-control" placeholder="EMP-006" required></div>
          <div class="form-group"><label class="form-label">Status</label>
            <select name="status" id="m_status" class="form-control form-select">
              <option value="active">Active</option><option value="inactive">Inactive</option><option value="terminated">Terminated</option>
            </select>
          </div>
        </div>
        <div class="form-group"><label class="form-label">Full Name *</label><input type="text" name="full_name" id="m_name" class="form-control" required></div>
        <div class="form-row">
          <div class="form-group"><label class="form-label">Email</label><input type="email" name="email" id="m_email" class="form-control"></div>
          <div class="form-group"><label class="form-label">Phone</label><input type="text" name="phone" id="m_phone" class="form-control" placeholder="0300-1234567"></div>
        </div>
        <div class="form-row">
          <div class="form-group"><label class="form-label">Designation *</label><input type="text" name="designation" id="m_desg" class="form-control" placeholder="Loan Officer" required></div>
          <div class="form-group"><label class="form-label">Department *</label>
            <select name="department" id="m_dept" class="form-control form-select" required>
              <option value="Loans Department">Loans Department</option>
              <option value="Operations">Operations</option>
              <option value="Customer Support">Customer Support</option>
              <option value="Finance">Finance</option>
              <option value="HR">HR</option>
              <option value="IT">IT</option>
            </select>
          </div>
        </div>
        <div class="form-row">
          <div class="form-group"><label class="form-label">Salary (Rs.)</label><input type="number" name="salary" id="m_salary" class="form-control" min="0"></div>
          <div class="form-group"><label class="form-label">Joining Date</label><input type="date" name="joining_date" id="m_jd" class="form-control"></div>
        </div>
        <div class="form-group"><label class="form-label">Notes</label><textarea name="notes" id="m_notes" class="form-control" rows="2"></textarea></div>
      </div>
      <div class="modal-foot">
        <button type="button" class="btn btn-outline" onclick="closeModal('empModal')">Cancel</button>
        <button type="submit" class="btn btn-primary" id="modalSubmit">💾 Save Employee</button>
      </div>
    </form>
  </div>
</div>

<script src="assets/js/main.js"></script>
<script>
function openAddModal(){
  document.getElementById('modalTitle').textContent='➕ Add Employee';
  document.getElementById('modalAction').value='add';
  document.getElementById('modalEmpId').value='';
  document.getElementById('modalSubmit').textContent='💾 Add Employee';
  document.querySelector('#empModal form').reset();
  document.getElementById('m_jd').value='<?= date('Y-m-d') ?>';
  openModal('empModal');
}
function openEditModal(emp){
  document.getElementById('modalTitle').textContent='✏️ Edit Employee';
  document.getElementById('modalAction').value='update';
  document.getElementById('modalEmpId').value=emp.id;
  document.getElementById('modalSubmit').textContent='💾 Save Changes';
  document.getElementById('m_code').value=emp.emp_code||'';
  document.getElementById('m_name').value=emp.full_name||'';
  document.getElementById('m_email').value=emp.email||'';
  document.getElementById('m_phone').value=emp.phone||'';
  document.getElementById('m_desg').value=emp.designation||'';
  document.getElementById('m_dept').value=emp.department||'Loans Department';
  document.getElementById('m_salary').value=emp.salary||0;
  document.getElementById('m_jd').value=emp.joining_date||'';
  document.getElementById('m_status').value=emp.status||'active';
  document.getElementById('m_notes').value=emp.notes||'';
  openModal('empModal');
}
</script>
</body>
</html>
