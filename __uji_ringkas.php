<?php
require 'C:/laragon/www/palestineday-stagging/app/Services/Pld2026Email.php';
$kasus = [
    "quota" => "Expected response code 250 but got code \"550\", with message \"550 5.4.5 Daily user sending limit exceeded. For more information on Gmail 5.4.5 sending limits go to https://support.google.com/a/answer/166852 98e67ed59e1d1-3b07c6c4259sm1509189a91.14 - gsmtp\"",
    "alamat" => "Expected response code 250 but got code \"550\", with message \"550 5.1.1 <salah@contoh.id>: Recipient address rejected: User unknown in virtual mailbox table\"",
    "jaringan" => "Connection could not be established with host smtp.gmail.com :stream_socket_client(): unable to connect to tcp://smtp.gmail.com:587 (Connection timed out)",
    "kredensial" => "Expected response code 235 but got code \"535\", with message \"535-5.7.8 Username and Password not accepted\"",
    "pengirim" => "Expected response code 250 but got code \"550\", with message \"550-5.7.1 Sending from address is not allowed\"",
    "lain" => "Some unexpected transport failure",
];
foreach ($kasus as $nama => $teks) {
    echo strtoupper($nama), PHP_EOL;
    echo "  panitia : ", App\Services\Pld2026Email::ringkasGalat($teks), PHP_EOL;
    echo "  publik  : ", App\Services\Pld2026Email::ringkasGalatPublik($teks), PHP_EOL;
}
