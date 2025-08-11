<?php
// 1. Get POST data
$ShopCode = $_POST['ShopCode'];
$Eqpt = $_POST['Eqpt'];
$SubEqpt = $_POST['SubEqpt'];
$DF = $_POST['DF'];
$DT = $_POST['DT'];
$Remarks = $_POST['Remarks'];

// 2. Connect to your database
$servername = "sql12.freesqldatabase.com"; // e.g., localhost or your database host
$username = "sql12787251";
$password = "lTAnRmUKic";
$dbname = "sql12787251";

$conn = new mysqli($servername, $username, $password, $dbname);

// Check connection
if ($conn->connect_error) {
  die("Connection failed: {$conn->connect_error}");
}

// 3. Prepare SQL query
$sql = "INSERT INTO DT (ShopCode, Eqpt, SubEqpt, DF, DT, Remarks) 
        VALUES ('$ShopCode', '$Eqpt', '$SubEqpt', '$DF', '$DT', '$Remarks')";

// 4. Run the query
if ($conn->query($sql) === TRUE) {
  echo "New record inserted successfully!";
} else {
  echo "Error: {$sql}<br>{$conn->error}";
}


$stmt = $conn->prepare("INSERT INTO DT (ShopCode, Eqpt, SubEqpt, DF, DT, Remarks) VALUES (?, ?, ?, ?, ?, ?)");
$stmt->bind_param("ssssss", $ShopCode, $Eqpt, $SubEqpt, $DF, $DT, $Remarks);

if ($stmt->execute()) {
  echo "New record inserted successfully!";
} else {
  echo "Error: {$stmt->error}";
}

$stmt->close();
$conn->close();

?>
