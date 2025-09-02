<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST');
header('Access-Control-Allow-Headers: Content-Type');

// تنظیمات ربات تلگرام
$TELEGRAM_BOT_TOKEN = '7108614081:AAH9Bp1h3QpQ8H1xQYk1eXvZvZvZvZvZvZ';
$TELEGRAM_CHAT_ID = '@M_laleh';

// دریافت داده‌های فرم
$input = json_decode(file_get_contents('php://input'), true);

if (!$input) {
    echo json_encode(['success' => false, 'error' => 'داده‌ای دریافت نشد']);
    exit;
}

// ایجاد پیام
$message = "📅 *درخواست رزرو مشاوره جدید*\n\n" .
           "👤 *نام:* " . $input['full-name'] . "\n" .
           "📞 *تلفن:* " . $input['phone'] . "\n" .
           "📧 *ایمیل:* " . ($input['email'] ?? 'ندارد') . "\n" .
           "🎯 *خدمات:* " . $input['service'] . "\n" .
           "📝 *توضیحات:* " . ($input['notes'] ?? 'ندارد') . "\n" .
           "⏰ *زمان ثبت:* " . date('Y-m-d H:i:s');

// ارسال به تلگرام
$url = "https://api.telegram.org/bot{$TELEGRAM_BOT_TOKEN}/sendMessage";
$data = [
    'chat_id' => $TELEGRAM_CHAT_ID,
    'text' => $message,
    'parse_mode' => 'Markdown'
];

$ch = curl_init();
curl_setopt($ch, CURLOPT_URL, $url);
curl_setopt($ch, CURLOPT_POST, true);
curl_setopt($ch, CURLOPT_POSTFIELDS, $data);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
curl_setopt($ch, CURLOPT_TIMEOUT, 10);

$response = curl_exec($ch);
$http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);

if ($http_code === 200) {
    echo json_encode(['success' => true]);
} else {
    // ذخیره در فایل به عنوان پشتیبان
    $backup_data = [
        'timestamp' => date('Y-m-d H:i:s'),
        'data' => $input,
        'telegram_response' => $response
    ];
    
    file_put_contents('telegram_backup.txt', json_encode($backup_data) . "\n", FILE_APPEND);
    echo json_encode(['success' => false, 'error' => 'خطا در ارسال به تلگرام']);
}
?>
