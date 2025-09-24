<?php
require_once '../../includes/header.php';

// Handle search
$search_term = '';
if (isset($_GET['search'])) {
    $search_term = $_GET['search'];
}
?>

<h2>View Products</h2>

<div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px;">
    <a href="add_product.php" class="btn">Add New Product</a>
    <form action="view_products.php" method="get" style="display: flex;">
        <input type="text" name="search" placeholder="Search by product name..." value="<?php echo htmlspecialchars($search_term); ?>" style="width: 300px; padding: 8px;">
        <button type="submit" class="btn" style="margin-left: 10px;">Search</button>
    </form>
</div>

<table>
    <thead>
        <tr>
            <th>ID</th>
            <th>Name</th>
            <th>HSN Code</th>
            <th>GST (%)</th>
            <th>Expiry Date</th>
            <th>Stock</th>
            <th>Purchase Price</th>
            <th>Selling Price</th>
            <th>Actions</th>
        </tr>
    </thead>
    <tbody>
        <?php
        $sql = "SELECT * FROM products";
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
                echo "<tr>";
                echo "<td>" . $row['id'] . "</td>";
                echo "<td>" . htmlspecialchars($row['name']) . "</td>";
                echo "<td>" . htmlspecialchars($row['hsn_code']) . "</td>";
                echo "<td>" . $row['gst_rate'] . "</td>";
                echo "<td>" . ($row['expiry_date'] ? $row['expiry_date'] : 'N/A') . "</td>";
                echo "<td>" . $row['stock'] . "</td>";
                echo "<td>" . $row['purchase_price'] . "</td>";
                echo "<td>" . $row['selling_price'] . "</td>";
                echo '<td>
                        <a href="edit_product.php?id=' . $row['id'] . '">Edit</a>
                        <a href="delete_product.php?id=' . $row['id'] . '" onclick="return confirm(\'Are you sure you want to delete this product?\');">Delete</a>
                      </td>';
                echo "</tr>";
            }
        } else {
            echo "<tr><td colspan='9'>No products found.</td></tr>";
        }
        $stmt->close();
        ?>
    </tbody>
</table>

<?php require_once '../../includes/footer.php'; ?>
