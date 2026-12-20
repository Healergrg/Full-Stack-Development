<?php
require __DIR__ . '/connect.php';

// 1. Which course? (edit.php?id=5)
$id = filter_var($_GET['id'] ?? '', FILTER_VALIDATE_INT);
if ($id === false || $id < 1) {
    header('Location: index.php');
    exit;
}

// 2. Load that course (now also its current image)
$stmt = $pdo->prepare(
    'SELECT title, description, level, duration_weeks, external_url, image_path
     FROM courses WHERE course_id = :id'
);
$stmt->execute(['id' => $id]);
$course = $stmt->fetch();
if (!$course) exit('Record not found.');

// 3. Start the form with the current values
$title       = $course['title'];
$description = $course['description'];
$level       = $course['level'];
$weeks       = $course['duration_weeks'];
$url         = $course['external_url'];
$errors      = [];

// 4. When "Save changes" is clicked
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title       = trim($_POST['title'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $level       = $_POST['level'] ?? '';
    $weeks       = trim($_POST['weeks'] ?? '');
    $url         = trim($_POST['url'] ?? '');

    // ===== Check the text fields =====
    if ($title === '' || mb_strlen($title) > 120)  $errors[] = 'Title is required (max 120 characters).';
    if ($description === '')                        $errors[] = 'Description is required.';
    if (!in_array($level, ['Beginner', 'Intermediate', 'Advanced'], true)) $errors[] = 'Choose a valid level.';
    if (filter_var($weeks, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) === false) $errors[] = 'Weeks must be a whole number of 1 or more.';
    if ($url === '' || !filter_var($url, FILTER_VALIDATE_URL)) $errors[] = 'Enter a valid link (starting with https://).';

    // ===== Check the uploaded image (optional) =====
    $maxSize = 2 * 1024 * 1024;   // 2 MB
    $allowed = [
        'image/jpeg' => 'jpg',
        'image/png'  => 'png',
        'image/webp' => 'webp',
    ];
    $imageFile = null;
    $imagePath = null;
    $mime      = null;

    $file = $_FILES['file'] ?? null;
    if ($file !== null && $file['error'] !== UPLOAD_ERR_NO_FILE) {
        if ($file['error'] !== UPLOAD_ERR_OK) {
            $errors[] = 'The upload failed. Please try again.';
        } elseif ($file['size'] > $maxSize) {
            $errors[] = 'File is too large (maximum 2 MB).';
        } else {
            $finfo = new finfo(FILEINFO_MIME_TYPE);
            $mime  = $finfo->file($file['tmp_name']);
            if (!isset($allowed[$mime])) {
                $errors[] = 'Only JPG, PNG or WEBP images are allowed.';
                $mime = null;
            }
        }
    }

    // ===== Move the new image into uploads/ =====
    if (!$errors && $mime !== null) {
        $imageFile = bin2hex(random_bytes(16)) . '.' . $allowed[$mime];
        $imagePath = __DIR__ . '/uploads/' . $imageFile;
        if (!move_uploaded_file($file['tmp_name'], $imagePath)) {
            $errors[] = 'The image could not be saved.';
            $imageFile = null;
            $imagePath = null;
        }
    }

    // ===== Save to the database =====
    if (!$errors) {
        try {
            $stmt = $pdo->prepare(
                'UPDATE courses
                 SET title = :title, description = :description, level = :level,
                     duration_weeks = :weeks, external_url = :url,
                     image_path = COALESCE(:image, image_path)
                 WHERE course_id = :id'
            );
            $stmt->execute([
                'title'       => $title,
                'description' => $description,
                'level'       => $level,
                'weeks'       => $weeks,
                'url'         => $url,
                'image'       => $imageFile !== null ? 'uploads/' . $imageFile : null,   // NULL keeps the current image
                'id'          => $id,
            ]);

            // A new image was saved: delete the old one from uploads/
            if ($imageFile !== null && !empty($course['image_path'])) {
                $oldPath = __DIR__ . '/uploads/' . basename($course['image_path']);
                if (is_file($oldPath)) {
                    unlink($oldPath);
                }
            }

            header('Location: index.php');
            exit;
        } catch (PDOException $e) {
            // The database failed: remove the new picture we just saved
            if ($imagePath !== null && is_file($imagePath)) {
                unlink($imagePath);
            }
            error_log($e->getMessage());
            $errors[] = 'The record could not be saved. Please try again.';
        }
    }
}

include 'header.php';
?>
<main class="form-page">
  <h2>Edit Course</h2>

  <?php foreach ($errors as $error): ?>
    <p class="errors"><?= htmlspecialchars($error) ?></p>
  <?php endforeach; ?>

  <!-- enctype is needed to send a file -->
  <form method="post" enctype="multipart/form-data">
    <label>Title <input type="text" name="title" value="<?= htmlspecialchars($title) ?>"></label>
    <label>Description <textarea name="description"><?= htmlspecialchars($description) ?></textarea></label>
    <label>Level
      <select name="level">
        <option <?= $level === 'Beginner' ? 'selected' : '' ?>>Beginner</option>
        <option <?= $level === 'Intermediate' ? 'selected' : '' ?>>Intermediate</option>
        <option <?= $level === 'Advanced' ? 'selected' : '' ?>>Advanced</option>
      </select>
    </label>
    <label>Weeks <input type="number" name="weeks" value="<?= htmlspecialchars($weeks) ?>"></label>
    <label>Course link <input type="url" name="url" value="<?= htmlspecialchars($url) ?>"></label>

    <!-- Show the current image, if there is one -->
    <?php if (!empty($course['image_path'])): ?>
      <p>Current image:</p>
      <img src="<?= htmlspecialchars($course['image_path']) ?>" alt="" style="max-width: 200px;">
    <?php endif; ?>

    <label for="file">New image (JPG, PNG or WEBP, maximum 2 MB). Leave empty to keep the current one.</label>
    <input type="file" id="file" name="file" accept="image/jpeg,image/png,image/webp">

    <button type="submit">Save changes</button>
    <a href="index.php">Cancel</a>
  </form>
</main>

<?php include 'footer.php'; ?>