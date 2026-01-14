<?php
session_start();
if (!isset($_SESSION['user_id'])) {
	header('Location: index.php');
	exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
	header('Location: done_courses.php');
	exit;
}

require_once 'dbconnect.php';
require_once 'stats_service.php';
$userId = (int)$_SESSION['user_id'];

$courseCode = normalize_course_code((string)($_POST['course_code'] ?? ''));

if ($courseCode === '' || !preg_match('/^[A-Z]{3}[0-9]{3}$/', $courseCode)) {
	header('Location: done_courses.php?error=' . urlencode('invalid_course'));
	exit;
}

$conn->begin_transaction();
try {
	// Delete the done course.
	$stmtDel = $conn->prepare('DELETE FROM `donecourse` WHERE `ID` = ? AND `Course_Code` = ?');
	$stmtDel->bind_param('is', $userId, $courseCode);
	if (!$stmtDel->execute()) {
		throw new Exception('delete_failed');
	}
	if ($stmtDel->affected_rows < 1) {
		$stmtDel->close();
		throw new Exception('not_found');
	}
	$stmtDel->close();

	recompute_course_difficulty_and_count($conn, $courseCode, 3.0);
	recompute_student_cgpa($conn, $userId);

	$conn->commit();
	header('Location: done_courses.php?success=' . urlencode('dropped'));
	exit;
} catch (Throwable $e) {
	$conn->rollback();
	$code = $e->getMessage();
	header('Location: done_courses.php?error=' . urlencode($code));
	exit;
}
