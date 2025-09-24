<?php
require_once '../../includes/header.php'; // We need the DB connection

// Helper function to convert number to words
function numberToWords(float $number) {
    // ... implementation from a reliable source
    // This is a complex function, for the sake of this example, I'll use a simplified version.
    // A full implementation would handle hundreds, thousands, millions etc.
    $num_formatter = new NumberFormatter("en", NumberFormatter::SPELLOUT);
    return ucwords($num_formatter->format($number));
}

$sale_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if ($sale_id <= 0) {
    die("Invalid Sale ID.");
}

// Fetch data
$company_sql = "SELECT * FROM company_settings WHERE id = 1";
$company_info = $conn->query($company_sql)->fetch_assoc();

$sale_sql = "SELECT s.*, c.name as customer_name, c.address as customer_address FROM sales s JOIN customers c ON s.customer_id = c.id WHERE s.id = ?";
$stmt_sale = $conn->prepare($sale_sql);
$stmt_sale->bind_param("i", $sale_id);
$stmt_sale->execute();
$sale = $stmt_sale->get_result()->fetch_assoc();

$items_sql = "SELECT si.*, p.name as product_name, p.hsn_code FROM sales_items si JOIN products p ON si.product_id = p.id WHERE si.sale_id = ?";
$stmt_items = $conn->prepare($items_sql);
$stmt_items->bind_param("i", $sale_id);
$stmt_items->execute();
$items = $stmt_items->get_result();

?>
<style>
    /* Zoho-like Invoice Styles */
    .invoice-box { max-width: 800px; margin: auto; padding: 30px; border: 1px solid #eee; box-shadow: 0 0 10px rgba(0, 0, 0, .15); font-size: 16px; line-height: 24px; font-family: 'Helvetica Neue', 'Helvetica', Helvetica, Arial, sans-serif; color: #555; }
    .invoice-box table { width: 100%; line-height: inherit; text-align: left; border-collapse: collapse; }
    .invoice-box table td { padding: 5px; vertical-align: top; }
    .invoice-box table tr td:nth-child(n+2) { text-align: right; }
    .invoice-box table tr.top table td { padding-bottom: 20px; }
    .invoice-box table tr.top table td.title { font-size: 45px; line-height: 45px; color: #333; }
    .invoice-box table tr.information table td { padding-bottom: 40px; }
    .invoice-box table tr.heading td { background: #eee; border-bottom: 1px solid #ddd; font-weight: bold; text-align: left; }
    .invoice-box table tr.details td { padding-bottom: 20px; }
    .invoice-box table tr.item td { border-bottom: 1px solid #eee; text-align: left; }
    .invoice-box table tr.item.last td { border-bottom: none; }
    .invoice-box table tr.total td { border-top: 2px solid #eee; font-weight: bold; }
    .invoice-box .text-right { text-align: right; }
    .invoice-box .text-left { text-align: left; }
    @media print {
        .no-print { display: none; }
        .invoice-box { box-shadow: none; border: 0; }
    }
</style>

<div class="invoice-box">
    <table>
        <tr class="top">
            <td colspan="2">
                <table>
                    <tr>
                        <td class="title">
                            <?php if (!empty($company_info['company_logo'])): ?>
                                <img src="<?php echo BASE_URL . 'assets/images/' . $company_info['company_logo']; ?>" style="width:100%; max-width:150px;">
                            <?php else: ?>
                                <?php echo htmlspecialchars($company_info['company_name']); ?>
                            <?php endif; ?>
                        </td>
                        <td class="text-right">
                            Invoice #: <?php echo htmlspecialchars($sale['invoice_no']); ?><br>
                            Created: <?php echo date("F j, Y", strtotime($sale['sale_date'])); ?><br>
                            Due: <?php echo date("F j, Y", strtotime($sale['due_date'])); ?>
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
        <tr class="information">
            <td colspan="2">
                <table>
                    <tr>
                        <td>
                            <?php echo htmlspecialchars($company_info['company_name']); ?><br>
                            <?php echo nl2br(htmlspecialchars($company_info['address'])); ?>
                        </td>
                        <td class="text-right">
                            <strong>Bill To:</strong><br>
                            <?php echo htmlspecialchars($sale['customer_name']); ?><br>
                            <?php echo nl2br(htmlspecialchars($sale['customer_address'])); ?>
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>

    <table>
        <tr class="heading">
            <td>Product</td>
            <td class="text-left">HSN</td>
            <td class="text-center">Qty</td>
            <td class="text-center">Rate</td>
            <td class="text-center">Total</td>
        </tr>
        <?php
        $sub_total_calc = 0;
        while($item = $items->fetch_assoc()):
            $line_total = $item['quantity'] * $item['rate'] * (1 - $item['discount']/100);
            $sub_total_calc += $line_total;
        ?>
        <tr class="item">
            <td class="text-left"><?php echo htmlspecialchars($item['product_name']); ?></td>
            <td class="text-left"><?php echo htmlspecialchars($item['hsn_code']); ?></td>
            <td class="text-center"><?php echo $item['quantity']; ?></td>
            <td class="text-right"><?php echo number_format($item['rate'], 2); ?></td>
            <td class="text-right"><?php echo number_format($item['total'], 2); ?></td>
        </tr>
        <?php endwhile; ?>
    </table>

    <table style="margin-top: 20px;">
        <!-- Totals -->
        <tr>
            <td rowspan="5" style="width: 60%; vertical-align: bottom;">
                <strong>Amount in words:</strong><br>
                <?php echo numberToWords($sale['grand_total']); ?>
            </td>
            <td class="text-right">Sub Total:</td>
            <td class="text-right"><?php echo number_format($sale['sub_total'], 2); ?></td>
        </tr>
        <tr>
            <td class="text-right">Total GST:</td>
            <td class="text-right"><?php echo number_format($sale['total_gst'], 2); ?></td>
        </tr>
        <tr>
            <td class="text-right">Shipping:</td>
            <td class="text-right"><?php echo number_format($sale['shipping_charges'], 2); ?></td>
        </tr>
         <tr>
            <td class="text-right">Adjustment:</td>
            <td class="text-right"><?php echo number_format($sale['adjustment'], 2); ?></td>
        </tr>
        <tr class="total">
            <td class="text-right">Grand Total:</td>
            <td class="text-right"><?php echo number_format($sale['grand_total'], 2); ?></td>
        </tr>
    </table>

    <div style="margin-top: 40px;">
        <?php if(!empty($sale['notes'])): ?>
            <strong>Notes:</strong>
            <p><?php echo nl2br(htmlspecialchars($sale['notes'])); ?></p>
        <?php endif; ?>
        <?php if(!empty($sale['terms'])): ?>
            <strong>Terms & Conditions:</strong>
            <p><?php echo nl2br(htmlspecialchars($sale['terms'])); ?></p>
        <?php endif; ?>
    </div>
</div>

<div class="no-print" style="text-align: center; margin-top: 20px;">
    <button onclick="window.print();" class="btn">Print Invoice</button>
    <a href="sales_entry.php" class="btn btn-secondary">New Sale</a>
    <a href="view_sales.php" class="btn btn-secondary">View All Sales</a>
</div>

<?php require_once '../../includes/footer.php'; ?>
