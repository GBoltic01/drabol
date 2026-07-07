<?php
// Simple contact-form mailer for the "Povprašuj" form on index.html.
// Requires a working mail() setup on the host (most shared hosting has this configured).

declare(strict_types=1);

header('Content-Type: application/json; charset=UTF-8');

$TO = 'info@drabol.si';
$FROM = 'noreply@drabol.si'; // should be a mailbox/domain the sending server is allowed to use

function respond(bool $ok, string $error = ''): void {
    echo json_encode(['ok' => $ok, 'error' => $error]);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    respond(false, 'Napačna metoda.');
}

// Honeypot: real users never fill this hidden field, bots often do.
if (!empty($_POST['_gotcha'] ?? '')) {
    respond(true); // pretend success so bots don't retry
}

$ime = trim((string)($_POST['ime'] ?? ''));
$tel = trim((string)($_POST['tel'] ?? ''));
$sporocilo = trim((string)($_POST['msg'] ?? ''));

if ($ime === '' || $tel === '' || $sporocilo === '') {
    respond(false, 'Izpolnite vsa polja.');
}
if (mb_strlen($ime) > 150 || mb_strlen($tel) > 150 || mb_strlen($sporocilo) > 5000) {
    respond(false, 'Vnos je predolg.');
}

// Strip line breaks from anything that ends up in a mail header, to block header injection.
$imeHeader = str_replace(["\r", "\n"], ' ', $ime);
$telHeader = str_replace(["\r", "\n"], ' ', $tel);

$replyTo = null;
if (filter_var($tel, FILTER_VALIDATE_EMAIL)) {
    $replyTo = $tel;
}

$subject = mb_encode_mimeheader('Novo povpraševanje od ' . $imeHeader, 'UTF-8');

$body = "Prejeli ste novo povpraševanje preko spletne strani Drabol d.o.o.\n\n"
    . "Ime in priimek: {$ime}\n"
    . "Telefon / e-pošta: {$tel}\n\n"
    . "Sporočilo:\n{$sporocilo}\n";

$headers = [];
$headers[] = 'From: Drabol spletna stran <' . $FROM . '>';
$headers[] = 'Reply-To: ' . ($replyTo ? $telHeader : $FROM);
$headers[] = 'Content-Type: text/plain; charset=UTF-8';
$headers[] = 'MIME-Version: 1.0';

$sent = @mail($TO, $subject, $body, implode("\r\n", $headers));

respond($sent, $sent ? '' : 'Sporočila ni bilo mogoče poslati. Poskusite kasneje ali nas pokličite.');
