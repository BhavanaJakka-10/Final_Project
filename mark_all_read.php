<?php
session_start();
include("db.php");
$id = $_SESSION['student'];
$conn->query("UPDATE notifications SET is_read = 1 WHERE student_id = '$id' OR student_id IS NULL");
header("Location: student_dashboard.php");
?>