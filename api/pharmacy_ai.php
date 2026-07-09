<?php
header('Content-Type: application/json');
session_start();
require_once __DIR__ . '/../config/gemini.php';

if (!isset($_SESSION['pharmacy_id'])) {
    echo json_encode(['success'=>false,'message'=>'Please login as a pharmacy.']);
    exit;
}

$input=json_decode(file_get_contents('php://input'), true);
$message=trim($input['message'] ?? '');
$history=$input['history'] ?? [];

if ($message==='') {
    echo json_encode(['success'=>false,'message'=>'Please enter a message.']);
    exit;
}

if (GEMINI_API_KEY === 'YOUR_GEMINI_API_KEY_HERE') {
    echo json_encode(['success'=>false,'message'=>'Gemini API key is not configured yet.']);
    exit;
}

$system="You are a professional AI pharmacy assistant for pharmacists only. Help with pharmacy workflow, inventory, stock management, expiry alerts, medicine information, prescription abbreviations and general dosage explanations. Do not diagnose patients or prescribe medicines. Remind the pharmacist that final clinical decisions require professional judgment.";

$contents=[['role'=>'user','parts'=>[['text'=>$system]]]];
foreach($history as $h){
    $contents[]=['role'=>($h['role']=='assistant'?'model':'user'),'parts'=>[['text'=>$h['text']]]];
}
$contents[]=['role'=>'user','parts'=>[['text'=>$message]]];

$url='https://generativelanguage.googleapis.com/v1beta/models/'.GEMINI_MODEL.':generateContent?key='.urlencode(GEMINI_API_KEY);
$ch=curl_init($url);
curl_setopt_array($ch,[CURLOPT_RETURNTRANSFER=>true,CURLOPT_POST=>true,CURLOPT_HTTPHEADER=>['Content-Type: application/json'],CURLOPT_POSTFIELDS=>json_encode(['contents'=>$contents])]);
$response=curl_exec($ch);
curl_close($ch);

$data=json_decode($response,true);
$answer=$data['candidates'][0]['content']['parts'][0]['text'] ?? 'Sorry, I could not process that request.';
echo json_encode(['success'=>true,'message'=>$answer]);
