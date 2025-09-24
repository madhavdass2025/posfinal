<?php
require_once '../../includes/header.php';
?>

<h2>View Sales Returns</h2>

<table>
    <thead>
        <tr>
            <th>Return ID</th>
            <th>Original Invoice #</th>
            <th>Customer</th>
            <th>Return Date</th>
            <th>Amount Returned</th>
            <th>Actions</th>
        </tr>
    </thead>
    <tbody>
        <?php
        $sql = "SELECT sr.id, sr.return_date, sr.total_amount, s.invoice_no, c.name as customer_name
                FROM sales_returns sr
                JOIN sales s ON sr.sale_id = s.id
                JOIN customers c ON s.customer_id = c.id
                ORDER BY sr.return_date DESC, sr.id DESC";

        $result = $conn->query($sql);

        if ($result->num_rows > 0) {
            while ($row = $result->fetch_assoc()) {
                echo "<tr>";
                echo "<td>" . $row['id'] . "</td>";
                echo "<td>" . htmlspecialchars($row['invoice_no']) . "</td>";
                echo "<td>" . htmlspecialchars($row['customer_name']) . "</td>";
                echo "<td>" . $row['return_date'] . "</td>";
                echo "<td>" . number_format($row['total_amount'], 2) . "</td>";
                echo '<td>
                        <a href="sales_return_details.php?id=' . $row['id'] . '" class="btn btn-secondary">View Details</a>
                      </td>';
                echo "</tr>";
            }
        } else {
            echo "<tr><td colspan='6'>No sales returns found.</td></tr>";
        }
        $conn->close();
        ?>
    </tbody>
</table>

<?php require_once '../../includes/footer.php'; ?>
