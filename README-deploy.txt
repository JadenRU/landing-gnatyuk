Deployment instructions (русский):

1) Создайте базу данных и таблицу: выполните файл db.sql на вашем MySQL сервере.
   Пример:
     mysql -u root -p < db.sql

2) Скопируйте все файлов в корень сайта на ваш хостинг или в папку домена.
   Файлы в архиве: index.html, book.php, send_reminders.php, db.sql, .htaccess

3) Отредактируйте в файлах book.php и send_reminders.php настройки подключения к БД и Telegram:
     $DB_HOST, $DB_NAME, $DB_USER, $DB_PASS, $TELEGRAM_BOT_TOKEN, $MASTER_CHAT_ID

4) Настройте права:
   - book.php и send_reminders.php должны быть читаемы веб-сервером.
   - db.sql не должен быть доступен из web (в .htaccess мы запрещаем .sql доступ).

5) Настройте cron для напоминаний (send_reminders.php):
   Пример (каждые 10 минут):
     */10 * * * * /usr/bin/php /path/to/send_reminders.php >/dev/null 2>&1

6) Настройте TLS/HTTPS для домена. В .htaccess есть правило перенаправления на HTTPS.

7) Тестирование:
   - Откройте сайт и попробуйте отправить тестовую запись. Проверьте таблицу bookings в БД.
   - Проверьте, что бот Telegram отправляет уведомление мастеру (MASTER_CHAT_ID).
   - Если хотите отправлять подтверждения клиенту в Telegram, клиент должен предварительно начать диалог с ботом.

8) Советы по безопасности:
   - Настройте firewall и используйте SSL.
   - Настройте SMTP (PHPMailer) вместо встроенной mail() для надёжной отправки почты.
   - Ограничьте попытки отправки форм (rate-limit) и добавьте простую CAPTCHA при необходимости.
