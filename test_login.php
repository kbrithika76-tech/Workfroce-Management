<?php
$json = json_encode(['email' => 'admin@test.com', 'password' => 'password']);
$ch = curl_init('http://127.0.0.1:8000/api/auth/login');
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json', 'Accept: application/json']);
curl_setopt($ch, CURLOPT_POST, true);
curl_setopt($ch, CURLOPT_POSTFIELDS, $json);
$res = curl_exec($ch);
echo "LOGIN RES:\n$res\n\n";

$data = json_decode($res, true);
if(isset($data['token'])) {
    $token = $data['token'];
    $empJson = json_encode([
        'employee_code' => 'TEST-001',
        'name' => 'Test',
        'email' => 'deepi52@gmail.com',
        'password' => '123456',
        'role' => 'employee',
        'status' => 'active'
    ]);
    $ch2 = curl_init('http://127.0.0.1:8000/api/employees');
    curl_setopt($ch2, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch2, CURLOPT_HTTPHEADER, ['Content-Type: application/json', 'Accept: application/json', 'Authorization: Bearer ' . $token]);
    curl_setopt($ch2, CURLOPT_POST, true);
    curl_setopt($ch2, CURLOPT_POSTFIELDS, $empJson);
    $res2 = curl_exec($ch2);
    echo "REG RES:\n$res2\n";
}
