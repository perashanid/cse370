<?php
  session_start();
?>
<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>BRACU Student Portal</title>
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
      max-width: 720px;
      padding: 2.5rem;
      box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.55);
    }

    h1 {
      font-size: 2rem;
      font-weight: 700;
      letter-spacing: -0.02em;
      margin-bottom: 0.35rem;
    }

    .subtitle {
      color: var(--text-dim);
      margin-bottom: 1.75rem;
    }

    .grid {
      display: grid;
      grid-template-columns: 1fr;
      gap: 1rem;
    }

    @media (min-width: 720px) {
      .grid {
        grid-template-columns: 1fr 1fr;
      }
    }

    .info {
      background: rgba(255, 255, 255, 0.55);
      border: 1px solid rgba(255, 255, 255, 0.6);
      border-radius: 18px;
      padding: 1.25rem;
    }

    .label {
      font-size: 0.85rem;
      color: var(--text-dim);
      margin-bottom: 0.25rem;
    }

    .value {
      font-size: 1.05rem;
      font-weight: 600;
    }

    .actions {
      display: grid;
      grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
      gap: 0.75rem;
      margin-top: 1.5rem;
    }

    .btn {
      display: inline-block;
      text-align: center;
      padding: 1rem 1.1rem;
      border-radius: 14px;
      text-decoration: none;
      font-weight: 700;
      background: var(--primary-color);
      color: #fff;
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

    .note {
      margin-top: 1.25rem;
      color: var(--text-dim);
      font-size: 0.95rem;
    }

    .error {
      color: var(--error-red);
      font-weight: 600;
    }
  </style>
</head>

<body>
  <div class="portal-card">
    <?php if (isset($_SESSION['user_name'])) { ?>
      <?php
        require_once 'dbconnect.php';
        $userId = isset($_SESSION['user_id']) ? (int)$_SESSION['user_id'] : 0;
        $studentId = '';
        $cgpa = '';
        $hasStudent = false;

        $stmt = $conn->prepare('SELECT `StudentID`, `CGPA`, `Enrolled Semester` FROM `student` WHERE `ID` = ? LIMIT 1');
        $stmt->bind_param('i', $userId);
        $stmt->execute();
        $res = $stmt->get_result();
        if ($row = $res->fetch_assoc()) {
          $hasStudent = true;
          $studentId = (string)$row['StudentID'];
          $cgpa = (string)$row['CGPA'];
          $semester = (string)$row['Enrolled Semester'];
        }
        $stmt->close();
      ?>

      <h1>Welcome, <?php echo htmlspecialchars($_SESSION['user_name']); ?></h1>
      <p class="subtitle">BRACU Student Portal</p>

      <?php if ($hasStudent) { ?>
        <div class="grid">
          <div class="info">
            <div class="label">Student ID</div>
            <div class="value"><?php echo htmlspecialchars($studentId); ?></div>
          </div>
          <div class="info">
            <div class="label">CGPA</div>
            <div class="value"><?php echo htmlspecialchars($cgpa); ?></div>
          </div>
          <div class="info" style="grid-column: 1 / -1;">
            <div class="label">Enrolled Semester</div>
            <div class="value"><?php echo htmlspecialchars($semester); ?></div>
          </div>
        </div>
      <?php } else { ?>
        <p class="note"><span class="error">Student profile not found.</span> Please contact admin.</p>
      <?php } ?>

      <div class="actions">
        <a class="btn" href="done_courses.php">View Done Courses</a>
        <a class="btn secondary" href="preferences.php">Get Course Suggestions</a>
        <a class="btn" href="add_done_course.php">Add Done Courses</a>
		<?php if (isset($_SESSION['is_super_user']) && (int)$_SESSION['is_super_user'] === 1) { ?>
			<a class="btn secondary" href="add_drop_course.php">Add/drop course</a>
		<?php } ?>
		<a class="btn secondary" href="logout.php">Sign Out</a>
      </div>
    <?php } else { ?>
      <h1>Not signed in</h1>
      <p class="subtitle">Please sign in to continue</p>
      <a class="btn" href="index.php">Sign in</a>
    <?php } ?>
  </div>
</body>

</html>

