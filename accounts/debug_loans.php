<?php
include("../inc/conn.php");

/* SHOW ALL TRANSACTIONS THAT MIGHT BE LOANS */
$sql = "SELECT id, user_id, transaction_type, description, amount, transfer_id, created_at 
        FROM transactions 
        ORDER BY id DESC 
        LIMIT 50";

$result = mysqli_query($conn, $sql);

echo "<h2>TRANSACTION DEBUG OUTPUT</h2>";
echo "<table border='1' cellpadding='8'>";
echo "<tr>
<th>ID</th>
<th>User ID</th>
<th>Type</th>
<th>Description</th>
<th>Amount</th>
<th>Transfer ID</th>
<th>Date</th>
</tr>";

while($row = mysqli_fetch_assoc($result)){
    echo "<tr>";
    echo "<td>".$row['id']."</td>";
    echo "<td>".$row['user_id']."</td>";
    echo "<td><b>".$row['transaction_type']."</b></td>";
    echo "<td>".$row['description']."</td>";
    echo "<td>".$row['amount']."</td>";
    echo "<td>".$row['transfer_id']."</td>";
    echo "<td>".$row['created_at']."</td>";
    echo "</tr>";
}

echo "</table>";
?>