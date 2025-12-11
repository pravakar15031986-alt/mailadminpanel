<?php
$conn = mysqli_connect(
    "database01-dc.odisha.gov.in",
    "dbuser3",
    "cntx@123",
    "register_mail"
);
if (mysqli_connect_errno())
  {
  echo "Failed to connect to MySQL: " . mysqli_connect_error();
  }
?>

