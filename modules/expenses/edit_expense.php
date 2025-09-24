<?php
require_once '../../includes/header.php';

$message = '';
$expense = null;
$expense_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($expense_id > 0) {
    $stmt = $conn->prepare("SELECT * FROM expenses WHERE id = ?");
    $stmt->bind_param("i", $expense_id);
    $stmt->execute();
    $result = $stmt->get_result();
    if ($result->num_rows === 1) {
        $expense = $result->fetch_assoc();
    } else {
        $message = '<div class="alert alert-danger">Expense not found.</div>';
    }
    $stmt->close();
} else {
    $message = '<div class="alert alert-danger">Invalid expense ID.</div>';
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $expense_date = $_POST['expense_date'];
    $category = $_POST['category'];
    $amount = $_POST['amount'];
    $description = !empty($_POST['description']) ? $_POST['description'] : null;

    $sql = "UPDATE expenses SET expense_date = ?, category = ?, amount = ?, description = ? WHERE id = ?";

    $stmt = $conn->prepare($sql);
    $stmt->bind_param("ssdsi", $expense_date, $category, $amount, $description, $expense_id);

    if ($stmt->execute()) {
        header("Location: view_expenses.php?message=updated");
        exit();
    } else {
        $message = '<div class="alert alert-danger">Error: ' . $stmt->error . '</div>';
    }
    $stmt->close();
}
?>

<h2>Edit Expense</h2>

<?php echo $message; ?>

<?php if ($expense): ?>
<form action="edit_expense.php?id=<?php echo $expense_id; ?>" method="post">
    <div class="form-group">
        <label for="expense_date">Expense Date</label>
        <input type="date" id="expense_date" name="expense_date" required value="<?php echo $expense['expense_date']; ?>">
    </div>
    <div class="form-group">
        <label for="category">Category</label>
        <input type="text" id="category" name="category" required value="<?php echo htmlspecialchars($expense['category']); ?>">
    </div>
    <div class="form-group">
        <label for="amount">Amount</label>
        <input type="number" id="amount" name="amount" step="0.01" required value="<?php echo $expense['amount']; ?>">
    </div>
    <div class="form-group">
        <label for="description">Description</label>
        <textarea id="description" name="description"><?php echo htmlspecialchars($expense['description']); ?></textarea>
    </div>
    <button type="submit" class="btn">Update Expense</button>
    <a href="view_expenses.php" class="btn btn-secondary">Cancel</a>
</form>
<?php endif; ?>

<?php require_once '../../includes/footer.php'; ?>
