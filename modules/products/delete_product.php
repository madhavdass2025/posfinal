<?php
require_once '../../includes/header.php';

$product_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($product_id > 0) {
    // Prepare a delete statement
    $sql = "DELETE FROM products WHERE id = ?";

    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $product_id);

    // Execute the statement
    if ($stmt->execute()) {
        // Redirect back to the view page with a success message
        header("Location: view_products.php?message=deleted");
        exit();
    } else {
        // Redirect back with an error message
        header("Location: view_products.php?message=error");
        exit();
    }

    $stmt->close();
} else {
    // Redirect back if the ID is invalid
    header("Location: view_products.php?message=invalid_id");
    exit();
}

// No footer is needed as the script redirects
?>
