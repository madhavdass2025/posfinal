<?php
require_once '../../includes/header.php';
?>

<h2>View Purchases</h2>

<table>
    <thead>
        <tr>
            <th>Purchase ID</th>
            <th>Supplier</th>
            <th>Bill No.</th>
            <th>Purchase Date</th>
            <th>Total Amount</th>
            <th>Actions</th>
        </tr>
    </thead>
    <tbody>
        <?php
        $sql = "SELECT p.id, s.name AS supplier_name, p.bill_no, p.purchase_date, p.total_amount
                FROM purchases p
                JOIN suppliers s ON p.supplier_id = s.id
                ORDER BY p.purchase_date DESC, p.id DESC";

        $result = $conn->query($sql);

        if ($result->num_rows > 0) {
            while ($row = $result->fetch_assoc()) {
                echo "<tr>";
                echo "<td>" . $row['id'] . "</td>";
                echo "<td>" . htmlspecialchars($row['supplier_name']) . "</td>";
                echo "<td>" . htmlspecialchars($row['bill_no']) . "</td>";
                echo "<td>" . $row['purchase_date'] . "</td>";
                echo "<td>" . number_format($row['total_amount'], 2) . "</td>";
                echo '<td>
                        <a href="purchase_details.php?id=' . $row['id'] . '" class="btn btn-secondary">View Details</a>
                      </td>';
                echo "</tr>";
            }
        } else {
            echo "<tr><td colspan='6'>No purchases found.</td></tr>";
        }
        $conn->close();
        ?>
    </tbody>
</table>

<?php require_once '../../includes/footer.php'; ?>
