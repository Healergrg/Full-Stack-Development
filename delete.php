<?php
require __DIR__ . '/connect.php';

// 1. Get the id from the address (delete.php?id=5) and check it's a real number
$id = filter_var($_GET['id'] ?? '', FILTER_VALIDATE_INT);
if ($id === false || $id < 1) {
    header('Location: index.php');
    exit;
}

// 2. Load the course, so we can show its name
$stmt = $pdo->prepare('SELECT title, image_path FROM courses WHERE course_id = :id');
$stmt->execute(['id' => $id]);
$course = $stmt->fetch();
if (!$course) exit('Record not found.');

$error = '';

// 3. Only delete when the "Yes, delete" button is clicked (POST)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $del = $pdo->prepare('DELETE FROM courses WHERE course_id = :id');
        $del->execute(['id' => $id]);
        // Also delete the course's picture from uploads/ (worksheet Step 3)
        if (!empty($course['image_path'])) {
            $path = __DIR__ . '/uploads/' . basename($course['image_path']);
            if (is_file($path)) {
                unlink($path);
            }
        }
        header('Location: index.php');
        exit;
    } catch (PDOException $e) {
        error_log($e->getMessage());
        $error = 'This course could not be deleted.';
    }
}

include 'header.php';
?>
<main class="form-page">
  <h2>Delete Course</h2>

  <?php if ($error): ?>
    <p class="errors"><?= htmlspecialchars($error) ?></p>
  <?php endif; ?>

  <p>Are you sure you want to delete <strong><?= htmlspecialchars($course['title']) ?></strong>?</p>

  <form method="post">
    <button type="submit">Yes, delete</button>
    <a href="index.php">Cancel</a>
  </form>
</main>

<?php include 'footer.php'; ?>