$mail->isSMTP();
$mail->Host       = 'smtp.gmail.com';
$mail->SMTPAuth   = true;

$mail->Username   = 'pbl.trpl109@gmail.com';
$mail->Password   = 'shmm qpao qybi zxvl';

$mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
$mail->Port       = 587;
$mail->CharSet    = 'UTF-8';