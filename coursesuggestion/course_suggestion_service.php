<?php

/**
 * Returns eligible course suggestions ranked by difficulty match:
 * - Difficulty match: closeness of course difficulty to preferred difficulty
 *
 * Schema:
 * - courses(Course_Code, Department, Difficulty, Count)
 * - donecourse(ID, Course_Code, GPA, Review)
 * - pre_requisite(Course_Code, Pre_Req)
 */

function get_course_suggestions(mysqli $conn, int $userId, float $preferredDifficulty, int $limit = 4, ?string $department = null): array
{
	$preferredDifficulty = max(1.0, min(5.0, $preferredDifficulty));
	$limit = max(1, min(10, $limit));
	$department = ($department !== null && $department !== '' && $department !== 'any') ? $department : null;

	$eligible = fetch_eligible_courses($conn, $userId, $department);
	if (!$eligible) {
		return [];
	}

	$globalStats = fetch_course_difficulty_stats($conn, $eligible);

	$results = [];
	foreach ($eligible as $courseCode) {
		$globalAvg = 3.0;
		$globalCount = 0;
		if (isset($globalStats[$courseCode])) {
			$globalAvg = (float)$globalStats[$courseCode]['avg'];
			$globalCount = (int)$globalStats[$courseCode]['count'];
		}
		$globalAvg = max(1.0, min(5.0, $globalAvg));

		$distance = abs($globalAvg - $preferredDifficulty);

		$results[] = [
			'course_code' => $courseCode,
			'global_avg' => round($globalAvg, 2),
			'global_count' => $globalCount,
			'distance' => $distance,
		];
	}

	// Sort by closeness to selected difficulty x.
	usort($results, function ($a, $b) {
		if ($a['distance'] !== $b['distance']) {
			return ($a['distance'] < $b['distance']) ? -1 : 1;
		}
		// Prefer courses with more global ratings (more reliable difficulty).
		if ($a['global_count'] !== $b['global_count']) {
			return ($a['global_count'] > $b['global_count']) ? -1 : 1;
		}
		return strcmp($a['course_code'], $b['course_code']);
	});

	// Explicitly widen the acceptable distance only if needed.
	// This matches: "near x (as long as courses are available)".
	$selected = [];
	$thresholds = [0.5, 1.0, 1.5, 2.0, 4.0];
	foreach ($thresholds as $t) {
		foreach ($results as $row) {
			if (count($selected) >= $limit) {
				break 2;
			}
			if ($row['distance'] <= $t) {
				$selected[$row['course_code']] = $row;
			}
		}
	}

	return array_values($selected);
}

function fetch_eligible_courses(mysqli $conn, int $userId, ?string $department = null): array
{
	// Eligible = not already done AND all prerequisites satisfied.
	$sql = "
		SELECT c.`Course_Code`
		FROM `courses` c
		LEFT JOIN `donecourse` d_done
			ON d_done.`Course_Code` = c.`Course_Code` AND d_done.`ID` = ?
		WHERE d_done.`Course_Code` IS NULL
		AND NOT EXISTS (
			SELECT 1
			FROM `pre_requisite` pr
			LEFT JOIN `donecourse` d_pr
				ON d_pr.`Course_Code` = pr.`Pre_Req` AND d_pr.`ID` = ?
			WHERE pr.`Course_Code` = c.`Course_Code`
			AND d_pr.`Course_Code` IS NULL
		)
	";

	if ($department !== null) {
		$sql .= " AND c.`Department` = ?";
	}

	$sql .= " ORDER BY c.`Course_Code` ASC";

	$stmt = $conn->prepare($sql);
	if ($department !== null) {
		$stmt->bind_param('iis', $userId, $userId, $department);
	} else {
		$stmt->bind_param('ii', $userId, $userId);
	}
	$stmt->execute();
	$res = $stmt->get_result();

	$codes = [];
	while ($row = $res->fetch_assoc()) {
		$codes[] = $row['Course_Code'];
	}
	$stmt->close();

	return $codes;
}

function fetch_course_difficulty_stats(mysqli $conn, array $courseCodes): array
{
	if (!$courseCodes) {
		return [];
	}

	list($placeholders, $types, $params) = build_in_params($courseCodes, 's');

	$sql = "
		SELECT `Course_Code`, `Difficulty`, `Count`
		FROM `courses`
		WHERE `Course_Code` IN ($placeholders)
	";

	$stmt = $conn->prepare($sql);
	bind_params($stmt, $types, $params);
	$stmt->execute();
	$res = $stmt->get_result();

	$map = [];
	while ($row = $res->fetch_assoc()) {
		$map[$row['Course_Code']] = [
			'avg' => (float)$row['Difficulty'],
			'count' => (int)$row['Count'],
		];
	}
	$stmt->close();

	return $map;
}

function build_in_params(array $items, string $typeChar): array
{
	$placeholders = implode(',', array_fill(0, count($items), '?'));
	$types = str_repeat($typeChar, count($items));
	$params = array_values($items);
	return [$placeholders, $types, $params];
}

function bind_params(mysqli_stmt $stmt, string $types, array $params): void
{
	// mysqli requires params by reference
	$refs = [];
	foreach ($params as $k => $v) {
		$refs[$k] = $params[$k];
	}
	$bindArgs = array_merge([$types], $refs);
	$bindRefs = [];
	foreach ($bindArgs as $key => $value) {
		$bindRefs[$key] = &$bindArgs[$key];
	}
	call_user_func_array([$stmt, 'bind_param'], $bindRefs);
}
