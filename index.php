<?php
require __DIR__ . '/connect.php';
require_once 'functions.php';

// ===== 1. Read search, filter and page from the address bar =====
$search  = trim($_GET['q'] ?? '');
$filter  = trim($_GET['filter'] ?? '');
$page    = max(1, (int) ($_GET['page'] ?? 1));   // never less than page 1
$perPage = 3;   // courses per page (the worksheet uses 10; 3 lets you SEE page 2 with only a few courses)

$levels = ['Beginner', 'Intermediate', 'Advanced'];   // allowed filter values
if (!in_array($filter, $levels, true)) {
    $filter = '';   // ignore anything that isn't a real level
}

// ===== 2. Build the WHERE part =====
$where  = [];
$params = [];

if ($search !== '') {
    $where[] = 'c.title LIKE :search';
    $params['search'] = '%' . $search . '%';
}
if ($filter !== '') {
    $where[] = 'c.level = :filter';
    $params['filter'] = $filter;
}

$whereSql = $where ? ' WHERE ' . implode(' AND ', $where) : '';
$fromSql  = ' FROM courses c';

// ===== 3. Count the matches, to know how many pages there are =====
$count = $pdo->prepare('SELECT COUNT(*)' . $fromSql . $whereSql);
$count->execute($params);
$totalRecords = (int) $count->fetchColumn();
$totalPages   = max(1, (int) ceil($totalRecords / $perPage));
$page         = min($page, $totalPages);   // never past the last page
$offset       = ($page - 1) * $perPage;

// ===== 4. Get only THIS page of results =====
$sql = 'SELECT c.course_id, c.title, c.description, c.image_path, c.image_alt,
               c.external_url, c.level, c.duration_weeks'
     . $fromSql . $whereSql
     . ' ORDER BY c.course_id DESC LIMIT :limit OFFSET :offset';

$stmt = $pdo->prepare($sql);
foreach ($params as $key => $value) {
    $stmt->bindValue(':' . $key, $value);
}
$stmt->bindValue(':limit',  $perPage, PDO::PARAM_INT);
$stmt->bindValue(':offset', $offset,  PDO::PARAM_INT);
$stmt->execute();
$courses = $stmt->fetchAll();   // the cards for "Our Courses"

// ===== 5. ALL courses, for Beginner / Glance / Total sections =====
$all = $pdo->prepare('SELECT title, image_path, image_alt, description, external_url, level, duration_weeks, course_id
                      FROM courses ORDER BY course_id');
$all->execute();
$allCourses = $all->fetchAll();

$beginnerCourses = getCoursesByLevel($allCourses, 'Beginner');
$courseSummaries = getCourseSummaries($allCourses);
$totalWeeks      = getTotalWeeks($allCourses);

// ===== 6. Announcements =====
$ann = $pdo->prepare('SELECT message, posted_on FROM announcements ORDER BY posted_on DESC');
$ann->execute();
$announcements = $ann->fetchAll();

include 'header.php';
include 'main.php';
include 'footer.php';