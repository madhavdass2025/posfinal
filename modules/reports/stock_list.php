<?php
require_once '../../includes/header.php';

// Handle search
$search_term = isset($_GET['search']) ? $_GET['search'] : '';
?>

<h2>Stock List & Reorder Alerts</h2>

<div style="display: flex; justify-content: flex-end; align-items: center; margin-bottom: 20px;">
    <form action="stock_list.php" method="get" style="display: flex;">
        <input type="text" name="search" placeholder="Search by product name..." value="<?php echo htmlspecialchars($search_term); ?>" style="width: 300px; padding: 8px;">
        <button type="submit" class="btn" style="margin-left: 10px;">Search</button>
    </form>
</div>

<style>
    .status-ok { background-color: #e8f5e9; } /* Light Green */
    .status-low { background-color: #fff3e0; } /* Light Orange */
    .status-out { background-color: #ffebee; color: #c62828; font-weight: bold; } /* Light Red */
</style>

<table>
    <thead>
        <tr>
            <th>Product ID</th>
            <th>Product Name</th>
            <th>Current Stock</th>
            <th>Re-order Level</th>
            <th>Status</th>
        </tr>
    </thead>
    <tbody>
        <?php
        $sql = "SELECT id, name, stock, reorder_level FROM products";
        if (!empty($search_term)) {
            $sql .= " WHERE name LIKE ?";
            $stmt = $conn->prepare($sql);
            $like_search_term = "%" . $search_term . "%";
            $stmt->bind_param("s", $like_search_term);
        } else {
            $stmt = $conn->prepare($sql);
        }

        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows > 0) {
            while ($row = $result->fetch_assoc()) {
                $status = 'OK';
                $class = 'status-ok';
                if ($row['stock'] <= 0) {
                    $status = 'Out of Stock';
                    $class = 'status-out';
                } elseif ($row['stock'] <= $row['reorder_level']) {
                    $status = 'Low Stock';
                    $class = 'status-low';
                }

                echo "<tr class='{$class}'>";
                echo "<td>" . $row['id'] . "</td>";
                echo "<td>" . htmlspecialchars($row['name']) . "</td>";
                echo "<td>" . $row['stock'] . "</td>";
                echo "<td>" . $row['reorder_level'] . "</td>";
                echo "<td>" . $status . "</td>";
                echo "</tr>";
            }
        } else {
            echo "<tr><td colspan='5'>No products found.</td></tr>";
        }
        $stmt->close();
        ?>
    </tbody>
</table>

<?php require_once '../../includes/footer.php'; ?>
