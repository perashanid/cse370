<?php
// first of all, we need to connect to the database
require_once('dbconnect.php');

// we need to check if the input in the form textfields are not empty
if (
	isset($_POST['student_id']) && isset($_POST['name']) && isset($_POST['email']) &&
	isset($_POST['password']) && isset($_POST['cgpa']) && isset($_POST['enrolled_semester'])
) {
	$studentId = (int)$_POST['student_id'];
	$name = trim($_POST['name']);
	$email = trim($_POST['email']);
	$passwordPlain = (string)$_POST['password'];
	$cgpa = (float)$_POST['cgpa'];
	$enrolledSemester = trim($_POST['enrolled_semester']);
	$superUser = 0;

	// Schema has Password varchar(32) - store md5 to fit (matches typical templates).
	$passwordHash = md5($passwordPlain);

	$conn->begin_transaction();
	try {
		// Insert into `user`
		$stmtUser = $conn->prepare("INSERT INTO `user` (`Name`, `Password`, `Email`, `Super User`) VALUES (?, ?, ?, ?)");
		$stmtUser->bind_param("sssi", $name, $passwordHash, $email, $superUser);
		$stmtUser->execute();
		$newUserId = $conn->insert_id;
		$stmtUser->close();

		// Insert into `student` (note: `Enrolled Semester` has a space)
		$stmtStudent = $conn->prepare("INSERT INTO `student` (`ID`, `StudentID`, `CGPA`, `Enrolled Semester`) VALUES (?, ?, ?, ?)");
		$stmtStudent->bind_param("iids", $newUserId, $studentId, $cgpa, $enrolledSemester);
		$stmtStudent->execute();
		$stmtStudent->close();

		$conn->commit();
		header("Location: show_students.php");
		exit;
	} catch (Throwable $e) {
		$conn->rollback();
		header("Location: add_student.php");
		exit;
	}
}


?>