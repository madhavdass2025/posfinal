<?php
require_once '../../includes/header.php';

$message = '';
$customer = null;
$customer_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($customer_id > 0) {
    // Fetch the customer details
    $stmt = $conn->prepare("SELECT * FROM customers WHERE id = ?");
    $stmt->bind_param("i", $customer_id);
    $stmt->execute();
    $result = $stmt->get_result();
    if ($result->num_rows === 1) {
        $customer = $result->fetch_assoc();
    } else {
        $message = '<div class="alert alert-danger">Customer not found.</div>';
    }
    $stmt->close();
} else {
    $message = '<div class="alert alert-danger">Invalid customer ID.</div>';
}


if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $name = $_POST['name'];
    $email = !empty($_POST['email']) ? $_POST['email'] : null;
    $phone = $_POST['phone'];
    $address = !empty($_POST['address']) ? $_POST['address'] : null;

    $sql = "UPDATE customers SET name = ?, email = ?, phone = ?, address = ? WHERE id = ?";

    $stmt = $conn->prepare($sql);
    $stmt->bind_param("ssssi", $name, $email, $phone, $address, $customer_id);

    if ($stmt->execute()) {
        header("Location: view_customers.php?message=updated");
        exit();
    } else {
        $message = '<div class="alert alert-danger">Error: ' . $stmt->error . '</div>';
    }
    $stmt->close();
}

?>

<h2>Edit Customer</h2>

<?php echo $message; ?>

<?php if ($customer): ?>
<form action="edit_customer.php?id=<?php echo $customer_id; ?>" method="post">
    <div class="form-group">
        <label for="name">Customer Name</label>
        <input type="text" id="name" name="name" required value="<?php echo htmlspecialchars($customer['name']); ?>">
    </div>
    <div class="form-group">
        <label for="email">Email</label>
        <input type="email" id="email" name="email" value="<?php echo htmlspecialchars($customer['email']); ?>">
    </div>
    <div class="form-group">
        <label for="phone">Phone</label>
        <input type="text" id="phone" name="phone" required value="<?php echo htmlspecialchars($customer['phone']); ?>">
    </div>
    <div class="form-group">
        <label for="address">Address</label>
        <textarea id="address" name="address"><?php echo htmlspecialchars($customer['address']); ?></textarea>
    </div>
    <button type="submit" class="btn">Update Customer</button>
    <a href="view_customers.php" class="btn btn-secondary">Cancel</a>
</form>
<?php endif; ?>

<?php require_once '../../includes/footer.php'; ?>
