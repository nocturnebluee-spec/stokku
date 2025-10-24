<?php
session_start();
include 'koneksi.php';

$username = $_POST['username'];
$password = $_POST['password'];

// Query cek user
$sql = "SELECT user_id, user_username, user_pass, user_role, user_status 
        FROM users 
        WHERE user_username = '$username' 
        AND user_pass = '$password' 
        LIMIT 1";

$result = $koneksi->query($sql);

if ($result && $result->num_rows === 1) {
    $user = $result->fetch_assoc();

    $_SESSION['is_logged_in'] = true;
    $_SESSION['username'] = $user['user_username'];
    $_SESSION['login_status'] = true;
    $_SESSION['user_id'] = $user['user_id'];

    // Role handling
    $role_text = '';
    switch ($user['user_role']) {
        case 1: $role_text = 'admin'; break;
        case 2: $role_text = 'kasir'; break;
        case 3: $role_text = 'owner'; break;
        default: $role_text = 'kasir';
    }
    $_SESSION['user_role'] = $role_text;

    // Redirect
    if ($role_text === 'kasir') {
        header("Location: pos.php");
    } else {
        header("Location: index.php");
    }
    exit();
} else {
    header("Location: login.php?error=1");
    exit();
}
?>
