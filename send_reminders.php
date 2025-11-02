<?php
/* send_reminders.php
Скрипт для cron. Запускайте каждую 5–15 минут.
Отправляет напоминания мастеру и клиенту за 1 день и за 2 часа до процедуры.
*/

// --- Настройки (те же, что и в book.php) ---
$DB_HOST = '127.0.0.1';
$DB_NAME = 'beauty_bookings';
$DB_USER = 'db_user';
$DB_PASS = 'db_pass';
$TELEGRAM_BOT_TOKEN = 'TELEGRAM_BOT_TOKEN';
$MASTER_CHAT_ID = 'MASTER_CHAT_ID';
// -------------------------------------------

$pdo = new PDO("mysql:host=$DB_HOST;dbname=$DB_NAME;charset=utf8mb4", $DB_USER, $DB_PASS, [PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION]);

// Выполняем выборку броней со статусом 'new' и отправляем напоминания в зависимости от времени
$now = new DateTime('now', new DateTimeZone('Europe/Riga'));
// интервалы: 24*60*60 и 2*60*60
$intervals = [86400 => '1 день', 7200 => '2 часа'];

foreach($intervals as $seconds=>$label){
    $target = clone $now;
    $target->add(new DateInterval('PT' . $seconds . 'S'));
    $targetStr = $target->format('Y-m-d H:i:00');

    $stmt = $pdo->prepare("SELECT * FROM bookings WHERE status='new' AND datetime = ?");
    $stmt->execute([$targetStr]);
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
    foreach($rows as $r){
        $msg = "Напоминание: запись (#{$r['id']}) через {$label}\n".
               "Услуга: {$r['service']}\nКлиент: {$r['name']} {$r['phone']}\nДата и время: {$r['datetime']}";
        telegram_send($TELEGRAM_BOT_TOKEN, $MASTER_CHAT_ID, $msg);
        // если у клиента указан tg и он начал диалог — отправим
        if($r['tg']) telegram_send($TELEGRAM_BOT_TOKEN, $r['tg'], "Напоминание о записи: {$r['service']} — {$r['datetime']}");

        // можно добавить флаг чтобы не шлём повторно: например записать в таблицу reminders_sent
    }
}

function telegram_send($bot_token, $chat_id, $text){
    $url = "https://api.telegram.org/bot" . $bot_token . "/sendMessage";
    $data = ['chat_id'=>$chat_id,'text'=>$text,'parse_mode'=>'HTML'];

    $ch = curl_init($url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, $data);
    curl_setopt($ch, CURLOPT_TIMEOUT, 10);
    $resp = curl_exec($ch);
    curl_close($ch);
}
?>
