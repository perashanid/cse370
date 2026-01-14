<?php

function normalize_course_code(string $code): string
{
	$code = strtoupper(trim($code));
	$code = preg_replace('/\s+/', '', $code);
	return $code;
}

function recompute_course_difficulty_and_count(mysqli $conn, string $courseCode, float $defaultDifficulty = 3.0): void
{
	$courseCode = normalize_course_code($courseCode);

	$stmtAgg = $conn->prepare(
		'SELECT AVG(`Review`) AS avg_review, COUNT(*) AS cnt
		 FROM `donecourse`
		 WHERE `Course_Code` = ? AND `Review` BETWEEN 1 AND 5'
	);
	$stmtAgg->bind_param('s', $courseCode);
	$stmtAgg->execute();
	$aggRes = $stmtAgg->get_result();
	$avgReview = null;
	$cnt = 0;
	if ($aggRes && ($aggRow = $aggRes->fetch_assoc())) {
		$avgReview = $aggRow['avg_review'] !== null ? (float)$aggRow['avg_review'] : null;
		$cnt = (int)$aggRow['cnt'];
	}
	$stmtAgg->close();

	if ($cnt > 0 && $avgReview !== null) {
		$difficulty = round(max(1.0, min(5.0, $avgReview)), 1);
		$count = $cnt;
	} else {
		$difficulty = round(max(1.0, min(5.0, $defaultDifficulty)), 1);
		$count = 0;
	}

	$stmtUpd = $conn->prepare('UPDATE `courses` SET `Difficulty` = ?, `Count` = ? WHERE `Course_Code` = ?');
	$stmtUpd->bind_param('dis', $difficulty, $count, $courseCode);
	if (!$stmtUpd->execute()) {
		$stmtUpd->close();
		throw new Exception('Failed to update course difficulty stats.');
	}
	$stmtUpd->close();
}

function recompute_student_cgpa(mysqli $conn, int $userId): void
{
	$stmtCgpa = $conn->prepare(
		'SELECT AVG(`GPA`) AS avg_gpa
		 FROM `donecourse`
		 WHERE `ID` = ? AND `GPA` BETWEEN 0 AND 4'
	);
	$stmtCgpa->bind_param('i', $userId);
	$stmtCgpa->execute();
	$resCgpa = $stmtCgpa->get_result();
	$avgCgpa = 0.0;
	if ($resCgpa && ($cgRow = $resCgpa->fetch_assoc()) && $cgRow['avg_gpa'] !== null) {
		$avgCgpa = (float)$cgRow['avg_gpa'];
	}
	$stmtCgpa->close();

	$avgCgpa = round(max(0.0, min(4.0, $avgCgpa)), 2);
	$stmtUpdStudent = $conn->prepare('UPDATE `student` SET `CGPA` = ? WHERE `ID` = ?');
	$stmtUpdStudent->bind_param('di', $avgCgpa, $userId);
	if (!$stmtUpdStudent->execute()) {
		$stmtUpdStudent->close();
		throw new Exception('Failed to update CGPA.');
	}
	$stmtUpdStudent->close();
}
