<?php
$conn = mysqli_connect("localhost", "root", "", "my_auth_system");
if (!$conn) {
    die("Connection failed: " . mysqli_connect_error());
}
?>