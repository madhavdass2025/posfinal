<?php
require_once '../../includes/header.php';

$message = '';

// Fetch suppliers for the dropdown
$suppliers_result = $conn->query("SELECT id, name FROM suppliers ORDER BY name");

// Fetch products for the dropdown
$products_result = $conn->query("SELECT id, name, purchase_price FROM products ORDER BY name");
// We need to store products in an array to be used by PHP and JS
$products = [];
if ($products_result->num_rows > 0) {
    while($row = $products_result->fetch_assoc()) {
        $products[] = $row;
    }
}


if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $supplier_id = $_POST['supplier_id'];
    $bill_no = $_POST['bill_no'];
    $purchase_date = $_POST['purchase_date'];
    $grand_total = $_POST['grand_total'];

    // Start transaction
    $conn->begin_transaction();

    try {
        // Insert into purchases table
        $sql_purchase = "INSERT INTO purchases (supplier_id, bill_no, purchase_date, total_amount) VALUES (?, ?, ?, ?)";
        $stmt_purchase = $conn->prepare($sql_purchase);
        $stmt_purchase->bind_param("issd", $supplier_id, $bill_no, $purchase_date, $grand_total);
        $stmt_purchase->execute();
        $purchase_id = $stmt_purchase->insert_id;

        // Insert into purchase_items and update stock
        $sql_item = "INSERT INTO purchase_items (purchase_id, product_id, quantity, rate, total) VALUES (?, ?, ?, ?, ?)";
        $stmt_item = $conn->prepare($sql_item);

        $sql_stock = "UPDATE products SET stock = stock + ? WHERE id = ?";
        $stmt_stock = $conn->prepare($sql_stock);

        foreach ($_POST['product_id'] as $key => $product_id) {
            $quantity = $_POST['quantity'][$key];
            $rate = $_POST['rate'][$key];
            $total = $_POST['total'][$key];

            // Insert item
            $stmt_item->bind_param("iiidd", $purchase_id, $product_id, $quantity, $rate, $total);
            $stmt_item->execute();

            // Update stock
            $stmt_stock->bind_param("ii", $quantity, $product_id);
            $stmt_stock->execute();
        }

        // If all good, commit the transaction
        $conn->commit();
        $message = '<div class="alert alert-success">Purchase recorded successfully!</div>';

    } catch (mysqli_sql_exception $exception) {
        // If any error, rollback the transaction
        $conn->rollback();
        $message = '<div class="alert alert-danger">Error recording purchase: ' . $exception->getMessage() . '</div>';
    }

    $stmt_purchase->close();
    $stmt_item->close();
    $stmt_stock->close();
}
?>

<h2>New Purchase Entry</h2>

<?php echo $message; ?>

<form action="purchase_entry.php" method="post" id="purchase-form">
    <div style="display: flex; gap: 20px;">
        <div class="form-group" style="flex: 1;">
            <label for="supplier_id">Supplier</label>
            <select id="supplier_id" name="supplier_id" required>
                <option value="">Select Supplier</option>
                <?php while($row = $suppliers_result->fetch_assoc()): ?>
                <option value="<?php echo $row['id']; ?>"><?php echo htmlspecialchars($row['name']); ?></option>
                <?php endwhile; ?>
            </select>
        </div>
        <div class="form-group" style="flex: 1;">
            <label for="purchase_date">Purchase Date</label>
            <input type="date" id="purchase_date" name="purchase_date" required value="<?php echo date('Y-m-d'); ?>">
        </div>
         <div class="form-group" style="flex: 1;">
            <label for="bill_no">Bill Number</label>
            <input type="text" id="bill_no" name="bill_no" required>
        </div>
    </div>

    <h3>Purchase Items</h3>
    <table id="purchase-items-table">
        <thead>
            <tr>
                <th>Product</th>
                <th>Quantity</th>
                <th>Rate</th>
                <th>Total</th>
                <th>Action</th>
            </tr>
        </thead>
        <tbody>
            <!-- Dynamic rows will be added here -->
        </tbody>
    </table>
    <button type="button" class="btn" id="add-row-btn" style="margin-top: 10px;">Add Product</button>

    <div style="text-align: right; margin-top: 20px;">
        <h3>Grand Total: <span id="grand-total">0.00</span></h3>
        <input type="hidden" name="grand_total" id="grand_total_input" value="0">
    </div>

    <button type="submit" class="btn">Save Purchase</button>
</form>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const products = <?php echo json_encode($products); ?>;
    const tableBody = document.querySelector('#purchase-items-table tbody');
    const addRowBtn = document.getElementById('add-row-btn');

    function createRow() {
        const row = document.createElement('tr');
        row.innerHTML = `
            <td>
                <select name="product_id[]" class="product-select" required>
                    <option value="">Select Product</option>
                    ${products.map(p => `<option value="${p.id}" data-price="${p.purchase_price}">${p.name}</option>`).join('')}
                </select>
            </td>
            <td><input type="number" name="quantity[]" class="quantity" min="1" value="1" required></td>
            <td><input type="number" name="rate[]" class="rate" step="0.01" required></td>
            <td><input type="text" name="total[]" class="total" readonly></td>
            <td><button type="button" class="btn btn-danger remove-row-btn">Remove</button></td>
        `;
        tableBody.appendChild(row);
    }

    // Add first row on page load
    createRow();

    addRowBtn.addEventListener('click', createRow);

    tableBody.addEventListener('click', function(e) {
        if (e.target.classList.contains('remove-row-btn')) {
            e.target.closest('tr').remove();
            updateGrandTotal();
        }
    });

    tableBody.addEventListener('change', function(e) {
        const row = e.target.closest('tr');
        if (!row) return;

        const productSelect = row.querySelector('.product-select');
        const quantityInput = row.querySelector('.quantity');
        const rateInput = row.querySelector('.rate');

        if (e.target.classList.contains('product-select')) {
            const selectedOption = productSelect.options[productSelect.selectedIndex];
            const price = selectedOption.dataset.price;
            if (price) {
                rateInput.value = parseFloat(price).toFixed(2);
            }
        }

        updateRowTotal(row);
    });

    tableBody.addEventListener('input', function(e) {
        const row = e.target.closest('tr');
        if (!row) return;

        if (e.target.classList.contains('quantity') || e.target.classList.contains('rate')) {
            updateRowTotal(row);
        }
    });

    function updateRowTotal(row) {
        const quantity = parseFloat(row.querySelector('.quantity').value) || 0;
        const rate = parseFloat(row.querySelector('.rate').value) || 0;
        const totalInput = row.querySelector('.total');

        const total = quantity * rate;
        totalInput.value = total.toFixed(2);
        updateGrandTotal();
    }

    function updateGrandTotal() {
        let grandTotal = 0;
        document.querySelectorAll('#purchase-items-table tbody tr').forEach(row => {
            const total = parseFloat(row.querySelector('.total').value) || 0;
            grandTotal += total;
        });
        document.getElementById('grand-total').textContent = grandTotal.toFixed(2);
        document.getElementById('grand_total_input').value = grandTotal.toFixed(2);
    }
});
</script>

<?php require_once '../../includes/footer.php'; ?>
