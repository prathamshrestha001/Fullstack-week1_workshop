<?php
require __DIR__ . '/connect.php';

$errors = [];
$code = '';
$name = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $code = trim($_POST['code'] ?? '');
    $name = trim($_POST['name'] ?? '');

    if ($code === '' || mb_strlen($code) > 10) {
        $errors[] = 'Course code is required (maximum 10 characters).';
    }
    if ($name === '' || mb_strlen($name) > 100) {
        $errors[] = 'Course name is required (maximum 100 characters).';
    }

    // CourseCode is UNIQUE, so check for a duplicate first
    if (!$errors) {
        $check = $pdo->prepare('SELECT COUNT(*) FROM Course WHERE CourseCode = :code');
        $check->execute(['code' => $code]);
        if ($check->fetchColumn() > 0) {
            $errors[] = 'That course code already exists.';
        }
    }

    if (!$errors) {
        try {
            $stmt = $pdo->prepare(
                'INSERT INTO Course (CourseCode, CourseName) VALUES (:code, :name)'
            );
            $stmt->execute(['code' => $code, 'name' => $name]);
            header('Location: index.php');
            exit;
        } catch (PDOException $e) {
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
  <title>Add Course</title>
  <link rel="stylesheet" href="workshop.css">
</head>
<body>
  <main class="content-section">
    <h2>Add Course</h2>

    <?php if ($errors): ?>
      <ul class="errors">
        <?php foreach ($errors as $error): ?>
          <li><?= htmlspecialchars($error) ?></li>
        <?php endforeach; ?>
      </ul>
    <?php endif; ?>

    <form method="post">
      <label for="code">Course code</label>
      <input type="text" id="code" name="code"
             value="<?= htmlspecialchars($code) ?>">

      <label for="name">Course name</label>
      <input type="text" id="name" name="name"
             value="<?= htmlspecialchars($name) ?>">

      <button type="submit">Add</button>
      <a href="index.php">Cancel</a>
    </form>
  </main>
</body>
</html>