$mail->isSMTP();
$mail->Host       = 'smtp.gmail.com';
$mail->SMTPAuth   = true;
$mail->Username   = 'santosinurat52@gmail.com';
$mail->Password   = 'thzl kpym qtdn meaj';

$mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
$mail->Port       = 587;

$mail->SMTPAutoTLS = true;
$mail->Timeout = 30;