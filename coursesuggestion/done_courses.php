<?php
  session_start();
  if (!isset($_SESSION['user_id'])) {
    header('Location: index.php');
    exit;
  }
  require_once 'dbconnect.php';
  $userId = (int)$_SESSION['user_id'];

  $success = $_GET['success'] ?? '';
  $error = $_GET['error'] ?? '';

  $stmt = $conn->prepare(
    'SELECT dc.Course_Code, dc.GPA, dc.Review, c.Department
     FROM `donecourse` dc
     LEFT JOIN `courses` c ON c.Course_Code = dc.Course_Code
     WHERE dc.ID = ?
     ORDER BY dc.Course_Code'
  );
  $stmt->bind_param('i', $userId);
  $stmt->execute();
  $res = $stmt->get_result();
?>
<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Done Courses</title>
  <style>
    :root {
      --primary-color: #4f46e5;
      --primary-hover: #4338ca;
      --glass-bg: rgba(255, 255, 255, 0.72);
      --glass-border: rgba(255, 255, 255, 0.45);
      --text-main: #0f172a;
      --text-dim: #475569;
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

    .actions {
      display: flex;
      flex-wrap: wrap;
      gap: 0.75rem;
      margin-top: 1.25rem;
    }

    .btn {
      display: inline-block;
      text-align: center;
      padding: 0.9rem 1.1rem;
      border-radius: 14px;
      text-decoration: none;
      font-weight: 800;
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
      color: var(--text-dim);
      margin-top: 1rem;
    }

    .alert {
      margin: 1rem 0;
      padding: 0.9rem 1rem;
      border-radius: 14px;
      background: rgba(255, 255, 255, 0.55);
      border: 1px solid rgba(255, 255, 255, 0.6);
      font-weight: 800;
      color: var(--text-dim);
    }

    .inline-form { display: inline; }

    .btn.small {
      padding: 0.55rem 0.85rem;
      font-size: 0.9rem;
    }
  </style>
</head>

<body>
  <div class="portal-card">
    <h1>Done Courses</h1>
    <p class="subtitle">Your completed courses</p>

    <?php if ($success === 'dropped') { ?>
      <div class="alert">Course dropped successfully.</div>
    <?php } elseif ($error) { ?>
      <div class="alert">Action failed. Please try again.</div>
    <?php } ?>

    <?php if ($res->num_rows === 0) { ?>
      <p class="note">No completed courses found.</p>
    <?php } else { ?>
      <table>
        <thead>
          <tr>
            <th>Course Code</th>
            <th>Department</th>
            <th>GPA</th>
            <th>Difficulty</th>
            <th>Action</th>
          </tr>
        </thead>
        <tbody>
          <?php while ($row = $res->fetch_assoc()) { ?>
            <tr>
              <td><?php echo htmlspecialchars($row['Course_Code']); ?></td>
              <td><?php echo htmlspecialchars($row['Department']); ?></td>
              <td><?php echo htmlspecialchars($row['GPA']); ?></td>
              <td><?php echo htmlspecialchars($row['Review']); ?></td>
              <td>
                <form class="inline-form" method="post" action="drop_done_course.php">
                  <input type="hidden" name="course_code" value="<?php echo htmlspecialchars($row['Course_Code']); ?>">
                  <button type="submit" class="btn secondary small">Drop</button>
                </form>
              </td>
            </tr>
          <?php } ?>
        </tbody>
      </table>
    <?php } ?>

    <div class="actions">
      <a class="btn" href="add_done_course.php">Add Done Courses</a>
      <a class="btn secondary" href="home.php">Back to Home</a>
    </div>
  </div>
</body>

</html>