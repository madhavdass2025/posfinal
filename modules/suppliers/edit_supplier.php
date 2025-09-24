<?php
require_once '../../includes/header.php';

$message = '';
$supplier = null;
$supplier_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($supplier_id > 0) {
    // Fetch the supplier details
    $stmt = $conn->prepare("SELECT * FROM suppliers WHERE id = ?");
    $stmt->bind_param("i", $supplier_id);
    $stmt->execute();
    $result = $stmt->get_result();
    if ($result->num_rows === 1) {
        $supplier = $result->fetch_assoc();
    } else {
        $message = '<div class="alert alert-danger">Supplier not found.</div>';
    }
    $stmt->close();
} else {
    $message = '<div class="alert alert-danger">Invalid supplier ID.</div>';
}


if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $name = $_POST['name'];
    $email = !empty($_POST['email']) ? $_POST['email'] : null;
    $phone = $_POST['phone'];
    $address = !empty($_POST['address']) ? $_POST['address'] : null;

    $sql = "UPDATE suppliers SET name = ?, email = ?, phone = ?, address = ? WHERE id = ?";

    $stmt = $conn->prepare($sql);
    $stmt->bind_param("ssssi", $name, $email, $phone, $address, $supplier_id);

    if ($stmt->execute()) {
        header("Location: view_suppliers.php?message=updated");
        exit();
    } else {
        $message = '<div class="alert alert-danger">Error: ' . $stmt->error . '</div>';
    }
    $stmt->close();
}

?>

<h2>Edit Supplier</h2>

<?php echo $message; ?>

<?php if ($supplier): ?>
<form action="edit_supplier.php?id=<?php echo $supplier_id; ?>" method="post">
    <div class="form-group">
        <label for="name">Supplier Name</label>
        <input type="text" id="name" name="name" required value="<?php echo htmlspecialchars($supplier['name']); ?>">
    </div>
    <div class="form-group">
        <label for="email">Email</label>
        <input type="email" id="email" name="email" value="<?php echo htmlspecialchars($supplier['email']); ?>">
    </div>
    <div class="form-group">
        <label for="phone">Phone</label>
        <input type="text" id="phone" name="phone" required value="<?php echo htmlspecialchars($supplier['phone']); ?>">
    </div>
    <div class="form-group">
        <label for="address">Address</label>
        <textarea id="address" name="address"><?php echo htmlspecialchars($supplier['address']); ?></textarea>
    </div>
    <button type="submit" class="btn">Update Supplier</button>
    <a href="view_suppliers.php" class="btn btn-secondary">Cancel</a>
</form>
<?php endif; ?>

<?php require_once '../../includes/footer.php'; ?>
