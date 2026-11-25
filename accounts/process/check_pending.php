<?php
include(__DIR__ . '/../../inc/conn.php');

// Get all pending transactions
$pending = mysqli_query($conn,"SELECT * FROM transactions WHERE status='pending' AND (reversed=0 OR reversed IS NULL)");

while($tx = mysqli_fetch_assoc($pending)){

    // Extract posting type from description
    $parts = explode("|", $tx['description']);
    $posting_type = trim($parts[4] ?? '');

    $created_time = strtotime($tx['created_at']);
    $now = time();
    $release = false;

    // Time check
    if($posting_type == "24hrs" && ($now - $created_time) >= 86400){
        $release = true;
    }

    if($posting_type == "48hrs" && ($now - $created_time) >= 172800){
        $release = true;
    }

    if($release){

        // CREDIT transaction → add balance
        if($tx['transaction_type'] == 'credit'){
            mysqli_query($conn,"UPDATE users SET balance = balance + {$tx['amount']} WHERE id='{$tx['user_id']}'");
        }

        // DEBIT transaction → subtract balance
        if($tx['transaction_type'] == 'debit'){
            mysqli_query($conn,"UPDATE users SET balance = balance - {$tx['amount']} WHERE id='{$tx['user_id']}'");
        }

        // Mark completed
        mysqli_query($conn,"UPDATE transactions SET status='completed' WHERE id='{$tx['id']}'");
    }
}

echo "Pending transactions checked and updated.";
?>