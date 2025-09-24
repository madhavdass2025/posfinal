<?php
require_once '../../includes/header.php';

$expense_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($expense_id > 0) {
    $sql = "DELETE FROM expenses WHERE id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $expense_id);

    if ($stmt->execute()) {
        header("Location: view_expenses.php?message=deleted");
        exit();
    } else {
        header("Location: view_expenses.php?message=error");
        exit();
    }
    $stmt->close();
} else {
    header("Location: view_expenses.php?message=invalid_id");
    exit();
}
?>
