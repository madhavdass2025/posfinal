<?php
// Since this is in the root, the path to config is direct
require_once 'config.php';
// The path to header and footer needs to be adjusted
require_once 'includes/header.php';
?>

<h2>Dashboard</h2>

<p>Welcome to the Medical Shop Point of Sale System. Use the navigation bar to manage products, sales, purchases, and more.</p>

<div class="dashboard-stats">
    <div class="stat-box">
        <h3>Total Sales</h3>
        <p>Loading...</p>
    </div>
    <div class="stat-box">
        <h3>Total Purchases</h3>
        <p>Loading...</p>
    </div>
    <div class="stat-box">
        <h3>Low Stock Alerts</h3>
        <p>Loading...</p>
    </div>
    <div class="stat-box">
        <h3>Expired Products</h3>
        <p>Loading...</p>
    </div>
</div>


<?php
// The path to footer needs to be adjusted
require_once 'includes/footer.php';
?>
