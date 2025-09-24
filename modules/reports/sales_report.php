<?php
require_once '../../includes/header.php';

$from_date = isset($_GET['from_date']) ? $_GET['from_date'] : date('Y-m-01');
$to_date = isset($_GET['to_date']) ? $_GET['to_date'] : date('Y-m-d');

$sales_data = [];
$summary = ['total_revenue' => 0, 'total_sub' => 0, 'total_gst' => 0];

if (isset($_GET['from_date'])) {
    $sql = "SELECT s.invoice_no, s.sale_date, c.name as customer_name, s.sub_total, s.total_gst, s.grand_total
            FROM sales s
            JOIN customers c ON s.customer_id = c.id
            WHERE s.sale_date BETWEEN ? AND ?
            ORDER BY s.sale_date ASC";

    $stmt = $conn->prepare($sql);
    $stmt->bind_param("ss", $from_date, $to_date);
    $stmt->execute();
    $result = $stmt->get_result();
    while($row = $result->fetch_assoc()) {
        $sales_data[] = $row;
        $summary['total_revenue'] += $row['grand_total'];
        $summary['total_sub'] += $row['sub_total'];
        $summary['total_gst'] += $row['total_gst'];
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

<h2>Sales Report</h2>

<form action="sales_report.php" method="get" class="no-print" style="margin-bottom: 20px; display: flex; align-items: center; gap: 10px;">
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
            <h3>Total Revenue</h3>
            <p>&#8377; <?php echo number_format($summary['total_revenue'], 2); ?></p>
        </div>
        <div class="summary-box">
            <h3>Revenue (before tax)</h3>
            <p>&#8377; <?php echo number_format($summary['total_sub'], 2); ?></p>
        </div>
        <div class="summary-box">
            <h3>Total GST Collected</h3>
            <p>&#8377; <?php echo number_format($summary['total_gst'], 2); ?></p>
        </div>
    </div>

    <h4>Detailed Sales List</h4>
    <table>
        <thead>
            <tr>
                <th>Invoice #</th>
                <th>Date</th>
                <th>Customer</th>
                <th>Sub-Total</th>
                <th>GST</th>
                <th>Grand Total</th>
            </tr>
        </thead>
        <tbody>
            <?php if (!empty($sales_data)): ?>
                <?php foreach ($sales_data as $sale): ?>
                <tr>
                    <td><?php echo htmlspecialchars($sale['invoice_no']); ?></td>
                    <td><?php echo $sale['sale_date']; ?></td>
                    <td><?php echo htmlspecialchars($sale['customer_name']); ?></td>
                    <td><?php echo number_format($sale['sub_total'], 2); ?></td>
                    <td><?php echo number_format($sale['total_gst'], 2); ?></td>
                    <td><?php echo number_format($sale['grand_total'], 2); ?></td>
                </tr>
                <?php endforeach; ?>
            <?php else: ?>
                <tr><td colspan="6">No sales found for the selected period.</td></tr>
            <?php endif; ?>
        </tbody>
    </table>
</div>

<?php require_once '../../includes/footer.php'; ?>
