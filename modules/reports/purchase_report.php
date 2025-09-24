<?php
require_once '../../includes/header.php';

$from_date = isset($_GET['from_date']) ? $_GET['from_date'] : date('Y-m-01');
$to_date = isset($_GET['to_date']) ? $_GET['to_date'] : date('Y-m-d');

$purchases_data = [];
$total_purchase_amount = 0;

if (isset($_GET['from_date'])) {
    $sql = "SELECT p.id, p.bill_no, p.purchase_date, s.name as supplier_name, p.total_amount
            FROM purchases p
            JOIN suppliers s ON p.supplier_id = s.id
            WHERE p.purchase_date BETWEEN ? AND ?
            ORDER BY p.purchase_date ASC";

    $stmt = $conn->prepare($sql);
    $stmt->bind_param("ss", $from_date, $to_date);
    $stmt->execute();
    $result = $stmt->get_result();
    while($row = $result->fetch_assoc()) {
        $purchases_data[] = $row;
        $total_purchase_amount += $row['total_amount'];
    }
    $stmt->close();
}
?>
<style>
    .report-summary { display: flex; gap: 20px; margin-bottom: 20px; }
    .summary-box { flex: 1; padding: 20px; background: #f2f2f2; border-radius: 5px; text-align: center; }
    .summary-box h3 { margin: 0 0 10px 0; color: #555; }
    .summary-box p { font-size: 1.5em; font-weight: bold; color: #4CAF50; margin: 0; }
    @media print {
        .no-print { display: none; }
        body * { visibility: hidden; }
        .printable-area, .printable-area * { visibility: visible; }
        .printable-area { position: absolute; left: 0; top: 0; width: 100%; }
    }
</style>

<h2>Purchase Report</h2>

<form action="purchase_report.php" method="get" class="no-print" style="margin-bottom: 20px; display: flex; align-items: center; gap: 10px;">
    <label for="from_date">From:</label>
    <input type="date" name="from_date" required value="<?php echo htmlspecialchars($from_date); ?>">
    <label for="to_date">To:</label>
    <input type="date" name="to_date" required value="<?php echo htmlspecialchars($to_date); ?>">
    <button type="submit" class="btn">Generate Report</button>
    <button type="button" onclick="window.print();" class="btn btn-secondary">Print Report</button>
</form>

<div class="printable-area">
    <h3>Report for <?php echo htmlspecialchars($from_date); ?> to <?php echo htmlspecialchars($to_date); ?></h3>

    <div class="report-summary">
        <div class="summary-box">
            <h3>Total Purchase Amount</h3>
            <p>&#8377; <?php echo number_format($total_purchase_amount, 2); ?></p>
        </div>
    </div>

    <h4>Detailed Purchase List</h4>
    <table>
        <thead>
            <tr>
                <th>Purchase ID</th>
                <th>Bill #</th>
                <th>Date</th>
                <th>Supplier</th>
                <th>Total Amount</th>
            </tr>
        </thead>
        <tbody>
            <?php if (!empty($purchases_data)): ?>
                <?php foreach ($purchases_data as $purchase): ?>
                <tr>
                    <td><?php echo $purchase['id']; ?></td>
                    <td><?php echo htmlspecialchars($purchase['bill_no']); ?></td>
                    <td><?php echo $purchase['purchase_date']; ?></td>
                    <td><?php echo htmlspecialchars($purchase['supplier_name']); ?></td>
                    <td><?php echo number_format($purchase['total_amount'], 2); ?></td>
                </tr>
                <?php endforeach; ?>
            <?php else: ?>
                <tr><td colspan="5">No purchases found for the selected period.</td></tr>
            <?php endif; ?>
        </tbody>
    </table>
</div>

<?php require_once '../../includes/footer.php'; ?>
