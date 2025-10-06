<?php
// This script checks if the admin is logged in.
// It should be required at the top of every admin-only page.
if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit();
}