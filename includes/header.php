<?php require_once('../config.php'); ?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Medical Shop POS</title>
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>assets/css/style.css">
</head>
<body>

<header class="header">
    <h1><a href="<?php echo BASE_URL; ?>index.php" style="color:white; text-decoration:none;">Medical POS</a></h1>
    <nav>
        <ul class="nav">
            <li><a href="<?php echo BASE_URL; ?>index.php">Dashboard</a></li>
            <li><a href="<?php echo BASE_URL; ?>modules/sales/sales_entry.php">POS</a></li>
            <li class="dropdown">
                <a href="#">Products</a>
                <div class="dropdown-content">
                    <a href="<?php echo BASE_URL; ?>modules/products/add_product.php">Add Product</a>
                    <a href="<?php echo BASE_URL; ?>modules/products/view_products.php">View Products</a>
                </div>
            </li>
            <li class="dropdown">
                <a href="#">Purchases</a>
                <div class="dropdown-content">
                    <a href="<?php echo BASE_URL; ?>modules/transactions/purchase_entry.php">Add Purchase</a>
                    <a href="<?php echo BASE_URL; ?>modules/transactions/view_purchases.php">View Purchases</a>
                </div>
            </li>
            <li class="dropdown">
                <a href="#">Sales</a>
                <div class="dropdown-content">
                    <a href="<?php echo BASE_URL; ?>modules/transactions/view_sales.php">View Sales</a>
                </div>
            </li>
            <li><a href="<?php echo BASE_URL; ?>modules/customers/view_customers.php">Customers</a></li>
            <li><a href="<?php echo BASE_URL; ?>modules/suppliers/view_suppliers.php">Suppliers</a></li>
            <li><a href="<?php echo BASE_URL; ?>modules/reports/stock_list.php">Stock</a></li>
             <li class="dropdown">
                <a href="#">Reports</a>
                <div class="dropdown-content">
                    <a href="<?php echo BASE_URL; ?>modules/reports/sales_report.php">Sales Report</a>
                    <a href="<?php echo BASE_URL; ?>modules/reports/purchase_report.php">Purchase Report</a>
                </div>
            </li>
            <li><a href="<?php echo BASE_URL; ?>modules/expenses/view_expenses.php">Expenses</a></li>
        </ul>
    </nav>
</header>

<div class="container">
