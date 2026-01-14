<?php
session_start();

if (!isset($_SESSION['user_id'])) {
	header('Location: index.php');
	exit;
}

$isSuper = isset($_SESSION['is_super_user']) && (int)$_SESSION['is_super_user'] === 1;
if (!$isSuper) {
	header('Location: home.php');
	exit;
}

require_once 'dbconnect.php';

$success = '';
$error = '';

function normalize_course_code(string $code): string {
	$code = strtoupper(trim($code));
	$code = preg_replace('/\s+/', '', $code);
	return $code;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
	$action = isset($_POST['action']) ? (string)$_POST['action'] : '';

	if ($action === 'add_update') {
		$courseCode = normalize_course_code((string)($_POST['course_code'] ?? ''));
		$department = trim((string)($_POST['department'] ?? ''));
		$difficultyRaw = (string)($_POST['difficulty'] ?? '3');
		$difficulty = is_numeric($difficultyRaw) ? (float)$difficultyRaw : 3.0;
		$difficulty = max(1.0, min(5.0, $difficulty));

		if ($courseCode === '' || !preg_match('/^[A-Z]{3}[0-9]{3}$/', $courseCode)) {
			$error = 'Please enter a valid course code (example: CSE110).';
		} elseif ($department === '') {
			$error = 'Please enter a department.';
		} else {
			$sql = "
				INSERT INTO `courses` (`Course_Code`, `Department`, `Difficulty`, `Count`)
				VALUES (?, ?, ?, 1)
				ON DUPLICATE KEY UPDATE
					`Department` = VALUES(`Department`),
					`Difficulty` = VALUES(`Difficulty`)
			";
			$stmt = $conn->prepare($sql);
			if (!$stmt) {
				$error = 'Failed to prepare statement.';
			} else {
				$stmt->bind_param('ssd', $courseCode, $department, $difficulty);
				if ($stmt->execute()) {
					$success = 'Course added/updated successfully.';
				} else {
					$error = 'Database error while adding/updating course.';
				}
				$stmt->close();
			}
		}
	} elseif ($action === 'remove') {
		$courseCode = normalize_course_code((string)($_POST['course_code_remove'] ?? ''));
		if ($courseCode === '' || !preg_match('/^[A-Z]{3}[0-9]{3}$/', $courseCode)) {
			$error = 'Please enter a valid course code to remove (example: CSE110).';
		} else {
			$stmt = $conn->prepare('DELETE FROM `courses` WHERE `Course_Code` = ?');
			if (!$stmt) {
				$error = 'Failed to prepare statement.';
			} else {
				$stmt->bind_param('s', $courseCode);
				if ($stmt->execute()) {
					if ($stmt->affected_rows > 0) {
						$success = 'Course removed successfully.';
					} else {
						$error = 'Course not found.';
					}
				} else {
					$error = 'Cannot remove course (it may be referenced by prerequisites or done courses).';
				}
				$stmt->close();
			}
		}
	} elseif ($action === 'add_prereq') {
		$courseCode = normalize_course_code((string)($_POST['course_code_pr'] ?? ''));
		$preReqCode = normalize_course_code((string)($_POST['pre_req'] ?? ''));

		if ($courseCode === '' || !preg_match('/^[A-Z]{3}[0-9]{3}$/', $courseCode)) {
			$error = 'Please enter a valid course code (example: CSE220).';
		} elseif ($preReqCode === '' || !preg_match('/^[A-Z]{3}[0-9]{3}$/', $preReqCode)) {
			$error = 'Please enter a valid prerequisite course code (example: CSE110).';
		} elseif ($courseCode === $preReqCode) {
			$error = 'A course cannot be a prerequisite of itself.';
		} else {
			// Ensure both courses exist
			$stmtExists = $conn->prepare('SELECT `Course_Code` FROM `courses` WHERE `Course_Code` IN (?, ?)');
			$stmtExists->bind_param('ss', $courseCode, $preReqCode);
			$stmtExists->execute();
			$resExists = $stmtExists->get_result();
			$found = [];
			while ($r = $resExists->fetch_assoc()) {
				$found[$r['Course_Code']] = true;
			}
			$stmtExists->close();

			if (!isset($found[$courseCode]) || !isset($found[$preReqCode])) {
				$error = 'Course or prerequisite does not exist in courses table.';
			} else {
				$stmt = $conn->prepare('INSERT IGNORE INTO `pre_requisite` (`Course_Code`, `Pre_Req`) VALUES (?, ?)');
				if (!$stmt) {
					$error = 'Failed to prepare statement.';
				} else {
					$stmt->bind_param('ss', $courseCode, $preReqCode);
					if ($stmt->execute()) {
						$success = 'Prerequisite added successfully.';
					} else {
						$error = 'Database error while adding prerequisite.';
					}
					$stmt->close();
				}
			}
		}
	} elseif ($action === 'remove_prereq') {
		$courseCode = normalize_course_code((string)($_POST['course_code_pr_remove'] ?? ''));
		$preReqCode = normalize_course_code((string)($_POST['pre_req_remove'] ?? ''));
		if ($courseCode === '' || !preg_match('/^[A-Z]{3}[0-9]{3}$/', $courseCode)) {
			$error = 'Please enter a valid course code (example: CSE220).';
		} elseif ($preReqCode === '' || !preg_match('/^[A-Z]{3}[0-9]{3}$/', $preReqCode)) {
			$error = 'Please enter a valid prerequisite course code (example: CSE110).';
		} else {
			$stmt = $conn->prepare('DELETE FROM `pre_requisite` WHERE `Course_Code` = ? AND `Pre_Req` = ?');
			if (!$stmt) {
				$error = 'Failed to prepare statement.';
			} else {
				$stmt->bind_param('ss', $courseCode, $preReqCode);
				if ($stmt->execute()) {
					if ($stmt->affected_rows > 0) {
						$success = 'Prerequisite removed successfully.';
					} else {
						$error = 'Prerequisite not found.';
					}
				} else {
					$error = 'Database error while removing prerequisite.';
				}
				$stmt->close();
			}
		}
	} else {
		$error = 'Invalid action.';
	}
}

// Load current courses for quick view
$courses = [];
$res = $conn->query('SELECT `Course_Code`, `Department`, `Difficulty`, `Count` FROM `courses` ORDER BY `Course_Code`');
if ($res) {
	while ($row = $res->fetch_assoc()) {
		$courses[] = $row;
	}
}

$prereqs = [];
$prRes = $conn->query('SELECT `Course_Code`, `Pre_Req` FROM `pre_requisite` ORDER BY `Course_Code`, `Pre_Req`');
if ($prRes) {
	while ($row = $prRes->fetch_assoc()) {
		$prereqs[] = $row;
	}
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
	<meta charset="UTF-8" />
	<meta name="viewport" content="width=device-width, initial-scale=1.0" />
	<title>Add/Drop Course</title>
	<style>
		:root {
			--primary-color: #4f46e5;
			--primary-hover: #4338ca;
			--glass-bg: rgba(255, 255, 255, 0.72);
			--glass-border: rgba(255, 255, 255, 0.45);
			--text-main: #0f172a;
			--text-dim: #475569;
			--error-red: #dc2626;
			--success-green: #16a34a;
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
			max-width: 980px;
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

		.grid {
			display: grid;
			grid-template-columns: 1fr;
			gap: 1rem;
			margin-bottom: 1.25rem;
		}

		@media (min-width: 840px) {
			.grid {
				grid-template-columns: 1fr 1fr;
			}
		}

		.panel {
			background: rgba(255, 255, 255, 0.55);
			border: 1px solid rgba(255, 255, 255, 0.6);
			border-radius: 18px;
			padding: 1.25rem;
		}

		label {
			display: block;
			font-size: 0.9rem;
			margin-bottom: 0.5rem;
			color: var(--text-dim);
		}

		select,
		input {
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

		select:focus,
		input:focus {
			background: rgba(255, 255, 255, 0.95);
			border-color: var(--primary-color);
			box-shadow: 0 0 0 4px rgba(79, 70, 229, 0.12);
		}

		.row {
			display: grid;
			grid-template-columns: 1fr;
			gap: 0.8rem;
		}

		@media (min-width: 520px) {
			.row {
				grid-template-columns: 1.2fr 1.8fr 1fr auto;
				align-items: end;
			}
		}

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

		.alert {
			margin-top: 1rem;
			padding: 0.9rem 1rem;
			border-radius: 14px;
			background: rgba(255, 255, 255, 0.55);
			border: 1px solid rgba(255, 255, 255, 0.6);
			font-weight: 800;
		}

		.alert.error {
			color: var(--error-red);
		}

		.alert.success {
			color: var(--success-green);
		}

		table {
			width: 100%;
			border-collapse: collapse;
			background: rgba(255, 255, 255, 0.55);
			border: 1px solid rgba(255, 255, 255, 0.6);
			border-radius: 16px;
			overflow: hidden;
			margin-top: 1rem;
		}

		th,
		td {
			text-align: left;
			padding: 0.85rem 1rem;
			border-bottom: 1px solid rgba(15, 23, 42, 0.08);
		}

		th {
			font-size: 0.9rem;
			color: var(--text-dim);
			font-weight: 800;
			background: rgba(255, 255, 255, 0.65);
		}

		tr:last-child td {
			border-bottom: none;
		}

		.actions {
			display: flex;
			flex-wrap: wrap;
			gap: 0.75rem;
			margin-top: 1.25rem;
		}

		.note {
			color: var(--text-dim);
			margin-top: 0.8rem;
			font-size: 0.95rem;
		}
	</style>
</head>

<body>
	<div class="portal-card">
		<h1>Add / Drop Course</h1>
		<p class="subtitle">Super-user tools to manage the course list</p>

		<?php if ($error) { ?>
			<div class="alert error"><?php echo htmlspecialchars($error); ?></div>
		<?php } ?>
		<?php if ($success) { ?>
			<div class="alert success"><?php echo htmlspecialchars($success); ?></div>
		<?php } ?>

		<div class="grid">
			<div class="panel">
				<h2 style="font-size: 1.1rem; font-weight: 900; margin-bottom: 0.75rem;">Add / Update Course</h2>
				<form method="post">
					<input type="hidden" name="action" value="add_update">
					<div class="row">
						<div>
							<label for="course_code">Course Code</label>
							<input id="course_code" name="course_code" placeholder="CSE110" maxlength="6" required>
						</div>
						<div>
							<label for="department">Department</label>
							<input id="department" name="department" placeholder="Computer Science" required>
						</div>
						<div>
							<label for="difficulty">Difficulty (1-5)</label>
							<select id="difficulty" name="difficulty">
								<?php for ($i = 1; $i <= 5; $i++) { ?>
									<option value="<?php echo $i; ?>" <?php if ($i === 3) echo 'selected'; ?>><?php echo $i; ?></option>
								<?php } ?>
							</select>
						</div>
						<div>
							<button type="submit" class="btn">Save</button>
						</div>
					</div>
					<p class="note">If the course already exists, its department/difficulty will be updated.</p>
				</form>
			</div>

			<div class="panel">
				<h2 style="font-size: 1.1rem; font-weight: 900; margin-bottom: 0.75rem;">Remove Course</h2>
				<form method="post">
					<input type="hidden" name="action" value="remove">
					<div class="row" style="grid-template-columns: 1.2fr auto;">
						<div>
							<label for="course_code_remove">Course Code</label>
							<input id="course_code_remove" name="course_code_remove" placeholder="CSE110" maxlength="6" required>
						</div>
						<div>
							<button type="submit" class="btn secondary">Remove</button>
						</div>
					</div>
					<p class="note">Removal can fail if the course is referenced by prerequisites or done courses.</p>
				</form>
			</div>

			<div class="panel">
				<h2 style="font-size: 1.1rem; font-weight: 900; margin-bottom: 0.75rem;">Add Pre-requisite</h2>
				<form method="post">
					<input type="hidden" name="action" value="add_prereq">
					<div class="row" style="grid-template-columns: 1fr 1fr auto;">
						<div>
							<label for="course_code_pr">Course Code</label>
							<input id="course_code_pr" name="course_code_pr" placeholder="CSE220" maxlength="6" required>
						</div>
						<div>
							<label for="pre_req">Pre-Req Code</label>
							<input id="pre_req" name="pre_req" placeholder="CSE110" maxlength="6" required>
						</div>
						<div>
							<button type="submit" class="btn">Add</button>
						</div>
					</div>
					<p class="note">Both codes must already exist in the courses table.</p>
				</form>
			</div>

			<div class="panel">
				<h2 style="font-size: 1.1rem; font-weight: 900; margin-bottom: 0.75rem;">Remove Pre-requisite</h2>
				<form method="post">
					<input type="hidden" name="action" value="remove_prereq">
					<div class="row" style="grid-template-columns: 1fr 1fr auto;">
						<div>
							<label for="course_code_pr_remove">Course Code</label>
							<input id="course_code_pr_remove" name="course_code_pr_remove" placeholder="CSE220" maxlength="6" required>
						</div>
						<div>
							<label for="pre_req_remove">Pre-Req Code</label>
							<input id="pre_req_remove" name="pre_req_remove" placeholder="CSE110" maxlength="6" required>
						</div>
						<div>
							<button type="submit" class="btn secondary">Remove</button>
						</div>
					</div>
				</form>
			</div>
		</div>

		<?php if (!empty($courses)) { ?>
			<table>
				<thead>
					<tr>
						<th>Course Code</th>
						<th>Department</th>
						<th>Difficulty</th>
						<th>Count</th>
					</tr>
				</thead>
				<tbody>
					<?php foreach ($courses as $c) { ?>
						<tr>
							<td><?php echo htmlspecialchars($c['Course_Code']); ?></td>
							<td><?php echo htmlspecialchars($c['Department']); ?></td>
							<td><?php echo htmlspecialchars($c['Difficulty']); ?></td>
							<td><?php echo htmlspecialchars($c['Count']); ?></td>
						</tr>
					<?php } ?>
				</tbody>
			</table>
		<?php } ?>

		<?php if (!empty($prereqs)) { ?>
			<table>
				<thead>
					<tr>
						<th>Course Code</th>
						<th>Pre-Req</th>
					</tr>
				</thead>
				<tbody>
					<?php foreach ($prereqs as $pr) { ?>
						<tr>
							<td><?php echo htmlspecialchars($pr['Course_Code']); ?></td>
							<td><?php echo htmlspecialchars($pr['Pre_Req']); ?></td>
						</tr>
					<?php } ?>
				</tbody>
			</table>
		<?php } ?>

		<div class="actions">
			<a class="btn secondary" href="home.php">Back to Home</a>
			<a class="btn" href="logout.php">Sign Out</a>
		</div>
	</div>
</body>

</html>
