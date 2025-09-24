<?php
require_once '../../includes/header.php';

$message = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $expense_date = $_POST['expense_date'];
    $category = $_POST['category'];
    $amount = $_POST['amount'];
    $description = !empty($_POST['description']) ? $_POST['description'] : null;

    $sql = "INSERT INTO expenses (expense_date, category, amount, description) VALUES (?, ?, ?, ?)";

    $stmt = $conn->prepare($sql);
    $stmt->bind_param("ssds", $expense_date, $category, $amount, $description);

    if ($stmt->execute()) {
        $message = '<div class="alert alert-success">Expense added successfully!</div>';
    } else {
        $message = '<div class="alert alert-danger">Error: ' . $stmt->error . '</div>';
    }
    $stmt->close();
}
?>

<h2>Add New Expense</h2>

<?php echo $message; ?>

<form action="add_expense.php" method="post">
    <div class="form-group">
        <label for="expense_date">Expense Date</label>
        <input type="date" id="expense_date" name="expense_date" required value="<?php echo date('Y-m-d'); ?>">
    </div>
    <div class="form-group">
        <label for="category">Category</label>
        <input type="text" id="category" name="category" required placeholder="e.g., Rent, Utilities, Supplies">
    </div>
    <div class="form-group">
        <label for="amount">Amount</label>
        <input type="number" id="amount" name="amount" step="0.01" required>
    </div>
    <div class="form-group">
        <label for="description">Description</label>
        <textarea id="description" name="description"></textarea>
    </div>
    <button type="submit" class="btn">Add Expense</button>
</form>

<?php require_once '../../includes/footer.php'; ?>
