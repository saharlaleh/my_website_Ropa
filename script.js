// Telegram Bot Configuration
const TELEGRAM_BOT_TOKEN = '7108614081:AAH9Bp1h3QpQ8H1xQYk1eXvZvZvZvZvZvZ'; // توکن ربات تلگرام
const TELEGRAM_CHAT_ID = '@M_laleh'; // آیدی کانال/چت تلگرام

// Initialize Forms
function initializeForms() {
    initializeBookingForm();
}

// Initialize Booking Form
function initializeBookingForm() {
    const bookingForm = document.getElementById('booking-form');
    
    if (bookingForm) {
        bookingForm.addEventListener('submit', function(e) {
            e.preventDefault();
            
            if (validateForm(this)) {
                const formData = new FormData(this);
                const formObject = Object.fromEntries(formData.entries());
                
                // Show loading state
                const submitBtn = this.querySelector('button[type="submit"]');
                const originalText = submitBtn.innerHTML;
                submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> در حال ارسال...';
                submitBtn.disabled = true;
                
                // Send to Telegram
                sendToTelegram(formObject, 'booking')
                    .then(() => {
                        showFormAlert('درخواست شما با موفقیت ارسال شد! همکاران ما به زودی با شما تماس خواهند گرفت.', 'success');
                        this.reset();
                    })
                    .catch(error => {
                        console.error('Error:', error);
                        showFormAlert('خطا در ارسال درخواست. لطفاً دوباره تلاش کنید.', 'error');
                    })
                    .finally(() => {
                        submitBtn.innerHTML = originalText;
                        submitBtn.disabled = false;
                    });
            }
        });
    }
}

// Validate Form
function validateForm(form) {
    let isValid = true;
    const inputs = form.querySelectorAll('input[required], select[required], textarea[required]');
    
    // Clear previous errors
    form.querySelectorAll('.error').forEach(el => el.classList.remove('error'));
    
    inputs.forEach(input => {
        if (!input.value.trim()) {
            input.classList.add('error');
            isValid = false;
        }
        
        // Phone validation
        if (input.type === 'tel' && input.value.trim()) {
            const phoneRegex = /^(\+98|0)?9\d{9}$/;
            if (!phoneRegex.test(input.value.trim().replace(/\s/g, ''))) {
                input.classList.add('error');
                isValid = false;
                showFormAlert('شماره تلفن وارد شده معتبر نیست.', 'error');
            }
        }
        
        // Email validation
        if (input.type === 'email' && input.value.trim()) {
            const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
            if (!emailRegex.test(input.value.trim())) {
                input.classList.add('error');
                isValid = false;
                showFormAlert('آدرس ایمیل وارد شده معتبر نیست.', 'error');
            }
        }
    });
    
    // Check agreement
    const agreement = form.querySelector('input[type="checkbox"][required]');
    if (agreement && !agreement.checked) {
        agreement.classList.add('error');
        isValid = false;
    }
    
    return isValid;
}

// Send Data to Telegram
async function sendToTelegram(data, formType) {
    let message = '';
    
    switch (formType) {
        case 'booking':
            message = `📅 درخواست رزرو مشاوره جدید\n\n` +
                     `👤 نام: ${data['full-name']}\n` +
                     `📞 تلفن: ${data.phone}\n` +
                     `📧 ایمیل: ${data.email || 'ندارد'}\n` +
                     `🎯 خدمات: ${data.service}\n` +
                     `📝 توضیحات: ${data.notes || 'ندارد'}\n` +
                     `⏰ زمان ثبت: ${new Date().toLocaleString('fa-IR')}`;
            break;
            
        case 'contact':
            message = `📞 تماس جدید\n\n` +
                     `👤 نام: ${data.name}\n` +
                     `📞 تلفن: ${data.phone}\n` +
                     `📧 ایمیل: ${data.email || 'ندارد'}\n` +
                     `📝 موضوع: ${data.subject}\n` +
                     `💬 پیام: ${data.message}\n` +
                     `⏰ زمان ثبت: ${new Date().toLocaleString('fa-IR')}`;
            break;
            
        default:
            message = `📋 فرم جدید\n\n` +
                     Object.entries(data)
                         .map(([key, value]) => `${key}: ${value}`)
                         .join('\n') +
                     `\n⏰ زمان ثبت: ${new Date().toLocaleString('fa-IR')}`;
    }
    
    // Try to send via Telegram Bot API
    try {
        const response = await fetch(`https://api.telegram.org/bot${TELEGRAM_BOT_TOKEN}/sendMessage`, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
            },
            body: JSON.stringify({
                chat_id: TELEGRAM_CHAT_ID,
                text: message,
                parse_mode: 'HTML'
            })
        });
        
        const result = await response.json();
        
        if (!result.ok) {
            throw new Error('Telegram API error');
        }
        
        return result;
    } catch (error) {
        console.error('Telegram API error:', error);
        
        // Fallback: Open Telegram app with pre-filled message
        const telegramUrl = `https://t.me/share/url?url=${encodeURIComponent('https://t.me/M_laleh')}&text=${encodeURIComponent(message)}`;
        window.open(telegramUrl, '_blank');
        
        throw error; // Re-throw to handle in calling function
    }
}

// Show Form Alert
function showFormAlert(message, type) {
    // Remove existing alerts
    const existingAlerts = document.querySelectorAll('.form-alert');
    existingAlerts.forEach(alert => alert.remove());
    
    // Create new alert
    const alertDiv = document.createElement('div');
    alertDiv.className = `form-alert ${type}`;
    alertDiv.innerHTML = `
        <i class="fas fa-${type === 'success' ? 'check' : 'exclamation'}-circle"></i>
        <p>${message}</p>
        <button class="close-alert"><i class="fas fa-times"></i></button>
    `;
    
    // Find the form and insert alert
    const form = document.querySelector('form');
    if (form) {
        form.insertBefore(alertDiv, form.firstChild);
        
        // Auto-remove after 5 seconds
        setTimeout(() => {
            alertDiv.classList.add('fade-out');
            setTimeout(() => alertDiv.remove(), 300);
        }, 5000);
        
        // Close button functionality
        alertDiv.querySelector('.close-alert').addEventListener('click', () => {
            alertDiv.classList.add('fade-out');
            setTimeout(() => alertDiv.remove(), 300);
        });
    }
}

// Mobile Menu Toggle
function initMobileMenu() {
    const hamburger = document.querySelector('.hamburger');
    const mainNav = document.querySelector('.main-nav');
    
    if (hamburger && mainNav) {
        hamburger.addEventListener('click', () => {
            hamburger.classList.toggle('active');
            mainNav.classList.toggle('active');
        });
    }
}

// FAQ Accordion
function initFAQAccordion() {
    const faqQuestions = document.querySelectorAll('.faq-question');
    
    faqQuestions.forEach(question => {
        question.addEventListener('click', () => {
            const faqItem = question.parentElement;
            faqItem.classList.toggle('active');
        });
    });
}

// Initialize everything when DOM is loaded
document.addEventListener('DOMContentLoaded', function() {
    initializeForms();
    initMobileMenu();
    initFAQAccordion();
});
    
    // Load user preferences
    const preferences = JSON.parse(localStorage.getItem('preferences')) || {};
    if (preferences.theme) {
        document.documentElement.setAttribute('data-theme', preferences.theme);
    }
    if (preferences.language) {
        i18n.setLanguage(preferences.language);
    }


// Export for use in other modules
if (typeof module !== 'undefined' && module.exports) {
    module.exports = {
        initializeApp,
        sendToTelegram,
        showToast,
        formatCurrency,
        formatDate,
        debounce,
        throttle,
        copyToClipboard,
        shareOnSocialMedia,
        i18n
    };
}