<?php
require __DIR__.'/../config/db.php';
header('Content-Type: application/json');
$q=trim($_GET['q']??''); $lat=$_GET['lat']??null; $lng=$_GET['lng']??null;
if($q===''){echo json_encode([]);exit;}
$stmt=$pdo->prepare("SELECT i.drug_name,i.requires_prescription,p.id pharmacy_id,p.pharmacy_name,p.city,p.area,p.latitude,p.longitude FROM pharmacy_inventory i JOIN pharmacies p ON p.id=i.pharmacy_id WHERE i.quantity>0 AND i.drug_name LIKE ? GROUP BY i.pharmacy_id,i.drug_name");
$stmt->execute(['%'.$q.'%']); $rows=$stmt->fetchAll();
foreach($rows as &$r){$r['distance']=null;if($lat&&$lng&&$r['latitude']&&$r['longitude']){$earth=6371;$dLat=deg2rad($r['latitude']-$lat);$dLng=deg2rad($r['longitude']-$lng);$a=sin($dLat/2)**2+cos(deg2rad($lat))*cos(deg2rad($r['latitude']))*sin($dLng/2)**2;$r['distance']=round($earth*2*atan2(sqrt($a),sqrt(1-$a)),1);}}
echo json_encode($rows);
