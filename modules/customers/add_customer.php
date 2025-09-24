<?php
require_once '../../includes/header.php';

$message = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $name = $_POST['name'];
    $email = !empty($_POST['email']) ? $_POST['email'] : null;
    $phone = $_POST['phone'];
    $address = !empty($_POST['address']) ? $_POST['address'] : null;

    $sql = "INSERT INTO customers (name, email, phone, address) VALUES (?, ?, ?, ?)";

    $stmt = $conn->prepare($sql);
    $stmt->bind_param("ssss", $name, $email, $phone, $address);

    if ($stmt->execute()) {
        $message = '<div class="alert alert-success">Customer added successfully!</div>';
    } else {
        $message = '<div class="alert alert-danger">Error: ' . $stmt->error . '</div>';
    }
    $stmt->close();
}
?>

<h2>Add New Customer</h2>

<?php echo $message; ?>

<form action="add_customer.php" method="post">
    <div class="form-group">
        <label for="name">Customer Name</label>
        <input type="text" id="name" name="name" required>
    </div>
    <div class="form-group">
        <label for="email">Email</label>
        <input type="email" id="email" name="email">
    </div>
    <div class="form-group">
        <label for="phone">Phone</label>
        <input type="text" id="phone" name="phone" required>
    </div>
    <div class="form-group">
        <label for="address">Address</label>
        <textarea id="address" name="address"></textarea>
    </div>
    <button type="submit" class="btn">Add Customer</button>
</form>

<?php require_once '../../includes/footer.php'; ?>
