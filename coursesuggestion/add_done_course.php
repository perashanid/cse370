<?php
session_start();
if (!isset($_SESSION['user_id'])) {
	header('Location: index.php');
	exit;
}

require_once 'dbconnect.php';
require_once 'stats_service.php';
$userId = (int)$_SESSION['user_id'];

$success = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
	$courseCode = strtoupper(trim((string)($_POST['course_code'] ?? '')));
	$gpaRaw = trim((string)($_POST['gpa'] ?? ''));
	$reviewRaw = trim((string)($_POST['review'] ?? ''));
	$review = (int)$reviewRaw;

	if ($courseCode === '') {
		$error = 'Please enter a course code.';
	} elseif (!preg_match('/^[A-Z0-9]{3,6}$/', $courseCode)) {
		$error = 'Course code should be 3-6 characters (letters/numbers).';
	} elseif ($gpaRaw === '' || !is_numeric($gpaRaw)) {
		$error = 'Please enter a valid GPA.';
	} elseif ($review < 1 || $review > 5) {
		$error = 'Please select a review rating (1-5).';
	} else {
		$gpa = (float)$gpaRaw;
		if ($gpa < 0 || $gpa > 4) {
			$error = 'GPA must be between 0 and 4.';
		} else {
			// Ensure course exists (optional but safer)
			$stmtCheck = $conn->prepare('SELECT 1 FROM `courses` WHERE `Course_Code` = ? LIMIT 1');
			$stmtCheck->bind_param('s', $courseCode);
			$stmtCheck->execute();
			$checkRes = $stmtCheck->get_result();
			$exists = $checkRes && $checkRes->num_rows === 1;
			$stmtCheck->close();

			if (!$exists) {
				$error = 'Selected course does not exist in the database.';
			} else {
				$conn->begin_transaction();
				try {
					// Insert or update (PK: ID + Course_Code)
					$stmt = $conn->prepare(
						'INSERT INTO `donecourse` (`ID`, `Course_Code`, `GPA`, `Review`) VALUES (?, ?, ?, ?)
						 ON DUPLICATE KEY UPDATE `GPA` = VALUES(`GPA`), `Review` = VALUES(`Review`)'
					);
					$stmt->bind_param('isdi', $userId, $courseCode, $gpa, $review);
					if (!$stmt->execute()) {
						throw new Exception('Failed to save the done course.');
					}
					$stmt->close();

					recompute_course_difficulty_and_count($conn, $courseCode, 3.0);
					recompute_student_cgpa($conn, $userId);

					$conn->commit();
					$success = 'Done course saved successfully.';
				} catch (Throwable $e) {
					$conn->rollback();
					$error = $e->getMessage();
				}
			}
		}
	}
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
	<meta charset="UTF-8" />
	<meta name="viewport" content="width=device-width, initial-scale=1.0" />
	<title>Add Done Course</title>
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
			max-width: 520px;
			padding: 2.25rem;
			box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.55);
		}

		h1 {
			font-size: 1.8rem;
			font-weight: 800;
			letter-spacing: -0.02em;
			margin-bottom: 0.4rem;
		}

		.subtitle {
			color: var(--text-dim);
			margin-bottom: 1.5rem;
		}

		.input-group {
			margin-bottom: 1rem;
			text-align: left;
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

		.row {
			display: grid;
			grid-template-columns: 1fr;
			gap: 1rem;
		}

		@media (min-width: 520px) {
			.row {
				grid-template-columns: 1fr 1fr;
			}
		}

		.checkbox {
			display: flex;
			align-items: center;
			gap: 0.6rem;
			margin-top: 0.4rem;
			color: var(--text-dim);
		}

		.checkbox input {
			width: auto;
			padding: 0;
			box-shadow: none;
		}

		.btn {
			display: inline-block;
			width: 100%;
			text-align: center;
			padding: 1rem;
			border-radius: 14px;
			text-decoration: none;
			font-weight: 800;
			background: var(--primary-color);
			color: #fff;
			border: none;
			cursor: pointer;
			transition: transform 0.2s ease, background 0.2s ease, box-shadow 0.2s ease;
			margin-top: 0.5rem;
		}

		.btn:hover {
			background: var(--primary-hover);
			transform: translateY(-1px);
			box-shadow: 0 10px 18px -10px rgba(79, 70, 229, 0.6);
		}

		.link {
			display: inline-block;
			margin-top: 1rem;
			color: var(--text-dim);
			text-decoration: none;
			font-weight: 600;
		}

		.link:hover {
			text-decoration: underline;
		}

		.alert {
			margin-top: 1rem;
			padding: 0.9rem 1rem;
			border-radius: 14px;
			background: rgba(255, 255, 255, 0.55);
			border: 1px solid rgba(255, 255, 255, 0.6);
			font-weight: 700;
		}

		.alert.error { color: var(--error-red); }
		.alert.success { color: var(--success-green); }
	</style>
</head>
<body>
	<div class="portal-card">
		<h1>Add Done Course</h1>
		<p class="subtitle">Save a completed course to your profile</p>

		<form method="post">
			<div class="input-group">
				<label for="course_code">Course Code</label>
				<input type="text" id="course_code" name="course_code" placeholder="CSE110" value="<?php echo isset($courseCode) ? htmlspecialchars($courseCode) : ''; ?>" required>
			</div>

			<div class="row">
				<div class="input-group">
					<label for="gpa">GPA</label>
					<input type="number" id="gpa" name="gpa" step="0.01" min="0" max="4" placeholder="3.50" value="<?php echo isset($gpaRaw) ? htmlspecialchars($gpaRaw) : ''; ?>" required>
				</div>
				<div class="input-group">
					<label for="review">Difficulty (1-5)</label>
					<select id="review" name="review" required>
						<?php
							$currentReview = isset($reviewRaw) && is_numeric($reviewRaw) ? (int)$reviewRaw : 5;
							for ($i = 1; $i <= 5; $i++) {
								$selected = ($i === $currentReview) ? 'selected' : '';
								echo '<option value="' . $i . '" ' . $selected . '>' . $i . '</option>';
							}
						?>
					</select>
				</div>
			</div>

			<button type="submit" class="btn">Save</button>
		</form>

		<?php if ($error) { ?>
			<div class="alert error"><?php echo htmlspecialchars($error); ?></div>
		<?php } elseif ($success) { ?>
			<div class="alert success"><?php echo htmlspecialchars($success); ?></div>
		<?php } ?>

		<a class="link" href="done_courses.php">View Done Courses</a><br>
		<a class="link" href="home.php">Back to Home</a>
	</div>
</body>
</html>
