<?php
require_once '../../includes/header.php';

$message = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $name = $_POST['name'];
    $hsn_code = !empty($_POST['hsn_code']) ? $_POST['hsn_code'] : null;
    $gst_rate = !empty($_POST['gst_rate']) ? $_POST['gst_rate'] : 0.00;
    $expiry_date = !empty($_POST['expiry_date']) ? $_POST['expiry_date'] : null;
    $purchase_price = $_POST['purchase_price'];
    $selling_price = $_POST['selling_price'];
    $reorder_level = !empty($_POST['reorder_level']) ? $_POST['reorder_level'] : 10;
    $stock = 0; // Initial stock is 0, updated via purchases

    $sql = "INSERT INTO products (name, hsn_code, gst_rate, expiry_date, purchase_price, selling_price, reorder_level, stock) VALUES (?, ?, ?, ?, ?, ?, ?, ?)";

    $stmt = $conn->prepare($sql);
    $stmt->bind_param("ssddssii", $name, $hsn_code, $gst_rate, $expiry_date, $purchase_price, $selling_price, $reorder_level, $stock);

    if ($stmt->execute()) {
        $message = '<div class="alert alert-success">Product added successfully!</div>';
    } else {
        $message = '<div class="alert alert-danger">Error: ' . $stmt->error . '</div>';
    }
    $stmt->close();
}
?>

<h2>Add New Product</h2>

<?php echo $message; ?>

<form action="add_product.php" method="post">
    <div class="form-group">
        <label for="name">Product Name</label>
        <input type="text" id="name" name="name" required>
    </div>
    <div class="form-group">
        <label for="hsn_code">HSN Code</label>
        <input type="text" id="hsn_code" name="hsn_code">
    </div>
    <div class="form-group">
        <label for="gst_rate">GST Rate (%)</label>
        <input type="number" id="gst_rate" name="gst_rate" step="0.01" min="0">
    </div>
    <div class="form-group">
        <label for="expiry_date">Expiry Date</label>
        <input type="date" id="expiry_date" name="expiry_date">
    </div>
    <div class="form-group">
        <label for="purchase_price">Purchase Price</label>
        <input type="number" id="purchase_price" name="purchase_price" step="0.01" required>
    </div>
    <div class="form-group">
        <label for="selling_price">Selling Price</label>
        <input type="number" id="selling_price" name="selling_price" step="0.01" required>
    </div>
    <div class="form-group">
        <label for="reorder_level">Re-order Level</label>
        <input type="number" id="reorder_level" name="reorder_level" value="10">
    </div>
    <button type="submit" class="btn">Add Product</button>
</form>

<?php require_once '../../includes/footer.php'; ?>
