<?php
require_once '../../includes/header.php';

// Filtering logic
$where_clause = '';
$params = [];
$types = '';

$from_date = isset($_GET['from_date']) ? $_GET['from_date'] : '';
$to_date = isset($_GET['to_date']) ? $_GET['to_date'] : '';

if (!empty($from_date) && !empty($to_date)) {
    $where_clause = ' WHERE expense_date BETWEEN ? AND ?';
    $params[] = $from_date;
    $params[] = $to_date;
    $types .= 'ss';
}
?>

<h2>Expenses Daybook</h2>

<div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px;">
    <a href="add_expense.php" class="btn">Add New Expense</a>
    <form action="view_expenses.php" method="get" style="display: flex; align-items: center; gap: 10px;">
        <label for="from_date">From:</label>
        <input type="date" name="from_date" value="<?php echo htmlspecialchars($from_date); ?>">
        <label for="to_date">To:</label>
        <input type="date" name="to_date" value="<?php echo htmlspecialchars($to_date); ?>">
        <button type="submit" class="btn">Filter</button>
    </form>
</div>

<table>
    <thead>
        <tr>
            <th>ID</th>
            <th>Date</th>
            <th>Category</th>
            <th>Amount</th>
            <th>Description</th>
            <th>Actions</th>
        </tr>
    </thead>
    <tbody>
        <?php
        $sql = "SELECT * FROM expenses" . $where_clause . " ORDER BY expense_date DESC";
        $stmt = $conn->prepare($sql);

        if (!empty($params)) {
            $stmt->bind_param($types, ...$params);
        }

        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows > 0) {
            while ($row = $result->fetch_assoc()) {
                echo "<tr>";
                echo "<td>" . $row['id'] . "</td>";
                echo "<td>" . $row['expense_date'] . "</td>";
                echo "<td>" . htmlspecialchars($row['category']) . "</td>";
                echo "<td>" . number_format($row['amount'], 2) . "</td>";
                echo "<td>" . htmlspecialchars($row['description']) . "</td>";
                echo '<td>
                        <a href="edit_expense.php?id=' . $row['id'] . '">Edit</a>
                        <a href="delete_expense.php?id=' . $row['id'] . '" onclick="return confirm(\'Are you sure you want to delete this expense?\');">Delete</a>
                      </td>';
                echo "</tr>";
            }
        } else {
            echo "<tr><td colspan='6'>No expenses found.</td></tr>";
        }
        $stmt->close();
        ?>
    </tbody>
</table>

<?php require_once '../../includes/footer.php'; ?>
