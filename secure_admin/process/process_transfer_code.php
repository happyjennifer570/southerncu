<?php
session_start();
include("../../inc/conn.php");

if(!isset($_SESSION['admin_id'])){
    header("Location: ../login.php");
    exit();
}

$user_id = intval($_POST['user_id'] ?? 0);

/*
========================
SAVE CODE NAMES + EXPLANATIONS
========================
*/
if(isset($_POST['save_code_names'])){

    $code1 = mysqli_real_escape_string($conn,$_POST['code1_name']);
    $code2 = mysqli_real_escape_string($conn,$_POST['code2_name']);
    $code3 = mysqli_real_escape_string($conn,$_POST['code3_name']);
    $code4 = mysqli_real_escape_string($conn,$_POST['code4_name']);

    $desc1 = mysqli_real_escape_string($conn,$_POST['code1_desc']);
    $desc2 = mysqli_real_escape_string($conn,$_POST['code2_desc']);
    $desc3 = mysqli_real_escape_string($conn,$_POST['code3_desc']);
    $desc4 = mysqli_real_escape_string($conn,$_POST['code4_desc']);

    mysqli_query($conn,"
        UPDATE transfer_code_settings SET
        code1_name='$code1',
        code2_name='$code2',
        code3_name='$code3',
        code4_name='$code4',
        code1_desc='$desc1',
        code2_desc='$desc2',
        code3_desc='$desc3',
        code4_desc='$desc4'
        WHERE id=1
    ");

    echo "success";
    exit();
}

/*
========================
UPDATE REQUIRED CODES
========================
*/
if(isset($_POST['update_required_codes'])){

    $required_codes = intval($_POST['required_codes']);

    if($required_codes >= 0 && $required_codes <= 4){

        mysqli_query($conn,"
            UPDATE transfer_codes
            SET required_codes='$required_codes',
                updated_at=NOW()
            WHERE user_id='$user_id'
        ");

        echo "success";
        exit();
    }

    echo "invalid";
    exit();
}

function generate_code($conn){
    do{
        $code = "BRK".rand(1000,9999);

        $check = mysqli_query($conn,"
            SELECT id FROM transfer_codes
            WHERE code_1='$code'
            OR code_2='$code'
            OR code_3='$code'
            OR code_4='$code'
        ");

    }while(mysqli_num_rows($check) > 0);

    return $code;
}

/*
========================
REGENERATE ALL UNUSED
========================
*/
if(isset($_POST['regenerate_all'])){

    $codes = mysqli_query($conn,"SELECT * FROM transfer_codes WHERE user_id='$user_id'");

    while($row = mysqli_fetch_assoc($codes)){

        $id = $row['id'];

        for($i=1;$i<=4;$i++){

            if($row["used_$i"] == 0){

                $new_code = generate_code($conn);

                mysqli_query($conn,"
                    UPDATE transfer_codes
                    SET code_$i='$new_code',
                        updated_at=NOW()
                    WHERE id='$id'
                ");
            }
        }
    }

    header("Location: ../admin_transfer_codes_manage.php?user_id=$user_id");
    exit();
}

/*
========================
SINGLE CODE ACTION
========================
*/
if(isset($_POST['code_id']) && isset($_POST['code_num'])){

    $code_id = intval($_POST['code_id']);
    $code_num = intval($_POST['code_num']);

    $row = mysqli_fetch_assoc(mysqli_query($conn,"
        SELECT * FROM transfer_codes WHERE id='$code_id'
    "));

    if($row && $row["used_$code_num"] == 0){

        if(!empty($_POST['custom_code'])){

            $custom_code = trim($_POST['custom_code']);

            $check = mysqli_query($conn,"
                SELECT id FROM transfer_codes
                WHERE code_1='$custom_code'
                OR code_2='$custom_code'
                OR code_3='$custom_code'
                OR code_4='$custom_code'
            ");

            if(mysqli_num_rows($check)==0){

                mysqli_query($conn,"
                    UPDATE transfer_codes
                    SET code_$code_num='$custom_code',
                        updated_at=NOW()
                    WHERE id='$code_id'
                ");

                echo "success";
                exit();
            }

        }else{

            $new_code = generate_code($conn);

            mysqli_query($conn,"
                UPDATE transfer_codes
                SET code_$code_num='$new_code',
                    updated_at=NOW()
                WHERE id='$code_id'
            ");

            echo "success";
            exit();
        }
    }

    echo "invalid";
    exit();
}
?>