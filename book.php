<?php
/* book.php
Принимает POST: service, name, phone, email, tg, date, time, notes
Сохраняет в MySQL и отправляет уведомление мастеру через Telegram Bot.
Возвращает JSON {success: true} или {success:false, error: '...'}
*/
header('Content-Type: application/json; charset=utf-8');

// --- Настройки: замените значения ---
$DB_HOST = '127.0.0.1';
$DB_NAME = 'beauty_bookings';
$DB_USER = 'db_user';
$DB_PASS = 'db_pass';
$TELEGRAM_BOT_TOKEN = 'TELEGRAM_BOT_TOKEN'; // заменить
$MASTER_CHAT_ID = 'MASTER_CHAT_ID'; // заменить (ID или @username для группы)
// -----------------------------------

// Простая валидация
function bad($msg){ echo json_encode(['success'=>false,'error'=>$msg]); exit; }
if($_SERVER['REQUEST_METHOD']!=='POST') bad('Неверный метод');

$service = trim($_POST['service'] ?? '');
$name = trim($_POST['name'] ?? '');
$phone = trim($_POST['phone'] ?? '');
$email = trim($_POST['email'] ?? '');
$tg = trim($_POST['tg'] ?? '');
$date = trim($_POST['date'] ?? '');
$time = trim($_POST['time'] ?? '');
$notes = trim($_POST['notes'] ?? '');

if(!$service || !$name || !$phone || !$date || !$time) bad('Заполните обязательные поля');

// Собираем datetime
$datetime_str = $date . ' ' . $time . ':00';
$dt = DateTime::createFromFormat('Y-m-d H:i:s', $datetime_str, new DateTimeZone('Europe/Riga'));
if(!$dt) bad('Неверный формат даты/времени');
$timestamp = $dt->format('Y-m-d H:i:s');

// Сохраняем в БД
try{
    $pdo = new PDO("mysql:host=$DB_HOST;dbname=$DB_NAME;charset=utf8mb4", $DB_USER, $DB_PASS, [
        PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION
    ]);
    $stmt = $pdo->prepare("INSERT INTO bookings (service,name,phone,email,tg,datetime,notes,status,created_at) VALUES (?, ?, ?, ?, ?, ?, ?, 'new', NOW())");
    $stmt->execute([$service,$name,$phone,$email,$tg,$timestamp,$notes]);
    $booking_id = $pdo->lastInsertId();
} catch(PDOException $e){
    bad('Ошибка БД: ' . $e->getMessage());
}

// Отправляем уведомление мастеру в Telegram
$message = "Новая запись (#{$booking_id})\n".
           "Услуга: {$service}\n".
           "Клиент: {$name}\n".
           "Телефон: {$phone}\n".
           ($email?"Email: {$email}\n":"").
           ($tg?"Telegram: {$tg}\n":"").
           "Дата и время: {$timestamp}\n".
           ($notes?"Комментарий: {$notes}\n":"");

$sendRes = telegram_send($TELEGRAM_BOT_TOKEN, $MASTER_CHAT_ID, $message);
if(!$sendRes){
    // уведомление мастера не удалось — но запись всё равно сохранена
    echo json_encode(['success'=>true,'warning'=>'Не удалось отправить уведомление в Telegram мастерa']);
    exit;
}

// Попытаемся подтвердить клиенту: 1) если указан email — отправляем письмо 2) если указан tg и клиент начал диалог с ботом — отправляем Telegram
if($email){
    $subject = 'Подтверждение записи';
    $body = "Здравствуйте, {$name}!\nВаша запись принята: {$service} — {$timestamp}.\nЕсли нужно отменить или изменить запись, напишите в Telegram.";
    // mail() может не быть настроен на многих хостингах; замените на SMTP-решение при необходимости
    @mail($email, $subject, $body, "From: no-reply@yourdomain.tld\r\nContent-Type: text/plain; charset=utf-8");
}

if($tg){
    // Чтобы бот отправил клиенту сообщение, клиент должен начать диалог с ботом.
    // Здесь мы пытаемся отправить, но запрос вернёт ошибку если бот ещё не писал пользователю.
    $tgClientRes = telegram_send($TELEGRAM_BOT_TOKEN, $tg, "Здравствуйте, {$name}! Ваша запись принята: {$service} — {$timestamp}.");
    // игнорируем ошибку; можно сохранить статус в БД
}

echo json_encode(['success'=>true]);

function telegram_send($bot_token, $chat_id, $text){
    $url = "https://api.telegram.org/bot" . $bot_token . "/sendMessage";
    $data = ['chat_id'=>$chat_id,'text'=>$text,'parse_mode'=>'HTML'];

    $ch = curl_init($url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, $data);
    curl_setopt($ch, CURLOPT_TIMEOUT, 10);
    $resp = curl_exec($ch);
    $info = curl_getinfo($ch);
    curl_close($ch);

    if($resp === false) return false;
    $json = json_decode($resp, true);
    return isset($json['ok']) && $json['ok']===true;
}
?>
