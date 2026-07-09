<?php
require __DIR__.'/../includes/pharmacy_auth.php';
require_pharmacy_login();
require __DIR__.'/../config/db.php';
header('Content-Type: application/json');
$lat=$_POST['latitude']??null;
$lng=$_POST['longitude']??null;
if(!$lat || !$lng){echo json_encode(['success'=>false,'message'=>'Coordinates missing']);exit;}
$stmt=$pdo->prepare("UPDATE pharmacies SET latitude=?, longitude=? WHERE id=?");
$stmt->execute([$lat,$lng,(int)$_SESSION['pharmacy_id']]);
echo json_encode(['success'=>true,'message'=>'Pharmacy location saved successfully']);
