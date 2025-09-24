<?php
require_once '../../includes/header.php';

$message = '';
$invoice_no = isset($_GET['invoice_no']) ? trim($_GET['invoice_no']) : '';
$sale_id = 0;
$sale_items = [];

if (!empty($invoice_no)) {
    // Find sale_id from invoice_no
    $stmt_find = $conn->prepare("SELECT id FROM sales WHERE invoice_no = ?");
    $stmt_find->bind_param("s", $invoice_no);
    $stmt_find->execute();
    $result_find = $stmt_find->get_result();
    if ($result_find->num_rows > 0) {
        $sale_id = $result_find->fetch_assoc()['id'];

        // Fetch items for the given sale
        $sql = "SELECT si.product_id, p.name, si.quantity, si.rate
                FROM sales_items si
                JOIN products p ON si.product_id = p.id
                WHERE si.sale_id = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("i", $sale_id);
        $stmt->execute();
        $result = $stmt->get_result();
        while($row = $result->fetch_assoc()) {
            $sale_items[] = $row;
        }
        $stmt->close();
    } else {
        $message = '<div class="alert alert-danger">Invoice number not found.</div>';
    }
    $stmt_find->close();
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $return_sale_id = $_POST['sale_id'];
    $return_date = $_POST['return_date'];
    $notes = $_POST['notes'];
    $return_items = $_POST['return_items'];
    $total_return_amount = 0;

    $conn->begin_transaction();
    try {
        foreach ($return_items as $product_id => $details) {
            if ((int)$details['quantity'] > 0) {
                $total_return_amount += (int)$details['quantity'] * (float)$details['rate'];
            }
        }

        if ($total_return_amount <= 0) {
            throw new Exception("No items selected for return.");
        }

        // 1. Insert into sales_returns
        $sql_return = "INSERT INTO sales_returns (sale_id, return_date, total_amount, notes) VALUES (?, ?, ?, ?)";
        $stmt_return = $conn->prepare($sql_return);
        $stmt_return->bind_param("isds", $return_sale_id, $return_date, $total_return_amount, $notes);
        $stmt_return->execute();
        $return_id = $stmt_return->insert_id;

        // 2. Insert into sales_return_items and update stock
        $sql_item = "INSERT INTO sales_return_items (return_id, product_id, quantity, rate, total) VALUES (?, ?, ?, ?, ?)";
        $stmt_item = $conn->prepare($sql_item);
        $sql_stock = "UPDATE products SET stock = stock + ? WHERE id = ?";
        $stmt_stock = $conn->prepare($sql_stock);

        foreach ($return_items as $product_id => $details) {
            $return_quantity = (int)$details['quantity'];
            if ($return_quantity > 0) {
                $rate = (float)$details['rate'];
                $total = $return_quantity * $rate;

                $stmt_item->bind_param("iiidd", $return_id, $product_id, $return_quantity, $rate, $total);
                $stmt_item->execute();

                // Update stock (increase stock on sales return)
                $stmt_stock->bind_param("ii", $return_quantity, $product_id);
                $stmt_stock->execute();
            }
        }

        $conn->commit();
        $message = '<div class="alert alert-success">Sales return processed successfully!</div>';
        $sale_items = []; // Clear items after successful return

    } catch (Exception $e) {
        $conn->rollback();
        $message = '<div class="alert alert-danger">Error processing return: ' . $e->getMessage() . '</div>';
    }
}
?>

<h2>New Sales Return</h2>

<?php echo $message; ?>

<form action="sales_return.php" method="get" class="form-inline" style="margin-bottom: 20px;">
    <div class="form-group">
        <label for="invoice_no">Enter Invoice Number to find items to return:</label>
        <input type="text" name="invoice_no" id="invoice_no" value="<?php echo htmlspecialchars($invoice_no); ?>" required>
    </div>
    <button type="submit" class="btn">Find Invoice</button>
</form>

<?php if (!empty($sale_items)): ?>
<form action="sales_return.php" method="post">
    <input type="hidden" name="sale_id" value="<?php echo $sale_id; ?>">
    <div class="form-group">
        <label for="return_date">Return Date</label>
        <input type="date" name="return_date" id="return_date" value="<?php echo date('Y-m-d'); ?>" required>
    </div>

    <h4>Items to Return</h4>
    <table>
        <thead>
            <tr>
                <th>Product Name</th>
                <th>Sold Qty</th>
                <th>Rate</th>
                <th>Return Qty</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($sale_items as $item): ?>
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
<?php elseif (!empty($invoice_no)): ?>
    <div class="alert alert-warning">No items found for this invoice number.</div>
<?php endif; ?>

<?php require_once '../../includes/footer.php'; ?>
