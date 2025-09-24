<?php
require_once '../../includes/header.php';

$purchase_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($purchase_id <= 0) {
    echo "<h2>Invalid Purchase ID</h2>";
    require_once '../../includes/footer.php';
    exit;
}

// Fetch purchase master details
$sql_master = "SELECT p.id, p.bill_no, p.purchase_date, p.total_amount, s.name AS supplier_name, s.address AS supplier_address, s.phone AS supplier_phone
               FROM purchases p
               JOIN suppliers s ON p.supplier_id = s.id
               WHERE p.id = ?";
$stmt_master = $conn->prepare($sql_master);
$stmt_master->bind_param("i", $purchase_id);
$stmt_master->execute();
$result_master = $stmt_master->get_result();
$purchase = $result_master->fetch_assoc();

// Fetch purchase item details
$sql_items = "SELECT pi.quantity, pi.rate, pi.total, pr.name AS product_name
              FROM purchase_items pi
              JOIN products pr ON pi.product_id = pr.id
              WHERE pi.purchase_id = ?";
$stmt_items = $conn->prepare($sql_items);
$stmt_items->bind_param("i", $purchase_id);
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
    .purchase-details { border: 1px solid #ccc; padding: 20px; border-radius: 5px; }
    .purchase-details h3 { border-bottom: 1px solid #eee; padding-bottom: 10px; }
    .details-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 20px; }
</style>

<div class="printable-area">
    <h2>Purchase Details</h2>

    <?php if ($purchase): ?>
    <div class="purchase-details">
        <div class="details-grid">
            <div>
                <h3>Supplier Information</h3>
                <p>
                    <strong>Supplier:</strong> <?php echo htmlspecialchars($purchase['supplier_name']); ?><br>
                    <strong>Address:</strong> <?php echo htmlspecialchars($purchase['supplier_address']); ?><br>
                    <strong>Phone:</strong> <?php echo htmlspecialchars($purchase['supplier_phone']); ?>
                </p>
            </div>
            <div>
                <h3>Purchase Information</h3>
                <p>
                    <strong>Purchase ID:</strong> <?php echo $purchase['id']; ?><br>
                    <strong>Bill No:</strong> <?php echo htmlspecialchars($purchase['bill_no']); ?><br>
                    <strong>Date:</strong> <?php echo $purchase['purchase_date']; ?>
                </p>
            </div>
        </div>

        <h3>Items Purchased</h3>
        <table>
            <thead>
                <tr>
                    <th>Product Name</th>
                    <th>Quantity</th>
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
                    <th colspan="3" style="text-align:right;">Grand Total:</th>
                    <th><?php echo number_format($purchase['total_amount'], 2); ?></th>
                </tr>
            </tfoot>
        </table>
    </div>
    <?php else: ?>
        <div class="alert alert-danger">Purchase not found.</div>
    <?php endif; ?>
</div>

<div class="no-print" style="margin-top: 20px; text-align: right;">
    <button onclick="window.print();" class="btn">Print</button>
    <a href="view_purchases.php" class="btn btn-secondary">Back to Purchases</a>
</div>


<?php
$stmt_master->close();
$stmt_items->close();
require_once '../../includes/footer.php';
?>
