<?php
// این فایل برای ارسال پیام‌های ذخیره شده به تلگرام استفاده می‌شود
// بهتر است این فایل توسط cron job هر ساعت اجرا شود

header('Content-Type: application/json');

// تنظیمات ربات تلگرام
$TELEGRAM_BOT_TOKEN = '7108614081:AAH9Bp1h3QpQ8H1xQYk1eXvZvZvZvZvZvZ';
$TELEGRAM_CHAT_ID = '@M_laleh';

// اتصال به پایگاه داده
$servername = "localhost";
$username = "username";
$password = "password";
$dbname = "database_name";

try {
    $conn = new PDO("mysql:host=$servername;dbname=$dbname", $username, $password);
    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    // دریافت پیام‌های ارسال نشده
    $stmt = $conn->prepare("SELECT * FROM messages WHERE sent = 0 ORDER BY created_at ASC LIMIT 10");
    $stmt->execute();
    $messages = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    foreach ($messages as $message) {
        $data = json_decode($message['data'], true);
        $message_text = '';
        
        // ایجاد پیام بر اساس نوع فرم
        if ($data['form_type'] === 'contact') {
            $message_text = "📞 *پیام جدید از تماس با ما*\n\n" .
                           "👤 *نام:* " . $data['name'] . "\n" .
                           "📧 *ایمیل:* " . $data['email'] . "\n" .
                           "📱 *تلفن:* " . $data['phone'] . "\n" .
                           "📋 *موضوع:* " . $data['subject'] . "\n" .
                           "💬 *پیام:* " . $data['message'];
        } elseif ($data['form_type'] === 'testimonial') {
            $message_text = "⭐ *نظر جدید*\n\n" .
                           "👤 *نام:* " . $data['name'] . "\n" .
                           "📧 *ایمیل:* " . $data['email'] . "\n" .
                           "⭐ *امتیاز:* " . $data['rating'] . "\n" .
                           "💬 *نظر:* " . $data['message'];
        } elseif ($data['form_type'] === 'order') {
            $message_text = "🛒 *سفارش جدید*\n\n" .
                           "👤 *نام:* " . $data['name'] . "\n" .
                           "📧 *ایمیل:* " . $data['email'] . "\n" .
                           "📱 *تلفن:* " . $data['phone'] . "\n" .
                           "📦 *محصول:* " . $data['product'] . "\n" .
                           "💬 *پیام:* " . $data['message'] . "\n" .
                           "💰 *قیمت:* " . $data['price'];
        }
        
        // ارسال به تلگرام
        $url = "https://api.telegram.org/bot{$TELEGRAM_BOT_TOKEN}/sendMessage";
        $post_data = [
            'chat_id' => $TELEGRAM_CHAT_ID,
            'text' => $message_text,
            'parse_mode' => 'Markdown'
        ];
        
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, $post_data);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
        curl_setopt($ch, CURLOPT_TIMEOUT, 10);
        
        $response = curl_exec($ch);
        $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        
        if ($http_code === 200) {
            // علامت گذاری به عنوان ارسال شده
            $update_stmt = $conn->prepare("UPDATE messages SET sent = 1, sent_at = NOW() WHERE id = :id");
            $update_stmt->bindParam(':id', $message['id']);
            $update_stmt->execute();
        }
    }
    
    echo json_encode(['success' => true, 'processed' => count($messages)]);
    
} catch(PDOException $e) {
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}
?>