<?php
require_once '../../includes/header.php';

$return_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($return_id <= 0) {
    echo "<h2>Invalid Sales Return ID</h2>";
    require_once '../../includes/footer.php';
    exit;
}

// Fetch return master details
$sql_master = "SELECT sr.id, sr.return_date, sr.total_amount, sr.notes, s.invoice_no, c.name as customer_name
               FROM sales_returns sr
               JOIN sales s ON sr.sale_id = s.id
               JOIN customers c ON s.customer_id = c.id
               WHERE sr.id = ?";
$stmt_master = $conn->prepare($sql_master);
$stmt_master->bind_param("i", $return_id);
$stmt_master->execute();
$result_master = $stmt_master->get_result();
$return_master = $result_master->fetch_assoc();

// Fetch return item details
$sql_items = "SELECT sri.quantity, sri.rate, sri.total, p.name AS product_name
              FROM sales_return_items sri
              JOIN products p ON sri.product_id = p.id
              WHERE sri.return_id = ?";
$stmt_items = $conn->prepare($sql_items);
$stmt_items->bind_param("i", $return_id);
$stmt_items->execute();
$result_items = $stmt_items->get_result();
?>
<style>
    @media print {
        body * { visibility: hidden; }
        .printable-area, .printable-area * { visibility: visible; }
        .printable-area { position: absolute; left: 0; top: 0; width: 100%; }
        .no-print { display: none; }
    }
    .details-box { border: 1px solid #ccc; padding: 20px; border-radius: 5px; }
</style>

<div class="printable-area">
    <h2>Sales Return Details</h2>

    <?php if ($return_master): ?>
    <div class="details-box">
        <p>
            <strong>Return ID:</strong> <?php echo $return_master['id']; ?><br>
            <strong>Return Date:</strong> <?php echo $return_master['return_date']; ?><br>
            <strong>Original Invoice #:</strong> <?php echo htmlspecialchars($return_master['invoice_no']); ?><br>
            <strong>Customer:</strong> <?php echo htmlspecialchars($return_master['customer_name']); ?>
        </p>

        <h3>Items Returned</h3>
        <table>
            <thead>
                <tr>
                    <th>Product Name</th>
                    <th>Quantity Returned</th>
                    <th>Rate</th>
                    <th>Total</th>
                </tr>
            </thead>
            <tbody>
                <?php while($item = $result_items->fetch_assoc()): ?>
                <tr>
                    <td><?php echo htmlspecialchars($item['product_name']); ?></td>
                    <td><?php echo $item['quantity']; ?></td>
                    <td><?php echo number_format($item['rate'], 2); ?></td>
                    <td><?php echo number_format($item['total'], 2); ?></td>
                </tr>
                <?php endwhile; ?>
            </tbody>
            <tfoot>
                <tr>
                    <th colspan="3" style="text-align:right;">Total Amount Returned:</th>
                    <th><?php echo number_format($return_master['total_amount'], 2); ?></th>
                </tr>
            </tfoot>
        </table>

        <?php if(!empty($return_master['notes'])): ?>
            <div style="margin-top: 20px;">
                <strong>Notes:</strong>
                <p><?php echo nl2br(htmlspecialchars($return_master['notes'])); ?></p>
            </div>
        <?php endif; ?>
    </div>
    <?php else: ?>
        <div class="alert alert-danger">Sales return not found.</div>
    <?php endif; ?>
</div>

<div class="no-print" style="margin-top: 20px; text-align: right;">
    <button onclick="window.print();" class="btn">Print</button>
    <a href="view_sales_returns.php" class="btn btn-secondary">Back to Sales Returns</a>
</div>

<?php
$stmt_master->close();
$stmt_items->close();
require_once '../../includes/footer.php';
?>
