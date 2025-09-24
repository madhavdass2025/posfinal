<?php
require_once '../../includes/header.php';

$message = '';

// Fetch customers for the dropdown
$customers_result = $conn->query("SELECT id, name FROM customers ORDER BY name");

// Fetch products for JS
$products_result = $conn->query("SELECT id, name, hsn_code, gst_rate, selling_price, stock FROM products ORDER BY name");
$products = [];
if ($products_result->num_rows > 0) {
    while($row = $products_result->fetch_assoc()) {
        $products[] = $row;
    }
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $customer_id = $_POST['customer_id'];
    $sale_date = $_POST['sale_date'];
    $due_date = !empty($_POST['due_date']) ? $_POST['due_date'] : null;
    $sub_total = $_POST['sub_total'];
    $total_gst = $_POST['total_gst'];
    $shipping_charges = !empty($_POST['shipping_charges']) ? $_POST['shipping_charges'] : 0.00;
    $adjustment = !empty($_POST['adjustment']) ? $_POST['adjustment'] : 0.00;
    $grand_total = $_POST['grand_total'];
    $notes = $_POST['notes'];
    $terms = $_POST['terms'];

    // Generate a unique invoice number (e.g., INV-YYYYMMDD-XXXX)
    $invoice_no = 'INV-' . date('Ymd') . '-' . mt_rand(1000, 9999);

    $conn->begin_transaction();

    try {
        // First, check for sufficient stock for all items
        foreach ($_POST['product_id'] as $key => $product_id) {
            $quantity_sold = (int)$_POST['quantity'][$key];
            $stock_check_stmt = $conn->prepare("SELECT stock FROM products WHERE id = ?");
            $stock_check_stmt->bind_param("i", $product_id);
            $stock_check_stmt->execute();
            $stock_result = $stock_check_stmt->get_result()->fetch_assoc();
            if ($stock_result['stock'] < $quantity_sold) {
                throw new Exception("Insufficient stock for product ID: $product_id. Available: {$stock_result['stock']}, Requested: $quantity_sold");
            }
            $stock_check_stmt->close();
        }

        // Insert into sales table
        $sql_sale = "INSERT INTO sales (customer_id, invoice_no, sale_date, due_date, sub_total, total_gst, shipping_charges, adjustment, grand_total, notes, terms) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
        $stmt_sale = $conn->prepare($sql_sale);
        $stmt_sale->bind_param("isssddddsss", $customer_id, $invoice_no, $sale_date, $due_date, $sub_total, $total_gst, $shipping_charges, $adjustment, $grand_total, $notes, $terms);
        $stmt_sale->execute();
        $sale_id = $stmt_sale->insert_id;

        // Insert into sales_items and update stock
        $sql_item = "INSERT INTO sales_items (sale_id, product_id, quantity, rate, discount, gst, total) VALUES (?, ?, ?, ?, ?, ?, ?)";
        $stmt_item = $conn->prepare($sql_item);

        $sql_stock = "UPDATE products SET stock = stock - ? WHERE id = ?";
        $stmt_stock = $conn->prepare($sql_stock);

        foreach ($_POST['product_id'] as $key => $product_id) {
            $quantity = (int)$_POST['quantity'][$key];
            $rate = (float)$_POST['rate'][$key];
            $discount = (float)$_POST['discount'][$key];
            $gst = (float)$_POST['gst'][$key];
            $total = (float)$_POST['total'][$key];

            $stmt_item->bind_param("iiidddd", $sale_id, $product_id, $quantity, $rate, $discount, $gst, $total);
            $stmt_item->execute();

            $stmt_stock->bind_param("ii", $quantity, $product_id);
            $stmt_stock->execute();
        }

        $conn->commit();

        // Redirect to printable bill
        header("Location: print_bill.php?id=" . $sale_id);
        exit();

    } catch (Exception $e) {
        $conn->rollback();
        $message = '<div class="alert alert-danger">Error processing sale: ' . $e->getMessage() . '</div>';
    }
}
?>

<h2>New Sale / POS</h2>

<?php echo $message; ?>

<form action="sales_entry.php" method="post" id="sales-form">
    <!-- Customer and Date Info -->
    <div style="display: grid; grid-template-columns: 1fr 1fr 1fr; gap: 20px;">
        <div class="form-group">
            <label for="customer_id">Customer</label>
            <select id="customer_id" name="customer_id" required>
                <option value="1">Walk-in Customer</option> <!-- Assuming 1 is a default walk-in customer -->
                <?php while($row = $customers_result->fetch_assoc()): ?>
                <option value="<?php echo $row['id']; ?>"><?php echo htmlspecialchars($row['name']); ?></option>
                <?php endwhile; ?>
            </select>
        </div>
        <div class="form-group">
            <label for="sale_date">Sale Date</label>
            <input type="date" id="sale_date" name="sale_date" required value="<?php echo date('Y-m-d'); ?>">
        </div>
        <div class="form-group">
            <label for="due_date">Due Date</label>
            <input type="date" id="due_date" name="due_date">
        </div>
    </div>

    <!-- Items Table -->
    <h3>Sale Items</h3>
    <table id="sales-items-table">
        <thead>
            <tr>
                <th>Product</th>
                <th>HSN</th>
                <th>Qty</th>
                <th>Rate</th>
                <th>Discount (%)</th>
                <th>GST Amount</th>
                <th>Total</th>
                <th>Action</th>
            </tr>
        </thead>
        <tbody></tbody>
    </table>
    <button type="button" class="btn" id="add-row-btn" style="margin-top: 10px;">Add Item</button>

    <!-- Totals Section -->
    <div style="display: flex; justify-content: space-between; margin-top: 20px;">
        <div style="flex-basis: 50%;">
            <div class="form-group">
                <label for="notes">Notes</label>
                <textarea id="notes" name="notes" rows="3"></textarea>
            </div>
            <div class="form-group">
                <label for="terms">Terms & Conditions</label>
                <textarea id="terms" name="terms" rows="3"></textarea>
            </div>
        </div>
        <div style="flex-basis: 40%;">
            <table class="totals-table">
                <tr>
                    <td>Sub Total:</td>
                    <td id="sub-total">0.00</td>
                </tr>
                <tr>
                    <td>Total GST:</td>
                    <td id="total-gst">0.00</td>
                </tr>
                <tr>
                    <td>Shipping:</td>
                    <td><input type="number" name="shipping_charges" id="shipping_charges" value="0" step="0.01"></td>
                </tr>
                <tr>
                    <td>Adjustment:</td>
                    <td><input type="number" name="adjustment" id="adjustment" value="0" step="0.01"></td>
                </tr>
                <tr>
                    <th>Grand Total:</th>
                    <th id="grand-total">0.00</th>
                </tr>
            </table>
        </div>
    </div>

    <!-- Hidden inputs for totals -->
    <input type="hidden" name="sub_total" id="sub_total_input">
    <input type="hidden" name="total_gst" id="total_gst_input">
    <input type="hidden" name="grand_total" id="grand_total_input">

    <button type="submit" class="btn" style="margin-top: 20px;">Process Sale & Print</button>
</form>

<script>
// Heavy JS for POS functionality will go here
document.addEventListener('DOMContentLoaded', function() {
    const products = <?php echo json_encode($products); ?>;
    const tableBody = document.querySelector('#sales-items-table tbody');
    const addRowBtn = document.getElementById('add-row-btn');

    function createRow() {
        const row = document.createElement('tr');
        row.innerHTML = `
            <td>
                <select name="product_id[]" class="product-select" required>
                    <option value="">Select Product</option>
                    ${products.map(p => `<option value="${p.id}" data-details='${JSON.stringify(p)}'>${p.name} (Stock: ${p.stock})</option>`).join('')}
                </select>
            </td>
            <td><input type="text" class="hsn" readonly></td>
            <td><input type="number" name="quantity[]" class="quantity" min="1" value="1" required></td>
            <td><input type="number" name="rate[]" class="rate" step="0.01" required></td>
            <td><input type="number" name="discount[]" class="discount" min="0" max="100" value="0" step="0.01"></td>
            <td><input type="text" name="gst[]" class="gst" readonly></td>
            <td><input type="text" name="total[]" class="total" readonly></td>
            <td><button type="button" class="btn btn-danger remove-row-btn">X</button></td>
        `;
        tableBody.appendChild(row);
    }

    createRow();
    addRowBtn.addEventListener('click', createRow);

    tableBody.addEventListener('click', e => {
        if (e.target.classList.contains('remove-row-btn')) {
            e.target.closest('tr').remove();
            updateAllTotals();
        }
    });

    tableBody.addEventListener('change', e => {
        if (e.target.classList.contains('product-select')) {
            const selectedOption = e.target.options[e.target.selectedIndex];
            const details = JSON.parse(selectedOption.dataset.details || '{}');
            const row = e.target.closest('tr');
            row.querySelector('.hsn').value = details.hsn_code || '';
            row.querySelector('.rate').value = parseFloat(details.selling_price).toFixed(2);
            row.querySelector('.quantity').max = details.stock || 0;
            updateRow(row);
        }
    });

    tableBody.addEventListener('input', e => {
        if (e.target.classList.contains('quantity') || e.target.classList.contains('rate') || e.target.classList.contains('discount')) {
            const row = e.target.closest('tr');
            const quantityInput = row.querySelector('.quantity');
            const maxStock = parseInt(quantityInput.max, 10);
            if (parseInt(quantityInput.value, 10) > maxStock) {
                alert(`Cannot sell more than available stock: ${maxStock}`);
                quantityInput.value = maxStock;
            }
            updateRow(row);
        }
    });

    document.getElementById('shipping_charges').addEventListener('input', updateAllTotals);
    document.getElementById('adjustment').addEventListener('input', updateAllTotals);

    function updateRow(row) {
        const details = JSON.parse(row.querySelector('.product-select option:checked').dataset.details || '{}');
        const quantity = parseFloat(row.querySelector('.quantity').value) || 0;
        const rate = parseFloat(row.querySelector('.rate').value) || 0;
        const discountPercent = parseFloat(row.querySelector('.discount').value) || 0;
        const gstRate = parseFloat(details.gst_rate) || 0;

        const baseTotal = quantity * rate;
        const discountAmount = baseTotal * (discountPercent / 100);
        const taxableAmount = baseTotal - discountAmount;
        const gstAmount = taxableAmount * (gstRate / 100);
        const finalTotal = taxableAmount + gstAmount;

        row.querySelector('.gst').value = gstAmount.toFixed(2);
        row.querySelector('.total').value = finalTotal.toFixed(2);
        updateAllTotals();
    }

    function updateAllTotals() {
        let subTotal = 0;
        let totalGst = 0;

        tableBody.querySelectorAll('tr').forEach(row => {
            const details = JSON.parse(row.querySelector('.product-select option:checked').dataset.details || '{}');
            const quantity = parseFloat(row.querySelector('.quantity').value) || 0;
            const rate = parseFloat(row.querySelector('.rate').value) || 0;
            const discountPercent = parseFloat(row.querySelector('.discount').value) || 0;

            const baseTotal = quantity * rate;
            const discountAmount = baseTotal * (discountPercent / 100);
            const taxableAmount = baseTotal - discountAmount;

            subTotal += taxableAmount;
            totalGst += parseFloat(row.querySelector('.gst').value) || 0;
        });

        const shipping = parseFloat(document.getElementById('shipping_charges').value) || 0;
        const adjustment = parseFloat(document.getElementById('adjustment').value) || 0;
        const grandTotal = subTotal + totalGst + shipping + adjustment;

        document.getElementById('sub-total').textContent = subTotal.toFixed(2);
        document.getElementById('total-gst').textContent = totalGst.toFixed(2);
        document.getElementById('grand-total').textContent = grandTotal.toFixed(2);

        document.getElementById('sub_total_input').value = subTotal.toFixed(2);
        document.getElementById('total_gst_input').value = totalGst.toFixed(2);
        document.getElementById('grand_total_input').value = grandTotal.toFixed(2);
    }
});
</script>

<?php require_once '../../includes/footer.php'; ?>
