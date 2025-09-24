<?php
require_once '../../includes/header.php';

$message = '';
$product = null;
$product_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($product_id > 0) {
    // Fetch the product details
    $stmt = $conn->prepare("SELECT * FROM products WHERE id = ?");
    $stmt->bind_param("i", $product_id);
    $stmt->execute();
    $result = $stmt->get_result();
    if ($result->num_rows === 1) {
        $product = $result->fetch_assoc();
    } else {
        $message = '<div class="alert alert-danger">Product not found.</div>';
    }
    $stmt->close();
} else {
    $message = '<div class="alert alert-danger">Invalid product ID.</div>';
}


if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $name = $_POST['name'];
    $hsn_code = !empty($_POST['hsn_code']) ? $_POST['hsn_code'] : null;
    $gst_rate = !empty($_POST['gst_rate']) ? $_POST['gst_rate'] : 0.00;
    $expiry_date = !empty($_POST['expiry_date']) ? $_POST['expiry_date'] : null;
    $purchase_price = $_POST['purchase_price'];
    $selling_price = $_POST['selling_price'];
    $reorder_level = !empty($_POST['reorder_level']) ? $_POST['reorder_level'] : 10;

    $sql = "UPDATE products SET name = ?, hsn_code = ?, gst_rate = ?, expiry_date = ?, purchase_price = ?, selling_price = ?, reorder_level = ? WHERE id = ?";

    $stmt = $conn->prepare($sql);
    $stmt->bind_param("ssddsiii", $name, $hsn_code, $gst_rate, $expiry_date, $purchase_price, $selling_price, $reorder_level, $product_id);

    if ($stmt->execute()) {
        // Redirect to view page after successful update
        header("Location: view_products.php?message=updated");
        exit();
    } else {
        $message = '<div class="alert alert-danger">Error: ' . $stmt->error . '</div>';
    }
    $stmt->close();
}

?>

<h2>Edit Product</h2>

<?php echo $message; ?>

<?php if ($product): ?>
<form action="edit_product.php?id=<?php echo $product_id; ?>" method="post">
    <div class="form-group">
        <label for="name">Product Name</label>
        <input type="text" id="name" name="name" required value="<?php echo htmlspecialchars($product['name']); ?>">
    </div>
    <div class="form-group">
        <label for="hsn_code">HSN Code</label>
        <input type="text" id="hsn_code" name="hsn_code" value="<?php echo htmlspecialchars($product['hsn_code']); ?>">
    </div>
    <div class="form-group">
        <label for="gst_rate">GST Rate (%)</label>
        <input type="number" id="gst_rate" name="gst_rate" step="0.01" min="0" value="<?php echo $product['gst_rate']; ?>">
    </div>
    <div class="form-group">
        <label for="expiry_date">Expiry Date</label>
        <input type="date" id="expiry_date" name="expiry_date" value="<?php echo $product['expiry_date']; ?>">
    </div>
    <div class="form-group">
        <label for="purchase_price">Purchase Price</label>
        <input type="number" id="purchase_price" name="purchase_price" step="0.01" required value="<?php echo $product['purchase_price']; ?>">
    </div>
    <div class="form-group">
        <label for="selling_price">Selling Price</label>
        <input type="number" id="selling_price" name="selling_price" step="0.01" required value="<?php echo $product['selling_price']; ?>">
    </div>
    <div class="form-group">
        <label for="reorder_level">Re-order Level</label>
        <input type="number" id="reorder_level" name="reorder_level" value="<?php echo $product['reorder_level']; ?>">
    </div>
    <button type="submit" class="btn">Update Product</button>
    <a href="view_products.php" class="btn btn-secondary">Cancel</a>
</form>
<?php endif; ?>

<?php require_once '../../includes/footer.php'; ?>
