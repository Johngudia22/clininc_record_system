<?php
// =============================================
// DATABASE CONNECTION (MySQL via PDO)
// =============================================
$host = 'localhost';
$dbname = 'clinic_record_system';
$username = 'root';
$password = '';
// dfhhdfhfjhxdfyxfhxfhf
try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    $pdo = null;
    $db_error = $e->getMessage();
}

// =============================================
// SQL: CREATE TABLE IF NOT EXISTS
// =============================================
if ($pdo) {
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS patients (
            patient_id   INT AUTO_INCREMENT PRIMARY KEY,
            patient_name VARCHAR(100)  NOT NULL,
            age          INT           NOT NULL,
            gender       ENUM('Male', 'Female', 'Other') NOT NULL,
            visit_date   DATE          NOT NULL,
            address      VARCHAR(255)  NOT NULL,
            created_at   TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        )
    ");
}

// =============================================
// HANDLE: ADD PATIENT
// =============================================
$success_msg = '';
$error_msg   = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {

    if ($_POST['action'] === 'add' && $pdo) {
        $name    = trim($_POST['patient_name']);
        $age     = (int) $_POST['age'];
        $gender  = $_POST['gender'];
        $date    = $_POST['visit_date'];
        $address = trim($_POST['address']);

        if ($name && $age > 0 && $gender && $date && $address) {
            $stmt = $pdo->prepare("
                INSERT INTO patients (patient_name, age, gender, visit_date, address)
                VALUES (:name, :age, :gender, :date, :address)
            ");
            $stmt->execute([
                ':name'    => $name,
                ':age'     => $age,
                ':gender'  => $gender,
                ':date'    => $date,
                ':address' => $address,
            ]);
            $success_msg = "Patient record added successfully.";
        } else {
            $error_msg = "All fields are required.";
        }
    }

    // =============================================
    // HANDLE: DELETE PATIENT
    // =============================================
    if ($_POST['action'] === 'delete' && $pdo) {
        $id = (int) $_POST['patient_id'];
        $pdo->prepare("DELETE FROM patients WHERE patient_id = :id")->execute([':id' => $id]);
        $success_msg = "Record deleted.";
    }
}

// =============================================
// FETCH ALL PATIENTS
// =============================================
$patients = [];
$search   = trim($_GET['search'] ?? '');

if ($pdo) {
    if ($search !== '') {
        $stmt = $pdo->prepare("
            SELECT * FROM patients
            WHERE patient_name LIKE :s OR gender LIKE :s
            ORDER BY visit_date DESC
        ");
        $stmt->execute([':s' => "%$search%"]);
    } else {
        $stmt = $pdo->query("SELECT * FROM patients ORDER BY visit_date DESC");
    }
    $patients = $stmt->fetchAll(PDO::FETCH_ASSOC);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Clinic Record System</title>
<style>
  :root {
    --white:       #ffffff;
    --lb-lightest: #eaf6fb;
    --lb-light:    #b8e4f5;
    --lb-mid:      #5bbde4;
    --lb-main:     #2aaad4;
    --lb-dark:     #1a7fa3;
    --lb-darker:   #145f7a;
    --text-main:   #1a3d4d;
    --text-sub:    #4a7a8a;
    --border:      #c5e8f5;
    --shadow:      rgba(42,170,212,.15);
    --radius:      10px;
  }

  *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }

  body {
    font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
    background: var(--lb-lightest);
    color: var(--text-main);
    min-height: 100vh;
  }

  header {
    background: var(--lb-main);
    color: var(--white);
    padding: 18px 36px;
    display: flex;
    align-items: center;
    gap: 14px;
    box-shadow: 0 3px 10px var(--shadow);
  }

  header .icon { font-size: 2rem; line-height: 1; }
  header h1 { font-size: 1.4rem; font-weight: 700; letter-spacing: .4px; }
  header p  { font-size: .8rem; opacity: .85; margin-top: 2px; }

  main {
    max-width: 1100px;
    margin: 30px auto;
    padding: 0 20px 50px;
  }

  .msg { padding: 10px 18px; border-radius: var(--radius); margin-bottom: 18px; font-size: .9rem; font-weight: 500; }
  .msg.success { background: #d4f4e2; color: #1a6b3a; border: 1px solid #9fdcbc; }
  .msg.error   { background: #fde8e8; color: #8b1a1a; border: 1px solid #f5b0b0; }

  .card { background: var(--white); border: 1px solid var(--border); border-radius: var(--radius); box-shadow: 0 2px 10px var(--shadow); margin-bottom: 26px; }
  .card-header { background: var(--lb-main); color: var(--white); padding: 12px 22px; border-radius: var(--radius) var(--radius) 0 0; font-weight: 600; font-size: .95rem; display: flex; align-items: center; gap: 8px; }
  .card-body { padding: 22px; }

  .form-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(180px, 1fr)); gap: 14px; }
  .form-group label { display: block; font-size: .78rem; font-weight: 600; color: var(--text-sub); margin-bottom: 5px; text-transform: uppercase; letter-spacing: .5px; }
  .form-group input,
  .form-group select { width: 100%; padding: 9px 12px; border: 1.5px solid var(--lb-light); border-radius: 7px; font-size: .9rem; color: var(--text-main); background: var(--white); outline: none; transition: border-color .2s, box-shadow .2s; }
  .form-group input:focus,
  .form-group select:focus { border-color: var(--lb-main); box-shadow: 0 0 0 3px rgba(42,170,212,.15); }

  .btn { padding: 9px 22px; border: none; border-radius: 7px; font-size: .88rem; font-weight: 600; cursor: pointer; transition: background .2s, transform .1s; }
  .btn:active { transform: scale(.97); }
  .btn-primary { background: var(--lb-main); color: var(--white); }
  .btn-primary:hover { background: var(--lb-dark); }
  .btn-danger { background: #e74c3c; color: var(--white); padding: 5px 12px; font-size: .8rem; }
  .btn-danger:hover { background: #c0392b; }

  .form-actions { grid-column: 1 / -1; display: flex; align-items: flex-end; padding-top: 4px; }

  /* Address field spans full width */
  .form-group.full { grid-column: 1 / -1; }

  .search-bar { display: flex; gap: 10px; margin-bottom: 16px; align-items: center; }
  .search-bar input { flex: 1; padding: 9px 14px; border: 1.5px solid var(--lb-light); border-radius: 7px; font-size: .9rem; outline: none; transition: border-color .2s; }
  .search-bar input:focus { border-color: var(--lb-main); }

  .table-wrap { overflow-x: auto; }
  table { width: 100%; border-collapse: collapse; font-size: .88rem; }
  thead th { background: var(--lb-main); color: var(--white); padding: 11px 14px; text-align: left; font-weight: 600; letter-spacing: .3px; white-space: nowrap; }
  tbody tr { transition: background .15s; }
  tbody tr:nth-child(even) { background: var(--lb-lightest); }
  tbody tr:hover { background: var(--lb-light); }
  tbody td { padding: 10px 14px; border-bottom: 1px solid var(--border); color: var(--text-main); }

  .badge { display: inline-block; padding: 3px 10px; border-radius: 20px; font-size: .75rem; font-weight: 600; }
  .badge-male   { background: var(--lb-light); color: var(--lb-darker); }
  .badge-female { background: #f5d5eb; color: #8b1a5e; }
  .badge-other  { background: #e8e8f5; color: #3a3a7a; }

  .empty-row td { text-align: center; padding: 28px; color: var(--text-sub); font-style: italic; }

  .stats { display: grid; grid-template-columns: repeat(auto-fill, minmax(150px, 1fr)); gap: 14px; margin-bottom: 26px; }
  .stat-box { background: var(--white); border: 1px solid var(--border); border-top: 3px solid var(--lb-main); border-radius: var(--radius); padding: 14px 18px; text-align: center; }
  .stat-box .num { font-size: 1.8rem; font-weight: 700; color: var(--lb-main); line-height: 1; }
  .stat-box .lbl { font-size: .75rem; color: var(--text-sub); margin-top: 4px; font-weight: 500; text-transform: uppercase; letter-spacing: .4px; }

  .db-error { background: #fff8e1; border: 1.5px solid #ffe082; border-radius: var(--radius); padding: 20px 24px; margin-bottom: 26px; }
  .db-error h3 { color: #b45309; margin-bottom: 8px; }
  .db-error code { display: block; background: #1a1a2e; color: #4aeabc; padding: 12px 16px; border-radius: 6px; font-size: .82rem; margin-top: 10px; white-space: pre; overflow-x: auto; }
</style>
</head>
<body>

<header>
  <span class="icon">🏥</span>
  <div>
    <h1>Clinic Record System</h1>
    <p>Patient Visit Management</p>
  </div>
</header>

<main>

<?php if (!$pdo): ?>
<div class="db-error">
  <h3>⚠️ Database Not Connected</h3>
  <p>The system could not connect to MySQL. Run the SQL below to set it up, then update the connection details at the top of <strong>index.php</strong>.</p>
  <code>-- Run in MySQL / phpMyAdmin:
CREATE DATABASE IF NOT EXISTS clinic_db;
USE clinic_db;

CREATE TABLE IF NOT EXISTS patients (
    patient_id   INT AUTO_INCREMENT PRIMARY KEY,
    patient_name VARCHAR(100)  NOT NULL,
    age          INT           NOT NULL,
    gender       ENUM('Male', 'Female', 'Other') NOT NULL,
    visit_date   DATE          NOT NULL,
    address      VARCHAR(255)  NOT NULL,
    created_at   TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);</code>
  <p style="margin-top:10px;color:#92400e;font-size:.85rem">Error: <?= htmlspecialchars($db_error ?? '') ?></p>
</div>
<?php endif; ?>

<?php if ($success_msg): ?>
  <div class="msg success">✅ <?= htmlspecialchars($success_msg) ?></div>
<?php endif; ?>
<?php if ($error_msg): ?>
  <div class="msg error">❌ <?= htmlspecialchars($error_msg) ?></div>
<?php endif; ?>

<?php
$total   = count($patients);
$males   = count(array_filter($patients, fn($p) => $p['gender'] === 'Male'));
$females = count(array_filter($patients, fn($p) => $p['gender'] === 'Female'));
$avg_age = $total ? round(array_sum(array_column($patients, 'age')) / $total) : 0;
?>
<div class="stats">
  <div class="stat-box"><div class="num"><?= $total ?></div><div class="lbl">Total Patients</div></div>
  <div class="stat-box"><div class="num"><?= $males ?></div><div class="lbl">Male</div></div>
  <div class="stat-box"><div class="num"><?= $females ?></div><div class="lbl">Female</div></div>
  <div class="stat-box"><div class="num"><?= $avg_age ?: '—' ?></div><div class="lbl">Avg. Age</div></div>
</div>

<!-- ADD PATIENT FORM -->
<div class="card">
  <div class="card-header">➕ Add New Patient Record</div>
  <div class="card-body">
    <form method="POST" action="">
      <input type="hidden" name="action" value="add">
      <div class="form-grid">

        <div class="form-group">
          <label for="patient_name">Patient Name</label>
          <input type="text" id="patient_name" name="patient_name"
                 placeholder="Full name" required
                 value="<?= htmlspecialchars($_POST['patient_name'] ?? '') ?>">
        </div>

        <div class="form-group">
          <label for="age">Age</label>
          <input type="number" id="age" name="age"
                 placeholder="e.g. 25" min="0" max="150" required
                 value="<?= htmlspecialchars($_POST['age'] ?? '') ?>">
        </div>

        <div class="form-group">
          <label for="gender">Gender</label>
          <select id="gender" name="gender" required>
            <option value="">-- Select --</option>
            <option value="Male"   <?= ($_POST['gender'] ?? '') === 'Male'   ? 'selected' : '' ?>>Male</option>
            <option value="Female" <?= ($_POST['gender'] ?? '') === 'Female' ? 'selected' : '' ?>>Female</option>
            <option value="Other"  <?= ($_POST['gender'] ?? '') === 'Other'  ? 'selected' : '' ?>>Other</option>
          </select>
        </div>

        <div class="form-group">
          <label for="visit_date">Visit Date</label>
          <input type="date" id="visit_date" name="visit_date" required
                 value="<?= htmlspecialchars($_POST['visit_date'] ?? date('Y-m-d')) ?>">
        </div>

        <div class="form-group full">
          <label for="address">Address</label>
          <input type="text" id="address" name="address"
                 placeholder="Street, City" required
                 value="<?= htmlspecialchars($_POST['address'] ?? '') ?>">
        </div>

        <div class="form-actions">
          <button type="submit" class="btn btn-primary">Save Record</button>
        </div>

      </div>
    </form>
  </div>
</div>

<!-- PATIENT RECORDS TABLE -->
<div class="card">
  <div class="card-header">📋 Patient Records</div>
  <div class="card-body">

    <form method="GET" action="" class="search-bar">
      <input type="text" name="search" placeholder="Search by name or gender…"
             value="<?= htmlspecialchars($search) ?>">
      <button type="submit" class="btn btn-primary">Search</button>
      <?php if ($search): ?>
        <a href="index.php" class="btn" style="background:var(--lb-light);color:var(--lb-darker);">Clear</a>
      <?php endif; ?>
    </form>

    <div class="table-wrap">
      <table>
        <thead>
          <tr>
            <th>Patient ID</th>
            <th>Patient Name</th>
            <th>Age</th>
            <th>Gender</th>
            <th>Date</th>
            <th>Address</th>
            <th>Action</th>
          </tr>
        </thead>
        <tbody>
          <?php if (empty($patients)): ?>
            <tr class="empty-row">
              <td colspan="7">No patient records found.</td>
            </tr>
          <?php else: ?>
            <?php foreach ($patients as $p): ?>
            <tr>
              <td><strong>#<?= str_pad($p['patient_id'], 4, '0', STR_PAD_LEFT) ?></strong></td>
              <td><?= htmlspecialchars($p['patient_name']) ?></td>
              <td><?= (int)$p['age'] ?></td>
              <td>
                <?php $g = $p['gender']; ?>
                <span class="badge badge-<?= strtolower($g) ?>"><?= $g ?></span>
              </td>
              <td><?= date('M d, Y', strtotime($p['visit_date'])) ?></td>
              <td><?= htmlspecialchars($p['address']) ?></td>
              <td>
                <form method="POST" action=""
                      onsubmit="return confirm('Delete this record?')">
                  <input type="hidden" name="action" value="delete">
                  <input type="hidden" name="patient_id" value="<?= $p['patient_id'] ?>">
                  <button type="submit" class="btn btn-danger">Delete</button>
                </form>
              </td>
            </tr>
            <?php endforeach; ?>
          <?php endif; ?>
        </tbody>
      </table>
    </div>

  </div>
</div>

</main>
</body>
</html>