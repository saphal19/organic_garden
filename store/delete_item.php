<?php
session_start();
include '../includes/db_connect.php';

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'store') {
    exit("Unauthorized access");
}

if (isset($_GET['id'])) {
    $id = $_GET['id'];
    $store_id = $_SESSION['user_id'];

    // 1. Get the image filename first so we can delete it from the folder
    $img_query = "SELECT image_url FROM products WHERE id = '$id' AND store_id = '$store_id'";
    $img_result = mysqli_query($conn, $img_query);
    $img_data = mysqli_fetch_assoc($img_result);

    if ($img_data) {
        $file_path = "../assets/uploads/" . $img_data['image_url'];
        if (file_exists($file_path)) {
            unlink($file_path); // Delete image from folder
        }

        // 2. Delete record from database
        $delete_sql = "DELETE FROM products WHERE id = '$id' AND store_id = '$store_id'";
        if (mysqli_query($conn, $delete_sql)) {
            header("Location: manage_items.php?msg=deleted");
            exit();
        }
    }
}
header("Location: manage_items.php");
?>