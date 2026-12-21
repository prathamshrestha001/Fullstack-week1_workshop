<?php
require 'auth_check.php';
require __DIR__ . '/connect.php';

$id = filter_var($_GET['id'] ?? '', FILTER_VALIDATE_INT);
if ($id === false || $id < 1) {
    header('Location: index.php');
    exit;
}

$stmt = $pdo->prepare(
    'SELECT CourseID, CourseCode, CourseName, MainImage
     FROM Course WHERE CourseID = :id'
);
$stmt->execute(['id' => $id]);
$record = $stmt->fetch();
if (!$record) {
    exit('Record not found.');
}

$code = $record['CourseCode'];
$name = $record['CourseName'];
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $code = trim($_POST['code'] ?? '');
    $name = trim($_POST['name'] ?? '');

    if ($code === '' || mb_strlen($code) > 10) {
        $errors[] = 'Course code is required (maximum 10 characters).';
    }
    if ($name === '' || mb_strlen($name) > 100) {
        $errors[] = 'Course name is required (maximum 100 characters).';
    }

    if (!$errors) {
        $check = $pdo->prepare(
            'SELECT COUNT(*) FROM Course WHERE CourseCode = :code AND CourseID <> :id'
        );
        $check->execute(['code' => $code, 'id' => $id]);
        if ($check->fetchColumn() > 0) {
            $errors[] = 'That course code already exists.';
        }
    }

    // ---- Image upload ----
    $maxSize = 2 * 1024 * 1024;
    $allowed = [
        'image/jpeg' => 'jpg',
        'image/png'  => 'png',
        'image/webp' => 'webp',
    ];

    $imageFile = null;
    $imagePath = null;
    $mime = null;

    $file = $_FILES['file'] ?? null;

    if ($file !== null && $file['error'] !== UPLOAD_ERR_NO_FILE) {
        if ($file['error'] !== UPLOAD_ERR_OK) {
            $errors[] = 'The upload failed. Please try again.';
        } elseif ($file['size'] > $maxSize) {
            $errors[] = 'File is too large (maximum 2 MB).';
        } else {
            $finfo = new finfo(FILEINFO_MIME_TYPE);
            $mime = $finfo->file($file['tmp_name']);
            if (!isset($allowed[$mime])) {
                $errors[] = 'Only JPG, PNG or WEBP images are allowed.';
                $mime = null;
            }
        }
    }

    if (!$errors && $mime !== null) {
        $imageFile = bin2hex(random_bytes(16)) . '.' . $allowed[$mime];
        $imagePath = __DIR__ . '/uploads/' . $imageFile;
        if (!move_uploaded_file($file['tmp_name'], $imagePath)) {
            $errors[] = 'The image could not be saved.';
            $imageFile = null;
            $imagePath = null;
        }
    }

    // ---- Save to database ----
    if (!$errors) {
        try {
            $stmt = $pdo->prepare(
                'UPDATE Course
                 SET CourseCode = :code,
                     CourseName = :name,
                     MainImage = COALESCE(:image, MainImage)
                 WHERE CourseID = :id'
            );
            $stmt->execute([
                'code'  => $code,
                'name'  => $name,
                'image' => $imageFile, // NULL keeps the current image
                'id'    => $id,
            ]);

            // Remove the old file after the new one is saved
            if ($imageFile !== null && !empty($record['MainImage'])) {
                $oldPath = __DIR__ . '/uploads/' . basename($record['MainImage']);
                if (is_file($oldPath)) {
                    unlink($oldPath);
                }
            }

            header('Location: index.php');
            exit;
        } catch (PDOException $e) {
            if ($imagePath !== null && is_file($imagePath)) {
                unlink($imagePath);
            }
            error_log($e->getMessage());
            $errors[] = 'The record could not be saved. Please try again.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Edit Course</title>
  <link rel="stylesheet" href="workshop.css">
</head>
<body>
  <main class="content-section">
    <h2>Edit Course</h2>

    <?php if ($errors): ?>
      <ul class="errors">
        <?php foreach ($errors as $error): ?>
          <li><?= htmlspecialchars($error) ?></li>
        <?php endforeach; ?>
      </ul>
    <?php endif; ?>

    <form method="post" enctype="multipart/form-data">
      <label for="code">Course code</label>
      <input type="text" id="code" name="code"
             value="<?= htmlspecialchars($code) ?>">

      <label for="name">Course name</label>
      <input type="text" id="name" name="name"
             value="<?= htmlspecialchars($name) ?>">

      <?php if (!empty($record['MainImage'])): ?>
        <p>Current image:<br>
          <img src="uploads/<?= rawurlencode($record['MainImage']) ?>"
               alt="" width="120">
        </p>
      <?php endif; ?>

      <label for="file">Replace image (JPG, PNG or WEBP, maximum 2 MB)</label>
      <input type="file" id="file" name="file"
             accept="image/jpeg,image/png,image/webp">

      <button type="submit">Save changes</button>
      <a href="index.php">Cancel</a>
    </form>
  </main>
</body>
</html>