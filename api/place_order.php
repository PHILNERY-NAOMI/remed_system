<?php
require __DIR__.'/../config/db.php';
header('Content-Type: application/json');
$fields=['pharmacy_id','drug_name','customer_name','customer_location','phone_number','payment_method'];foreach($fields as $f)if(empty($_POST[$f])){echo json_encode(['success'=>false,'message'=>'Missing '.$f]);exit;}
$stmt=$pdo->prepare("INSERT INTO drug_orders(pharmacy_id,drug_name,customer_name,customer_location,phone_number,prescription_text,payment_method) VALUES(?,?,?,?,?,?,?)");
$stmt->execute([$_POST['pharmacy_id'],$_POST['drug_name'],$_POST['customer_name'],$_POST['customer_location'],$_POST['phone_number'],$_POST['prescription_text']??'',$_POST['payment_method']]);
echo json_encode(['success'=>true]);
