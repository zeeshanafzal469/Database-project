<?php
session_start();
// Pointed to your updated database file
$db = new SQLite3('expense_tracker.db');

$db->exec("CREATE TABLE IF NOT EXISTS users (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    username TEXT UNIQUE,
    password TEXT
)");

$db->exec("CREATE TABLE IF NOT EXISTS expenses (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    user_id INTEGER,
    amount REAL,
    category TEXT,
    description TEXT,
    date TEXT
)");

$error = '';
$success = '';

// Register
if (isset($_POST['register'])) {
    $username = trim($_POST['username']);
    $password = password_hash($_POST['password'], PASSWORD_DEFAULT);
    
    // Check if username already exists to prevent crashes
    $check = $db->prepare("SELECT id FROM users WHERE username = :u");
    $check->bindValue(':u', $username);
    if ($check->execute()->fetchArray()) {
        $error = "Username already taken.";
    } else {
        $stmt = $db->prepare("INSERT INTO users(username,password) VALUES(:u,:p)");
        $stmt->bindValue(':u', $username);
        $stmt->bindValue(':p', $password);
        $stmt->execute();
        $success = "Registration successful! You can now log in.";
    }
}

// Login
if (isset($_POST['login'])) {
    $username = trim($_POST['username']);
    $password = $_POST['password'];
    $stmt = $db->prepare("SELECT * FROM users WHERE username = :u");
    $stmt->bindValue(':u', $username);
    $user = $stmt->execute()->fetchArray(SQLITE3_ASSOC);
    if ($user && password_verify($password, $user['password'])) {
        $_SESSION['user_id']  = $user['id'];
        $_SESSION['username'] = $user['username'];
        header("Location: index.php"); exit;
    } else {
        $error = "Wrong username or password.";
    }
}

// Logout
if (isset($_GET['logout'])) {
    session_destroy();
    header("Location: index.php"); exit;
}

if (isset($_SESSION['user_id'])) {
    $uid = $_SESSION['user_id'];

    // Add
    if (isset($_POST['add_expense'])) {
        $stmt = $db->prepare("INSERT INTO expenses(user_id,amount,category,description,date) VALUES(:uid,:amt,:cat,:desc,:date)");
        $stmt->bindValue(':uid',  $uid);
        $stmt->bindValue(':amt',  (float)$_POST['amount']);
        $stmt->bindValue(':cat',  $_POST['category']);
        $stmt->bindValue(':desc', $_POST['description']);
        $stmt->bindValue(':date', $_POST['date']);
        $stmt->execute();
        header("Location: index.php"); exit;
    }

    // Delete
    if (isset($_GET['delete'])) {
        $stmt = $db->prepare("DELETE FROM expenses WHERE id=:id AND user_id=:uid");
        $stmt->bindValue(':id',  (int)$_GET['delete']);
        $stmt->bindValue(':uid', $uid);
        $stmt->execute();
        header("Location: index.php"); exit;
    }

    $expenses = $db->query("SELECT * FROM expenses WHERE user_id=$uid ORDER BY date DESC");
    $total    = $db->querySingle("SELECT SUM(amount) FROM expenses WHERE user_id=$uid") ?? 0;
    $count    = $db->querySingle("SELECT COUNT(*) FROM expenses WHERE user_id=$uid") ?? 0;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Expense Tracker</title>
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body { font-family: Arial, sans-serif; background: #f5f5f5; color: #333; font-size: 15px; }
        .wrap { width: 95%; max-width: 900px; margin: 30px auto; }
        .header { background: #2c3e50; color: white; padding: 16px 20px; border-radius: 6px; display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px; }
        .header h1 { font-size: 20px; }
        .header p  { font-size: 13px; margin-top: 2px; opacity: 0.8; }
        .header a  { color: white; background: #e74c3c; padding: 7px 14px; border-radius: 4px; text-decoration: none; font-size: 13px; }
        .stats { display: flex; gap: 16px; margin-bottom: 20px; }
        .stat-box { flex: 1; background: white; border: 1px solid #ddd; border-radius: 6px; padding: 16px; text-align: center; }
        .stat-box .label { font-size: 12px; color: #888; text-transform: uppercase; }
        .stat-box .value { font-size: 22px; font-weight: bold; color: #2c3e50; margin-top: 4px; }
        .box { background: white; border: 1px solid #ddd; border-radius: 6px; padding: 20px; margin-bottom: 20px; }
        .box h2 { font-size: 16px; margin-bottom: 16px; color: #2c3e50; }
        label { display: block; font-size: 13px; color: #555; margin-bottom: 4px; }
        input, select, textarea { width: 100%; padding: 9px 11px; border: 1px solid #ccc; border-radius: 4px; font-size: 14px; margin-bottom: 14px; font-family: Arial, sans-serif; }
        input:focus, select:focus, textarea:focus { outline: none; border-color: #2c3e50; }
        textarea { resize: vertical; height: 70px; }
        .form-row { display: flex; gap: 14px; }
        .form-row > div { flex: 1; }
        .btn { padding: 9px 18px; border: none; border-radius: 4px; cursor: pointer; font-size: 14px; text-decoration: none; display: inline-block; }
        .btn-dark  { background: #2c3e50; color: white; }
        .btn-dark:hover { background: #3d5166; }
        .btn-green { background: #27ae60; color: white; }
        .btn-green:hover { background: #219150; }
        .btn-gap   { margin-left: 8px; }
        table { width: 100%; border-collapse: collapse; }
        th { background: #2c3e50; color: white; padding: 10px 12px; text-align: left; font-size: 13px; }
        td { padding: 10px 12px; border-bottom: 1px solid #eee; font-size: 14px; }
        tr:last-child td { border-bottom: none; }
        tr:hover td { background: #fafafa; }
        .td-amount { font-weight: bold; }
        .act-edit   { color: #2980b9; text-decoration: none; margin-right: 8px; font-size: 13px; }
        .act-delete { color: #e74c3c; text-decoration: none; font-size: 13px; }
        .act-edit:hover   { text-decoration: underline; }
        .act-delete:hover { text-decoration: underline; }
        .auth-wrap { width: 100%; max-width: 400px; margin: 80px auto; background: white; border: 1px solid #ddd; border-radius: 6px; padding: 30px; }
        .auth-wrap h1 { font-size: 20px; margin-bottom: 6px; color: #2c3e50; }
        .auth-wrap p  { font-size: 13px; color: #888; margin-bottom: 20px; }
        .msg { padding: 10px 14px; border-radius: 4px; margin-bottom: 16px; font-size: 14px; }
        .msg-success { background: #d4edda; color: #155724; border: 1px solid #c3e6cb; }
        .msg-error   { background: #f8d7da; color: #721c24; border: 1px solid #f5c6cb; }
        .no-data { text-align: center; color: #aaa; padding: 24px; font-size: 14px; }
    </style>
</head>
<body>

<?php if (!isset($_SESSION['user_id'])): ?>

    <div class="auth-wrap">
        <h1>Expense Tracker</h1>

        <?php if (isset($_GET['page']) && $_GET['page'] === 'register'): ?>

            <p>Create a new account</p>

            <?php if (!empty($success)): ?><div class="msg msg-success"><?= $success ?></div><?php endif; ?>
            <?php if (!empty($error)):   ?><div class="msg msg-error"><?= $error ?></div><?php endif; ?>

            <form method="POST">
                <label>Username</label>
                <input type="text" name="username" required autofocus>
                <label>Password</label>
                <input type="password" name="password" required>
                <button class="btn btn-dark" type="submit" name="register">Register</button>
                <a class="btn btn-green btn-gap" href="index.php">Back to Login</a>
            </form>

        <?php else: ?>

            <p>Sign in to your account</p>

            <?php if (!empty($error)): ?><div class="msg msg-error"><?= $error ?></div><?php endif; ?>

            <form method="POST">
                <label>Username</label>
                <input type="text" name="username" required autofocus>
                <label>Password</label>
                <input type="password" name="password" required>
                <button class="btn btn-dark" type="submit" name="login">Login</button>
                <a class="btn btn-green btn-gap" href="index.php?page=register">Register</a>
            </form>

        <?php endif; ?>
    </div>

<?php else: ?>

    <div class="wrap">

        <div class="header">
            <div>
                <h1>Expense Tracker</h1>
                <p>Welcome, <?= htmlspecialchars($_SESSION['username']) ?></p>
            </div>
            <a href="?logout=1">Logout</a>
        </div>

        <div class="stats">
            <div class="stat-box">
                <div class="label">Total Spent</div>
                <div class="value">$<?= number_format($total, 2) ?></div>
            </div>
            <div class="stat-box">
                <div class="label">Transactions</div>
                <div class="value"><?= $count ?></div>
            </div>
        </div>

        <div class="box">
            <h2>Add Expense</h2>
            <form method="POST">
                <div class="form-row">
                    <div>
                        <label>Amount ($)</label>
                        <input type="number" step="0.01" min="0" name="amount" placeholder="0.00" required>
                    </div>
                    <div>
                        <label>Category</label>
                        <select name="category" required>
                            <option value="">Select</option>
                            <?php foreach (['Food','Transport','Shopping','Bills','Health','Other'] as $cat): ?>
                                <option value="<?= $cat ?>"><?= $cat ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div>
                        <label>Date</label>
                        <input type="date" name="date" value="<?= date('Y-m-d') ?>" required>
                    </div>
                </div>
                <label>Description</label>
                <textarea name="description" placeholder="Optional note..."></textarea>
                <button class="btn btn-dark" type="submit" name="add_expense">Add Expense</button>
            </form>
        </div>

        <div class="box">
            <h2>Expense History</h2>
            <table>
                <thead>
                    <tr>
                        <th>Date</th>
                        <th>Category</th>
                        <th>Description</th>
                        <th>Amount</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    $hasRows = false;
                    while ($row = $expenses->fetchArray(SQLITE3_ASSOC)):
                        $hasRows = true;
                    ?>
                    <tr>
                        <td><?= htmlspecialchars($row['date']) ?></td>
                        <td><?= htmlspecialchars($row['category']) ?></td>
                        <td><?= $row['description'] ? htmlspecialchars($row['description']) : '—' ?></td>
                        <td class="td-amount">$<?= number_format($row['amount'], 2) ?></td>
                        <td>
                            <a class="act-edit" href="edit.php?id=<?= $row['id'] ?>">Edit</a>
                            <a class="act-delete" href="?delete=<?= $row['id'] ?>"
                               onclick="return confirm('Delete this expense?')">Delete</a>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                    <?php if (!$hasRows): ?>
                    <tr><td colspan="5" class="no-data">No expenses yet. Add one above.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

    </div>

<?php endif; ?>

</body>
</html>