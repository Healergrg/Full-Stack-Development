<?php
require __DIR__ . '/connect.php';

$errors = [];
$title = '';
$description = '';
$level = 'Beginner';
$weeks = '';
$url = '';

// Runs only when the form is sent
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title       = trim($_POST['title'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $level       = $_POST['level'] ?? '';
    $weeks       = trim($_POST['weeks'] ?? '');
    $url = trim($_POST['url'] ?? '');

    // Check the fields
    if ($title === '' || mb_strlen($title) > 120)  $errors[] = 'Title is required (max 120 characters).';
    if ($description === '')                        $errors[] = 'Description is required.';
    if (!in_array($level, ['Beginner', 'Intermediate', 'Advanced'], true)) $errors[] = 'Choose a valid level.';
    if ($url === '' || !filter_var($url, FILTER_VALIDATE_URL)) $errors[] = 'Enter a valid link (starting with https://).';
    if (filter_var($weeks, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) === false) $errors[] = 'Weeks must be a whole number of 1 or more.';

    // ===== Check the uploaded image (worksheet Step 2) =====
    $maxSize = 2 * 1024 * 1024;   // 2 MB
    $allowed = [
        'image/jpeg' => 'jpg',
        'image/png'  => 'png',
        'image/webp' => 'webp',
    ];
    $imageFile = null;   // the new file name, e.g. 3f9a...c1.jpg
    $imagePath = null;   // where it's saved on the computer
    $mime      = null;   // the file's real type

    $file = $_FILES['file'] ?? null;
    if ($file !== null && $file['error'] !== UPLOAD_ERR_NO_FILE) {     // a file WAS chosen
        if ($file['error'] !== UPLOAD_ERR_OK) {
            $errors[] = 'The upload failed. Please try again.';
        } elseif ($file['size'] > $maxSize) {
            $errors[] = 'File is too large (maximum 2 MB).';
        } else {
            $finfo = new finfo(FILEINFO_MIME_TYPE);   // looks INSIDE the file
            $mime  = $finfo->file($file['tmp_name']);
            if (!isset($allowed[$mime])) {
                $errors[] = 'Only JPG, PNG or WEBP images are allowed.';
                $mime = null;
            }
        }
    }

    // ===== Move the image into uploads/ =====
    if (!$errors && $mime !== null) {
        $imageFile = bin2hex(random_bytes(16)) . '.' . $allowed[$mime];
        $imagePath = __DIR__ . '/uploads/' . $imageFile;
        if (!move_uploaded_file($file['tmp_name'], $imagePath)) {
            $errors[] = 'The image could not be saved.';
            $imageFile = null;
            $imagePath = null;
        }
    }

    // ===== Save to the database (worksheet Step 3) =====
    if (!$errors) {
        try {
            $stmt = $pdo->prepare(
                'INSERT INTO courses (title, description, image_path, image_alt, external_url, level, duration_weeks)
                 VALUES (:title, :description, :image, :title, :url, :level, :weeks)'
            );
            $stmt->execute([
                'title'       => $title,
                'description' => $description,
                'image'       => $imageFile !== null ? 'uploads/' . $imageFile : '',   // '' when no file
                'url'         => $url,
                'level'       => $level,
                'weeks'       => $weeks,
            ]);
            header('Location: index.php');
            exit;
        } catch (PDOException $e) {
            // The database failed: remove the picture we just saved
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
  <h2>Add a Course</h2>

  <?php foreach ($errors as $error): ?>
    <p class="errors"><?= htmlspecialchars($error) ?></p>
  <?php endforeach; ?>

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

    <label for="file">Image (JPG, PNG or WEBP, maximum 2 MB)</label>
    <input type="file" id="file" name="file" accept="image/jpeg,image/png,image/webp">

    <button type="submit">Add</button>
    <a href="index.php">Cancel</a>
  </form>
</main>

<?php include 'footer.php'; ?>