<?php
require_once "includes/config.php";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $category = $_POST['category'];
    $amount = $_POST['amount'];
    $date = $_POST['date'];
    $description = $_POST['description'];
    
    try {
        $sql = "INSERT INTO expenses (category, amount, date, description) VALUES (?, ?, ?, ?)";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$category, $amount, $date, $description]);
        
        header("Location: index.php");
        exit();
    } catch(PDOException $e) {
        die("ERROR: Could not execute query. " . $e->getMessage());
    }
}
