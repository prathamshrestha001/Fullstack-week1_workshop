<?php

// Format a number of weeks as text: 1 => "1 week", 6 => "6 weeks"
function formatDuration($weeks) {
  return $weeks === 1 ? "1 week" : $weeks . " weeks";
}

// Keep only the courses at one level
function getCoursesByLevel($courses, $level) {
  return array_filter(
    $courses,
    fn($course) => $course["category"]["Level"] === $level
  );
}

// Build the "Title (Length)" list of text lines
function getCourseSummaries($courses) {
  return array_map(
    fn($course) => $course["title"] . " (" . $course["category"]["Length"] . ")",
    $courses
  );
}

// Add up all the course lengths, e.g. "6 weeks" => 6
function getTotalWeeks($courses) {
  return array_reduce(
    $courses,
    fn($total, $course) => $total + (int) $course["category"]["Length"],
    0
  );
}