<?php
require_once('dbconnect.php');
session_start();

function redirect_with_error(string $error): void {
	$location = 'index.php?view=register&error=' . urlencode($error);
	header('Location: ' . $location);
	exit;
}

if (
	!isset($_POST['name']) ||
	!isset($_POST['student_id']) ||
	!isset($_POST['email']) ||
	!isset($_POST['password']) ||
	!isset($_POST['password_confirm']) ||
	!isset($_POST['enrolled_semester'])
) {
	redirect_with_error('missing');
}

$name = trim((string)$_POST['name']);
$studentIdRaw = trim((string)$_POST['student_id']);
$email = trim((string)$_POST['email']);
$passwordPlain = (string)$_POST['password'];
$passwordConfirm = (string)$_POST['password_confirm'];
$enrolledSemester = trim((string)$_POST['enrolled_semester']);

if ($name === '') {
	redirect_with_error('name');
}

if (!preg_match('/^\d{4,10}$/', $studentIdRaw)) {
	redirect_with_error('studentid');
}
$studentId = (int)$studentIdRaw;

if (!str_ends_with(strtolower($email), '@g.bracu.ac.bd')) {
	redirect_with_error('domain');
}

if (strlen($passwordPlain) < 6) {
	redirect_with_error('password_len');
}

if ($passwordPlain !== $passwordConfirm) {
	redirect_with_error('password_match');
}

if ($enrolledSemester === '') {
	redirect_with_error('semester');
}

// Schema has Password varchar(32) - store md5 to fit.
$passwordHash = md5($passwordPlain);
$superUser = 0;

// CGPA is computed from done courses later.
$cgpa = 0.0;

// Check for existing email
$stmtEmail = $conn->prepare('SELECT `ID` FROM `user` WHERE `Email` = ? LIMIT 1');
$stmtEmail->bind_param('s', $email);
$stmtEmail->execute();
$resEmail = $stmtEmail->get_result();
if ($resEmail && $resEmail->num_rows > 0) {
	$stmtEmail->close();
	redirect_with_error('email_exists');
}
$stmtEmail->close();

// Check for existing StudentID
$stmtSid = $conn->prepare('SELECT `ID` FROM `student` WHERE `StudentID` = ? LIMIT 1');
$stmtSid->bind_param('i', $studentId);
$stmtSid->execute();
$resSid = $stmtSid->get_result();
if ($resSid && $resSid->num_rows > 0) {
	$stmtSid->close();
	redirect_with_error('studentid_exists');
}
$stmtSid->close();

$conn->begin_transaction();
try {
	// Insert into `user`
	$stmtUser = $conn->prepare('INSERT INTO `user` (`Name`, `Password`, `Email`, `Super User`) VALUES (?, ?, ?, ?)');
	$stmtUser->bind_param('sssi', $name, $passwordHash, $email, $superUser);
	$stmtUser->execute();	
	$newUserId = $conn->insert_id;
	$stmtUser->close();

	// Insert into `student`
	$stmtStudent = $conn->prepare('INSERT INTO `student` (`ID`, `StudentID`, `CGPA`, `Enrolled Semester`) VALUES (?, ?, ?, ?)');
	$stmtStudent->bind_param('iids', $newUserId, $studentId, $cgpa, $enrolledSemester);
	$stmtStudent->execute();
	$stmtStudent->close();

	$conn->commit();

	// Auto-login
	$_SESSION['user_id'] = (int)$newUserId;
	$_SESSION['user_name'] = $name;
	$_SESSION['user_email'] = $email;
	$_SESSION['is_super_user'] = 0;

	header('Location: home.php');
	exit;
} catch (Throwable $e) {
	$conn->rollback();
	redirect_with_error('server');
}
