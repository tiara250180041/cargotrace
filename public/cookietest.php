<?php
header('Cache-Control: no-store, private');
header('Content-Type: text/plain');
setcookie('tes1', '1', ['path' => '/', 'secure' => true, 'samesite' => 'Lax']);
setcookie('tes2', '1', ['path' => '/']);
header('Set-Cookie: tes3=1; Path=/; Secure; SameSite=Lax', false);
echo "Header yang dikirim PHP:\n";
print_r(headers_list());
echo "\nHTTPS=" . ($_SERVER['HTTPS'] ?? 'kosong') . "\n";
echo "FORWARDED_PROTO=" . ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? 'kosong') . "\n";
