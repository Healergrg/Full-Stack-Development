<?php
// 1. Number to text: 1 -> "1 week", 6 -> "6 weeks"
function formatDuration($weeks) {
    return $weeks === 1 ? "1 week" : $weeks . " weeks";
}

// 2. Keep only the courses at one level
function getCoursesByLevel($courses, $level) {
    return array_filter($courses, fn($course) => $course["level"] === $level);
}

// 3. Build the "Title (4 weeks)" list
function getCourseSummaries($courses) {
    return array_map(
        fn($course) => $course["title"] . " (" . formatDuration((int) $course["duration_weeks"]) . ")",
        $courses
    );
}

// 4. Add up all the course lengths
function getTotalWeeks($courses) {
    return array_reduce($courses, fn($total, $course) => $total + (int) $course["duration_weeks"], 0);
}