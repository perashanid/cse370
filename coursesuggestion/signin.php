<?php
// first of all, we need to connect to the database
require_once('dbconnect.php');
session_start();

// we need to check if the input in the form textfields are not empty
if (isset($_POST['email']) && isset($_POST['password'])) {
	$email = trim($_POST['email']);
	if (!str_ends_with(strtolower($email), '@g.bracu.ac.bd')) {
		header("Location: index.php?error=domain");
		exit;
	}
	$passwordPlain = (string)$_POST['password'];
	$passwordHash = md5($passwordPlain);

	$stmt = $conn->prepare("SELECT `ID`, `Name`, `Email`, `Super User` FROM `user` WHERE `Email` = ? AND `Password` = ? LIMIT 1");
	$stmt->bind_param("ss", $email, $passwordHash);
	$stmt->execute();
	$result = $stmt->get_result();

	if ($result && $result->num_rows === 1) {
		$user = $result->fetch_assoc();
		$_SESSION['user_id'] = (int)$user['ID'];
		$_SESSION['user_name'] = $user['Name'];
		$_SESSION['user_email'] = $user['Email'];
		$_SESSION['is_super_user'] = (int)$user['Super User'];
		header("Location: home.php");
		exit;
	}

	header("Location: index.php?error=invalid");
	exit;
}


?>
