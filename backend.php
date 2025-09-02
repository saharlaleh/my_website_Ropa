<?php
header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

// تنظیمات اتصال به دیتابیس
$servername = "localhost";
$username = "username"; // نام کاربری دیتابیس خود را وارد کنید
$password = "password"; // رمز عبور دیتابیس خود را وارد کنید
$dbname = "ropamezon_db"; // نام دیتابیس خود را وارد کنید

// ایجاد اتصال
$conn = new mysqli($servername, $username, $password, $dbname);

// بررسی اتصال
if ($conn->connect_error) {
    die(json_encode([
        'success' => false,
        'message' => 'اتصال به دیتابیس ناموفق بود: ' . $conn->connect_error
    ]));
}

// تنظیم charset به utf8
$conn->set_charset("utf8");

// دریافت درخواست
$request_method = $_SERVER['REQUEST_METHOD'];

if ($request_method == 'POST') {
    // دریافت داده‌های فرم
    $input = json_decode(file_get_contents('php://input'), true);
    
    if (isset($input['action'])) {
        $action = $input['action'];
        
        switch ($action) {
            case 'submit_booking':
                // اعتبارسنجی داده‌ها
                if (!isset($input['name']) || !isset($input['phone']) || 
                    !isset($input['service'])) {
                    echo json_encode([
                        'success' => false,
                        'message' => 'لطفا تمام فیلدهای ضروری را پر کنید.'
                    ]);
                    exit;
                }
                
                // Sanitize داده‌ها
                $name = $conn->real_escape_string(trim($input['name']));
                $phone = $conn->real_escape_string(trim($input['phone']));
                $email = isset($input['email']) ? $conn->real_escape_string(trim($input['email'])) : '';
                $service = $conn->real_escape_string(trim($input['service']));
                $notes = isset($input['notes']) ? $conn->real_escape_string(trim($input['notes'])) : '';
                $date = date('Y-m-d H:i:s');
                
                // درج در دیتابیس
                $sql = "INSERT INTO bookings (name, phone, email, service, notes, created_at) 
                        VALUES ('$name', '$phone', '$email', '$service', '$notes', '$date')";
                
                if ($conn->query($sql) === TRUE) {
                    // ارسال به تلگرام
                    $telegram_message = "📅 درخواست رزرو مشاوره جدید\n\n";
                    $telegram_message .= "👤 نام: $name\n";
                    $telegram_message .= "📞 تلفن: $phone\n";
                    $telegram_message .= "📧 ایمیل: " . ($email ?: 'ندارد') . "\n";
                    $telegram_message .= "🎯 خدمات: $service\n";
                    $telegram_message .= "📝 توضیحات: " . ($notes ?: 'ندارد') . "\n";
                    $telegram_message .= "⏰ زمان ثبت: " . date('Y-m-d H:i:s');
                    
                    $telegram_bot_token = 'YOUR_BOT_TOKEN'; // توکن ربات تلگرام خود را وارد کنید
                    $telegram_chat_id = 'YOUR_CHAT_ID'; // آیدی چت تلگرام خود را وارد کنید
                    
                    $telegram_url = "https://api.telegram.org/bot$telegram_bot_token/sendMessage";
                    $telegram_data = [
                        'chat_id' => $telegram_chat_id,
                        'text' => $telegram_message,
                        'parse_mode' => 'HTML'
                    ];
                    
                    $ch = curl_init();
                    curl_setopt($ch, CURLOPT_URL, $telegram_url);
                    curl_setopt($ch, CURLOPT_POST, 1);
                    curl_setopt($ch, CURLOPT_POSTFIELDS, $telegram_data);
                    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
                    $telegram_result = curl_exec($ch);
                    curl_close($ch);
                    
                    echo json_encode([
                        'success' => true,
                        'message' => 'درخواست شما با موفقیت ثبت شد. همکاران ما به زودی با شما تماس خواهند گرفت.'
                    ]);
                } else {
                    echo json_encode([
                        'success' => false,
                        'message' => 'خطا در ثبت اطلاعات: ' . $conn->error
                    ]);
                }
                break;
                
            default:
                echo json_encode([
                    'success' => false,
                    'message' => 'عملیات نامعتبر'
                ]);
        }
    } else {
        echo json_encode([
            'success' => false,
            'message' => 'عملیات مشخص نشده است'
        ]);
    }
} else {
    echo json_encode([
        'success' => false,
        'message' => 'متد درخواست نامعتبر است'
    ]);
}

$conn->close();
?>