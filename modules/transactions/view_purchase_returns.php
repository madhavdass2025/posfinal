<?php
require_once '../../includes/header.php';
?>

<h2>View Purchase Returns</h2>

<table>
    <thead>
        <tr>
            <th>Return ID</th>
            <th>Original Purchase ID</th>
            <th>Supplier</th>
            <th>Return Date</th>
            <th>Amount Returned</th>
            <th>Actions</th>
        </tr>
    </thead>
    <tbody>
        <?php
        $sql = "SELECT pr.id, pr.purchase_id, pr.return_date, pr.total_amount, s.name as supplier_name
                FROM purchase_returns pr
                JOIN purchases p ON pr.purchase_id = p.id
                JOIN suppliers s ON p.supplier_id = s.id
                ORDER BY pr.return_date DESC, pr.id DESC";

        $result = $conn->query($sql);

        if ($result->num_rows > 0) {
            while ($row = $result->fetch_assoc()) {
                echo "<tr>";
                echo "<td>" . $row['id'] . "</td>";
                echo "<td>" . $row['purchase_id'] . "</td>";
                echo "<td>" . htmlspecialchars($row['supplier_name']) . "</td>";
                echo "<td>" . $row['return_date'] . "</td>";
                echo "<td>" . number_format($row['total_amount'], 2) . "</td>";
                echo '<td>
                        <a href="purchase_return_details.php?id=' . $row['id'] . '" class="btn btn-secondary">View Details</a>
                      </td>';
                echo "</tr>";
            }
        } else {
            echo "<tr><td colspan='6'>No purchase returns found.</td></tr>";
        }
        $conn->close();
        ?>
    </tbody>
</table>

<?php require_once '../../includes/footer.php'; ?>
