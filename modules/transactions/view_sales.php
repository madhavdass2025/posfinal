<?php
require_once '../../includes/header.php';
?>

<h2>View Sales</h2>

<table>
    <thead>
        <tr>
            <th>Invoice #</th>
            <th>Customer</th>
            <th>Sale Date</th>
            <th>Grand Total</th>
            <th>Actions</th>
        </tr>
    </thead>
    <tbody>
        <?php
        $sql = "SELECT s.id, s.invoice_no, c.name AS customer_name, s.sale_date, s.grand_total
                FROM sales s
                JOIN customers c ON s.customer_id = c.id
                ORDER BY s.sale_date DESC, s.id DESC";

        $result = $conn->query($sql);

        if ($result->num_rows > 0) {
            while ($row = $result->fetch_assoc()) {
                echo "<tr>";
                echo "<td>" . htmlspecialchars($row['invoice_no']) . "</td>";
                echo "<td>" . htmlspecialchars($row['customer_name']) . "</td>";
                echo "<td>" . $row['sale_date'] . "</td>";
                echo "<td>" . number_format($row['grand_total'], 2) . "</td>";
                echo '<td>
                        <a href="print_bill.php?id=' . $row['id'] . '" class="btn" target="_blank">View / Print Bill</a>
                      </td>';
                echo "</tr>";
            }
        } else {
            echo "<tr><td colspan='5'>No sales found.</td></tr>";
        }
        $conn->close();
        ?>
    </tbody>
</table>

<?php require_once '../../includes/footer.php'; ?>
