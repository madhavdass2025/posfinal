<?php
require_once '../../includes/header.php';

$message = '';
$purchase_id = isset($_GET['purchase_id']) ? (int)$_GET['purchase_id'] : 0;
$purchase_items = [];

if ($purchase_id > 0) {
    // Fetch items for the given purchase that can be returned
    $sql = "SELECT pi.product_id, p.name, pi.quantity, pi.rate
            FROM purchase_items pi
            JOIN products p ON pi.product_id = p.id
            WHERE pi.purchase_id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $purchase_id);
    $stmt->execute();
    $result = $stmt->get_result();
    while($row = $result->fetch_assoc()) {
        $purchase_items[] = $row;
    }
    $stmt->close();
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $return_purchase_id = $_POST['purchase_id'];
    $return_date = $_POST['return_date'];
    $notes = $_POST['notes'];
    $return_items = $_POST['return_items'];
    $total_return_amount = 0;

    $conn->begin_transaction();
    try {
        // Calculate total return amount first
        foreach ($return_items as $product_id => $details) {
            if ((int)$details['quantity'] > 0) {
                $total_return_amount += (int)$details['quantity'] * (float)$details['rate'];
            }
        }

        if ($total_return_amount <= 0) {
            throw new Exception("No items selected for return.");
        }

        // 1. Insert into purchase_returns
        $sql_return = "INSERT INTO purchase_returns (purchase_id, return_date, total_amount, notes) VALUES (?, ?, ?, ?)";
        $stmt_return = $conn->prepare($sql_return);
        $stmt_return->bind_param("isds", $return_purchase_id, $return_date, $total_return_amount, $notes);
        $stmt_return->execute();
        $return_id = $stmt_return->insert_id;

        // 2. Insert into purchase_return_items and update stock
        $sql_item = "INSERT INTO purchase_return_items (return_id, product_id, quantity, rate, total) VALUES (?, ?, ?, ?, ?)";
        $stmt_item = $conn->prepare($sql_item);
        $sql_stock = "UPDATE products SET stock = stock - ? WHERE id = ?";
        $stmt_stock = $conn->prepare($sql_stock);

        foreach ($return_items as $product_id => $details) {
            $return_quantity = (int)$details['quantity'];
            if ($return_quantity > 0) {
                $rate = (float)$details['rate'];
                $total = $return_quantity * $rate;

                // Insert item
                $stmt_item->bind_param("iiidd", $return_id, $product_id, $return_quantity, $rate, $total);
                $stmt_item->execute();

                // Update stock (decrease stock on purchase return)
                $stmt_stock->bind_param("ii", $return_quantity, $product_id);
                $stmt_stock->execute();
            }
        }

        $conn->commit();
        $message = '<div class="alert alert-success">Purchase return processed successfully!</div>';
        $purchase_items = []; // Clear items after successful return

    } catch (Exception $e) {
        $conn->rollback();
        $message = '<div class="alert alert-danger">Error processing return: ' . $e->getMessage() . '</div>';
    }
}

?>

<h2>New Purchase Return</h2>

<?php echo $message; ?>

<form action="purchase_return.php" method="get" class="form-inline" style="margin-bottom: 20px;">
    <div class="form-group">
        <label for="purchase_id">Enter Purchase ID to find items to return:</label>
        <input type="number" name="purchase_id" id="purchase_id" value="<?php echo $purchase_id; ?>" required>
    </div>
    <button type="submit" class="btn">Find Purchase</button>
</form>

<?php if (!empty($purchase_items)): ?>
<form action="purchase_return.php" method="post">
    <input type="hidden" name="purchase_id" value="<?php echo $purchase_id; ?>">
    <div class="form-group">
        <label for="return_date">Return Date</label>
        <input type="date" name="return_date" id="return_date" value="<?php echo date('Y-m-d'); ?>" required>
    </div>

    <h4>Items to Return</h4>
    <table>
        <thead>
            <tr>
                <th>Product Name</th>
                <th>Purchased Qty</th>
                <th>Rate</th>
                <th>Return Qty</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($purchase_items as $item): ?>
            <tr>
                <td><?php echo htmlspecialchars($item['name']); ?></td>
                <td><?php echo $item['quantity']; ?></td>
                <td><?php echo number_format($item['rate'], 2); ?></td>
                <td>
                    <input type="number" name="return_items[<?php echo $item['product_id']; ?>][quantity]" min="0" max="<?php echo $item['quantity']; ?>" value="0" class="return-qty">
                    <input type="hidden" name="return_items[<?php echo $item['product_id']; ?>][rate]" value="<?php echo $item['rate']; ?>">
                </td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>

    <div class="form-group" style="margin-top: 20px;">
        <label for="notes">Notes / Reason for Return</label>
        <textarea name="notes" id="notes" class="form-control" rows="3"></textarea>
    </div>

    <button type="submit" class="btn">Process Return</button>
</form>
<?php elseif ($purchase_id > 0): ?>
    <div class="alert alert-warning">No items found for this purchase ID, or items have already been returned.</div>
<?php endif; ?>


<?php require_once '../../includes/footer.php'; ?>
