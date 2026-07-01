<?php
require_once 'includes/db.php';
require_once 'includes/auth.php';
require_once 'includes/upload_handler.php';

requireLogin();
$user_id = currentUserId();

$error = "";
$success = "";

// ---------- Handle Add Expense ----------
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_expense'])) {
    $category_id = $_POST['category_id'] ?? '';
    $amount = $_POST['amount'] ?? '';
    $expense_date = $_POST['expense_date'] ?? '';
    $description = trim($_POST['description'] ?? '');

    if ($category_id === '' || $amount === '' || $expense_date === '') {
        $error = "Category, amount, and date are required.";
    } elseif (!is_numeric($amount) || $amount <= 0) {
        $error = "Please enter a valid amount.";
    } else {
        try {
            $invoiceFile = handleInvoiceUpload('invoice_file', 'uploads/');

            $stmt = $conn->prepare("INSERT INTO expenses (user_id, category_id, amount, expense_date, description, invoice_file) VALUES (?, ?, ?, ?, ?, ?)");
            $stmt->bind_param("iidsss", $user_id, $category_id, $amount, $expense_date, $description, $invoiceFile);

            if ($stmt->execute()) {
                $success = "Expense added successfully!";
            } else {
                $error = "Failed to add expense. Please try again.";
            }
            $stmt->close();
        } catch (Exception $e) {
            $error = $e->getMessage();
        }
    }
}

// ---------- Handle Delete Expense ----------
if (isset($_GET['delete'])) {
    $expense_id = intval($_GET['delete']);

    // Get invoice file to delete it from disk too
    $stmt = $conn->prepare("SELECT invoice_file FROM expenses WHERE id = ? AND user_id = ?");
    $stmt->bind_param("ii", $expense_id, $user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    if ($row = $result->fetch_assoc()) {
        if ($row['invoice_file'] && file_exists('uploads/' . $row['invoice_file'])) {
            unlink('uploads/' . $row['invoice_file']);
        }
    }
    $stmt->close();

    $del = $conn->prepare("DELETE FROM expenses WHERE id = ? AND user_id = ?");
    $del->bind_param("ii", $expense_id, $user_id);
    $del->execute();
    $del->close();

    header("Location: dashboard.php");
    exit();
}

// ---------- Fetch categories ----------
$categories = $conn->query("SELECT id, name FROM categories ORDER BY name ASC");

// ---------- Filters ----------
$filter_category = $_GET['filter_category'] ?? '';
$filter_month = $_GET['filter_month'] ?? '';

$query = "SELECT e.id, e.amount, e.expense_date, e.description, e.invoice_file, c.name AS category_name
          FROM expenses e
          LEFT JOIN categories c ON e.category_id = c.id
          WHERE e.user_id = ?";
$params = [$user_id];
$types = "i";

if ($filter_category !== '') {
    $query .= " AND e.category_id = ?";
    $params[] = $filter_category;
    $types .= "i";
}

if ($filter_month !== '') {
    $query .= " AND DATE_FORMAT(e.expense_date, '%Y-%m') = ?";
    $params[] = $filter_month;
    $types .= "s";
}

$query .= " ORDER BY e.expense_date DESC, e.id DESC";

$stmt = $conn->prepare($query);
$stmt->bind_param($types, ...$params);
$stmt->execute();
$expenses = $stmt->get_result();

// ---------- Summary calculations ----------
$todaySql = $conn->prepare("SELECT COALESCE(SUM(amount),0) AS total FROM expenses WHERE user_id = ? AND expense_date = CURDATE()");
$todaySql->bind_param("i", $user_id);
$todaySql->execute();
$todayTotal = $todaySql->get_result()->fetch_assoc()['total'];

$monthSql = $conn->prepare("SELECT COALESCE(SUM(amount),0) AS total FROM expenses WHERE user_id = ? AND MONTH(expense_date) = MONTH(CURDATE()) AND YEAR(expense_date) = YEAR(CURDATE())");
$monthSql->bind_param("i", $user_id);
$monthSql->execute();
$monthTotal = $monthSql->get_result()->fetch_assoc()['total'];

$allSql = $conn->prepare("SELECT COALESCE(SUM(amount),0) AS total FROM expenses WHERE user_id = ?");
$allSql->bind_param("i", $user_id);
$allSql->execute();
$allTotal = $allSql->get_result()->fetch_assoc()['total'];

// Re-fetch categories for the dropdown filter (since first result set may be consumed)
$categoriesForFilter = $conn->query("SELECT id, name FROM categories ORDER BY name ASC");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - Expense Tracker</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>

    <?php include 'includes/navbar.php'; ?>

    <div class="container">

        <?php if ($error): ?>
            <div class="alert alert-error"><?php echo htmlspecialchars($error); ?></div>
        <?php endif; ?>

        <?php if ($success): ?>
            <div class="alert alert-success"><?php echo htmlspecialchars($success); ?></div>
        <?php endif; ?>

        <!-- Summary Cards -->
        <div class="summary-grid">
            <div class="summary-card today">
                <div class="label">Today's Expenses</div>
                <div class="value">₱<?php echo number_format($todayTotal, 2); ?></div>
            </div>
            <div class="summary-card month">
                <div class="label">This Month</div>
                <div class="value">₱<?php echo number_format($monthTotal, 2); ?></div>
            </div>
            <div class="summary-card total">
                <div class="label">All Time Total</div>
                <div class="value">₱<?php echo number_format($allTotal, 2); ?></div>
            </div>
        </div>

        <!-- Add Expense Form -->
        <div class="panel">
            <h3>Add New Expense</h3>
            <form method="POST" action="dashboard.php" enctype="multipart/form-data">
                <div class="form-row">
                    <div class="form-group">
                        <label for="category_id">Category</label>
                        <select id="category_id" name="category_id" required>
                            <option value="">-- Select Category --</option>
                            <?php while ($cat = $categories->fetch_assoc()): ?>
                                <option value="<?php echo $cat['id']; ?>"><?php echo htmlspecialchars($cat['name']); ?></option>
                            <?php endwhile; ?>
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="amount">Amount (₱)</label>
                        <input type="number" id="amount" name="amount" step="0.01" min="0.01" placeholder="0.00" required>
                    </div>

                    <div class="form-group">
                        <label for="expense_date">Date</label>
                        <input type="date" id="expense_date" name="expense_date" value="<?php echo date('Y-m-d'); ?>" required>
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group" style="grid-column: span 2;">
                        <label for="description">Description (optional)</label>
                        <input type="text" id="description" name="description" placeholder="e.g. Lunch with team">
                    </div>

                    <div class="form-group">
                        <label for="invoice_file">Invoice / Receipt (optional)</label>
                        <input type="file" id="invoice_file" name="invoice_file" accept=".jpg,.jpeg,.png,.pdf">
                    </div>
                </div>

                <button type="submit" name="add_expense" class="btn" style="margin-top:10px; width:auto; padding: 10px 24px;">+ Add Expense</button>
            </form>
        </div>

        <!-- Expense List -->
        <div class="panel">
            <h3>Your Expenses</h3>

            <form method="GET" action="dashboard.php" class="filter-bar">
                <div class="form-group">
                    <label>Filter by Category</label>
                    <select name="filter_category">
                        <option value="">All Categories</option>
                        <?php while ($cat = $categoriesForFilter->fetch_assoc()): ?>
                            <option value="<?php echo $cat['id']; ?>" <?php echo ($filter_category == $cat['id']) ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($cat['name']); ?>
                            </option>
                        <?php endwhile; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label>Filter by Month</label>
                    <input type="month" name="filter_month" value="<?php echo htmlspecialchars($filter_month); ?>">
                </div>

                <div class="form-group">
                    <button type="submit" class="btn btn-sm">Apply Filter</button>
                </div>
                <div class="form-group">
                    <a href="dashboard.php" class="btn btn-sm btn-danger" style="display:inline-block; text-align:center;">Reset</a>
                </div>
            </form>

            <?php if ($expenses->num_rows === 0): ?>
                <div class="empty-state">No expenses found. Add your first expense above!</div>
            <?php else: ?>
                <table>
                    <thead>
                        <tr>
                            <th>Date</th>
                            <th>Category</th>
                            <th>Description</th>
                            <th>Amount</th>
                            <th>Invoice</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while ($row = $expenses->fetch_assoc()): ?>
                            <tr>
                                <td><?php echo date('M d, Y', strtotime($row['expense_date'])); ?></td>
                                <td><span class="badge"><?php echo htmlspecialchars($row['category_name'] ?? 'Uncategorized'); ?></span></td>
                                <td><?php echo $row['description'] ? htmlspecialchars($row['description']) : '<span class="no-invoice">—</span>'; ?></td>
                                <td class="amount-cell">₱<?php echo number_format($row['amount'], 2); ?></td>
                                <td>
                                    <?php if ($row['invoice_file']): ?>
                                        <a class="invoice-link" href="uploads/<?php echo htmlspecialchars($row['invoice_file']); ?>" target="_blank">View File</a>
                                    <?php else: ?>
                                        <span class="no-invoice">No file</span>
                                    <?php endif; ?>
                                </td>
                                <td class="actions-cell">
                                    <a href="dashboard.php?delete=<?php echo $row['id']; ?>"
                                       class="btn btn-sm btn-danger"
                                       onclick="return confirm('Delete this expense?');">Delete</a>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            <?php endif; ?>
        </div>

    </div>

</body>
</html>
