<?php
session_start();

// Must be logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: index.php"); exit;
}

// Pointed to your updated database file
$db  = new SQLite3('expense_tracker.db');
$uid = $_SESSION['user_id'];

// Handle update submit
if (isset($_POST['update_expense'])) {
    $stmt = $db->prepare("UPDATE expenses SET amount=:amt, category=:cat, description=:desc, date=:date WHERE id=:id AND user_id=:uid");
    $stmt->bindValue(':amt',  (float)$_POST['amount']);
    $stmt->bindValue(':cat',  $_POST['category']);
    $stmt->bindValue(':desc', $_POST['description']);
    $stmt->bindValue(':date', $_POST['date']);
    $stmt->bindValue(':id',   (int)$_POST['expense_id']);
    $stmt->bindValue(':uid',  $uid);
    $stmt->execute();
    header("Location: index.php"); exit;
}

// Fetch the expense
if (!isset($_GET['id'])) {
    header("Location: index.php"); exit;
}

$stmt = $db->prepare("SELECT * FROM expenses WHERE id=:id AND user_id=:uid");
$stmt->bindValue(':id',  (int)$_GET['id']);
$stmt->bindValue(':uid', $uid);
$expense = $stmt->execute()->fetchArray(SQLITE3_ASSOC);

if (!$expense) {
    header("Location: index.php"); exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Expense</title>
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body { font-family: Arial, sans-serif; background: #f5f5f5; color: #333; font-size: 15px; }
        .wrap { width: 95%; max-width: 500px; margin: 50px auto; }
        .header { background: #2c3e50; color: white; padding: 14px 20px; border-radius: 6px; display: flex; justify-content: space-between; align-items: center; margin-bottom: 24px; }
        .header h1 { font-size: 18px; }
        .header a  { color: white; background: #e74c3c; padding: 6px 13px; border-radius: 4px; text-decoration: none; font-size: 13px; }
        .box { background: white; border: 1px solid #ddd; border-radius: 6px; padding: 24px; }
        .box h2 { font-size: 16px; margin-bottom: 18px; color: #2c3e50; }
        label { display: block; font-size: 13px; color: #555; margin-bottom: 4px; }
        input, select, textarea { width: 100%; padding: 9px 11px; border: 1px solid #ccc; border-radius: 4px; font-size: 14px; margin-bottom: 14px; font-family: Arial, sans-serif; }
        input:focus, select:focus, textarea:focus { outline: none; border-color: #2c3e50; }
        textarea { resize: vertical; height: 70px; }
        .btn { padding: 9px 18px; border: none; border-radius: 4px; cursor: pointer; font-size: 14px; text-decoration: none; display: inline-block; }
        .btn-dark  { background: #2c3e50; color: white; }
        .btn-dark:hover { background: #3d5166; }
        .btn-grey  { background: #ccc; color: #333; margin-left: 8px; }
        .btn-grey:hover { background: #bbb; }
    </style>
</head>
<body>

<div class="wrap">
    <div class="header">
        <h1>Edit Expense</h1>
        <a href="index.php">← Back</a>
    </div>

    <div class="box">
        <h2>Update details</h2>
        <form method="POST">
            <input type="hidden" name="expense_id" value="<?= $expense['id'] ?>">

            <label>Amount ($)</label>
            <input type="number" step="0.01" min="0" name="amount" value="<?= $expense['amount'] ?>" required>

            <label>Category</label>
            <select name="category" required>
                <?php foreach (['Food','Transport','Shopping','Bills','Health','Other'] as $cat): ?>
                    <option value="<?= $cat ?>" <?= $expense['category'] === $cat ? 'selected' : '' ?>>
                        <?= $cat ?>
                    </option>
                <?php endforeach; ?>
            </select>

            <label>Date</label>
            <input type="date" name="date" value="<?= $expense['date'] ?>" required>

            <label>Description</label>
            <textarea name="description"><?= htmlspecialchars($expense['description']) ?></textarea>

            <button class="btn btn-dark" type="submit" name="update_expense">Update</button>
            <a class="btn btn-grey" href="index.php">Cancel</a>
        </form>
    </div>
</div>

</body>
</html>