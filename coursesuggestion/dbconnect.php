<?php

$servername = "localhost";
$username = "root";
$password = "";
$dbname = "coursesuggestion";

$conn = new mysqli($servername, $username, $password, $dbname);

if ($conn->connect_error) {
	die("Connection failed: " . $conn->connect_error);
}

// Use utf8mb4 to match the schema default.
$conn->set_charset("utf8mb4");

?>