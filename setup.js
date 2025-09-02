const fs = require('fs');
const path = require('path');

console.log('در حال راه‌اندازی پروژه مزون روپا...');

// ایجاد پوشه‌های لازم
const directories = [
  'public',
  'data',
  'public/uploads',
  'public/assets',
  'public/assets/images',
  'public/assets/css',
  'public/assets/js'
];

directories.forEach(dir => {
  const dirPath = path.join(__dirname, dir);
  if (!fs.existsSync(dirPath)) {
    fs.mkdirSync(dirPath, { recursive: true });
    console.log(`پوشه ${dir} ایجاد شد.`);
  }
});

console.log('راه‌اندازی پروژه با موفقیت انجام شد.');
console.log('برای نصب وابستگی‌ها، دستور "npm install" را اجرا کنید.');
console.log('برای راه‌اندازی سرور، دستور "npm start" را اجرا کنید.');