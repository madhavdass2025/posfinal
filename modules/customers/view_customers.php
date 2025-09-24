<?php
require_once '../../includes/header.php';

// Handle search
$search_term = '';
if (isset($_GET['search'])) {
    $search_term = $_GET['search'];
}
?>

<h2>View Customers</h2>

<div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px;">
    <a href="add_customer.php" class="btn">Add New Customer</a>
    <form action="view_customers.php" method="get" style="display: flex;">
        <input type="text" name="search" placeholder="Search by name or phone..." value="<?php echo htmlspecialchars($search_term); ?>" style="width: 300px; padding: 8px;">
        <button type="submit" class="btn" style="margin-left: 10px;">Search</button>
    </form>
</div>

<table>
    <thead>
        <tr>
            <th>ID</th>
            <th>Name</th>
            <th>Email</th>
            <th>Phone</th>
            <th>Address</th>
            <th>Actions</th>
        </tr>
    </thead>
    <tbody>
        <?php
        $sql = "SELECT * FROM customers";
        if (!empty($search_term)) {
            $sql .= " WHERE name LIKE ? OR phone LIKE ?";
            $stmt = $conn->prepare($sql);
            $like_search_term = "%" . $search_term . "%";
            $stmt->bind_param("ss", $like_search_term, $like_search_term);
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
                echo "<td>" . htmlspecialchars($row['email']) . "</td>";
                echo "<td>" . htmlspecialchars($row['phone']) . "</td>";
                echo "<td>" . htmlspecialchars($row['address']) . "</td>";
                echo '<td>
                        <a href="edit_customer.php?id=' . $row['id'] . '">Edit</a>
                        <a href="delete_customer.php?id=' . $row['id'] . '" onclick="return confirm(\'Are you sure you want to delete this customer?\');">Delete</a>
                      </td>';
                echo "</tr>";
            }
        } else {
            echo "<tr><td colspan='6'>No customers found.</td></tr>";
        }
        $stmt->close();
        ?>
    </tbody>
</table>

<?php require_once '../../includes/footer.php'; ?>
