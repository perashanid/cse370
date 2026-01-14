<?php
  session_start();
  if (!isset($_SESSION['user_id'])) {
    header('Location: index.php');
    exit;
  }
  require_once 'dbconnect.php';
  $userId = (int)$_SESSION['user_id'];

  $deptRes = $conn->query('SELECT DISTINCT `Department` FROM `courses` ORDER BY `Department`');
  $departments = [];
  if ($deptRes) {
    while ($drow = $deptRes->fetch_assoc()) {
      $departments[] = $drow['Department'];
    }
  }

  $suggestions = [];
  $error = '';
  $preferredDifficulty = 3;

  if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $department = isset($_POST['department']) && $_POST['department'] !== 'any' ? trim((string)$_POST['department']) : null;
    $limit = isset($_POST['limit']) ? max(1, min(10, (int)$_POST['limit'])) : 5;
    $preferredDifficulty = isset($_POST['preferred_difficulty']) ? (int)$_POST['preferred_difficulty'] : 3;
    $preferredDifficulty = max(1, min(5, $preferredDifficulty));

    require_once 'course_suggestion_service.php';
    $ranked = get_course_suggestions($conn, $userId, (float)$preferredDifficulty, $limit, $department);

    if (!$ranked) {
      $suggestions = [];
    } else {
      // Attach department for display
      $codes = array_map(fn($r) => $r['course_code'], $ranked);
      $deptMap = [];
      $placeholders = implode(',', array_fill(0, count($codes), '?'));
      $types = str_repeat('s', count($codes));
      $sqlDept = "SELECT `Course_Code`, `Department` FROM `courses` WHERE `Course_Code` IN ($placeholders)";
      $stmtDept = $conn->prepare($sqlDept);
      // bind by reference
      $bindArgs = [$types];
      foreach ($codes as $k => $v) { $bindArgs[] = &$codes[$k]; }
      call_user_func_array([$stmtDept, 'bind_param'], $bindArgs);
      $stmtDept->execute();
      $resDept = $stmtDept->get_result();
      while ($row = $resDept->fetch_assoc()) {
        $deptMap[$row['Course_Code']] = $row['Department'];
      }
      $stmtDept->close();

      foreach ($ranked as $r) {
        $suggestions[] = [
          'Course_Code' => $r['course_code'],
          'Department' => $deptMap[$r['course_code']] ?? '',
          'Global_Avg' => $r['global_avg'],
          'Global_Count' => $r['global_count'],
        ];
      }
    }
  }
?>
<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Course Suggestions</title>
  <style>
    :root {
      --primary-color: #4f46e5;
      --primary-hover: #4338ca;
      --glass-bg: rgba(255, 255, 255, 0.72);
      --glass-border: rgba(255, 255, 255, 0.45);
      --text-main: #0f172a;
      --text-dim: #475569;
      --error-red: #dc2626;
    }

    * {
      margin: 0;
      padding: 0;
      box-sizing: border-box;
      font-family: system-ui, -apple-system, Segoe UI, Roboto, Arial, sans-serif;
    }

    body {
      min-height: 100vh;
      display: flex;
      align-items: center;
      justify-content: center;
      padding: 2rem;
      background: linear-gradient(135deg, rgba(230, 243, 251, 0.75) 0%, rgba(207, 232, 251, 0.75) 100%), url('img/bg1.jpg');
      background-size: cover;
      background-position: center;
      background-repeat: no-repeat;
      background-attachment: fixed;
      color: var(--text-main);
    }

    .portal-card {
      background: var(--glass-bg);
      backdrop-filter: blur(22px);
      -webkit-backdrop-filter: blur(22px);
      border: 1px solid var(--glass-border);
      border-radius: 28px;
      width: 100%;
      max-width: 860px;
      padding: 2.25rem;
      box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.55);
    }

    h1 {
      font-size: 1.8rem;
      font-weight: 800;
      letter-spacing: -0.02em;
      margin-bottom: 0.35rem;
    }

    .subtitle {
      color: var(--text-dim);
      margin-bottom: 1.5rem;
    }

    .form {
      display: grid;
      grid-template-columns: 1fr;
      gap: 1rem;
      margin-bottom: 1.25rem;
    }

    @media (min-width: 740px) {
      .form {
        grid-template-columns: 2fr 1fr 1fr auto;
        align-items: end;
      }
    }

    label {
      display: block;
      font-size: 0.9rem;
      margin-bottom: 0.5rem;
      color: var(--text-dim);
    }

    select, input {
      width: 100%;
      padding: 1rem 1.1rem;
      background: rgba(0, 0, 0, 0.04);
      border: 1px solid rgba(0, 0, 0, 0.12);
      border-radius: 14px;
      color: var(--text-main);
      font-size: 1rem;
      outline: none;
      transition: all 0.2s ease;
    }

    select:focus, input:focus {
      background: rgba(255, 255, 255, 0.95);
      border-color: var(--primary-color);
      box-shadow: 0 0 0 4px rgba(79, 70, 229, 0.12);
    }

    table {
      width: 100%;
      border-collapse: collapse;
      background: rgba(255, 255, 255, 0.55);
      border: 1px solid rgba(255, 255, 255, 0.6);
      border-radius: 16px;
      overflow: hidden;
    }

    th, td {
      text-align: left;
      padding: 0.9rem 1rem;
      border-bottom: 1px solid rgba(15, 23, 42, 0.08);
    }

    th {
      font-size: 0.9rem;
      color: var(--text-dim);
      font-weight: 800;
      background: rgba(255, 255, 255, 0.65);
    }

    tr:last-child td { border-bottom: none; }

    .btn {
      display: inline-block;
      text-align: center;
      padding: 1rem 1.1rem;
      border-radius: 14px;
      text-decoration: none;
      font-weight: 800;
      background: var(--primary-color);
      color: #fff;
      border: none;
      cursor: pointer;
      transition: transform 0.2s ease, background 0.2s ease, box-shadow 0.2s ease;
    }

    .btn:hover {
      background: var(--primary-hover);
      transform: translateY(-1px);
      box-shadow: 0 10px 18px -10px rgba(79, 70, 229, 0.6);
    }

    .btn.secondary {
      background: rgba(15, 23, 42, 0.85);
    }

    .btn.secondary:hover {
      background: rgba(15, 23, 42, 0.95);
      box-shadow: 0 10px 18px -10px rgba(15, 23, 42, 0.55);
    }

    .actions {
      display: flex;
      flex-wrap: wrap;
      gap: 0.75rem;
      margin-top: 1.25rem;
    }

    .alert {
      margin-top: 1rem;
      padding: 0.9rem 1rem;
      border-radius: 14px;
      background: rgba(255, 255, 255, 0.55);
      border: 1px solid rgba(255, 255, 255, 0.6);
      font-weight: 700;
      color: var(--error-red);
    }

    .note {
      color: var(--text-dim);
      margin-top: 1rem;
      font-size: 0.95rem;
    }
  </style>
</head>

<body>
  <div class="portal-card">
    <h1>Course Suggestions</h1>
    <p class="subtitle">Pick your preference and get suggestions</p>

    <form method="post" class="form">
      <div>
        <label for="department">Department</label>
        <select name="department" id="department">
          <option value="any">Any</option>
          <?php foreach ($departments as $dept) { ?>
            <option value="<?php echo htmlspecialchars($dept); ?>" <?php if (isset($department) && $department === $dept) echo 'selected'; ?>><?php echo htmlspecialchars($dept); ?></option>
          <?php } ?>
        </select>
      </div>

      <div>
        <label for="preferred_difficulty">Preferred Difficulty</label>
        <select name="preferred_difficulty" id="preferred_difficulty">
          <?php for ($i = 1; $i <= 5; $i++) { ?>
            <option value="<?php echo $i; ?>" <?php if (isset($preferredDifficulty) && (int)$preferredDifficulty === $i) echo 'selected'; ?>><?php echo $i; ?></option>
          <?php } ?>
        </select>
      </div>

      <div>
        <label for="limit">Number of suggestions</label>
        <input type="number" name="limit" id="limit" value="<?php echo isset($limit) ? (int)$limit : 5; ?>" min="1" max="20">
      </div>

      <div>
        <button type="submit" class="btn">Suggest</button>
      </div>
    </form>

    <?php if ($error) { ?>
      <div class="alert"><?php echo htmlspecialchars($error); ?></div>
    <?php } ?>

    <?php if ($_SERVER['REQUEST_METHOD'] === 'POST') { ?>
      <?php if (empty($suggestions)) { ?>
        <p class="note">No suitable course suggestions found (maybe prerequisites are not satisfied or you have already completed most courses in the selected department).</p>
      <?php } else { ?>
        <table>
          <thead>
            <tr>
              <th>Course Code</th>
              <th>Department</th>
              <th>Difficulty</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($suggestions as $s) { ?>
              <tr>
                <td><?php echo htmlspecialchars($s['Course_Code']); ?></td>
                <td><?php echo htmlspecialchars($s['Department']); ?></td>
                <td><?php echo htmlspecialchars($s['Global_Avg']); ?><?php if ((int)$s['Global_Count'] > 0) { echo ' (' . (int)$s['Global_Count'] . ')'; } ?></td>
              </tr>
            <?php } ?>
          </tbody>
        </table>
        <p class="note">Ranked by how close the course difficulty is to your preference. Suggestions only include courses you haven't done and for which prerequisites appear satisfied.</p>
      <?php } ?>
    <?php } ?>

    <div class="actions">
      <a class="btn" href="add_done_course.php">Add Done Courses</a>
      <a class="btn secondary" href="home.php">Back to Home</a>
    </div>
  </div>
</body>

</html>