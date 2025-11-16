<?php
// login.php - Kullanıcı giriş sayfası.
// GÜNCELLEME: Tasarım tamamen yenilendi. Modern, iki bölümlü (split-screen) düzene geçildi.
require_once 'includes/init.php';

if ($user_is_logged_in) {
    header('Location: index.php');
    exit;
}

include 'templates/header.php';
?>

<!-- YENİ: Stil Geliştirmeleri (Tasarım Değişikliği) -->
<style>
    /* Arka planın body'den gelmesi yerine burada tanımlayalım */
    body {
        background-color: #f3f4f6; /* bg-gray-100 */
    }

    /* Kart için giriş animasyonu */
    @keyframes cardFadeIn {
        from {
            opacity: 0;
            transform: translateY(20px);
        }
        to {
            opacity: 1;
            transform: translateY(0);
        }
    }

    .animate-card-in {
        animation: cardFadeIn 0.7s ease-out forwards;
    }

    /* Input alanlarına daha yumuşak bir focus */
    input:focus {
        --tw-ring-color: rgb(52 211 153 / 0.3); /* Ana rengin %30 opasiteli hali */
        box-shadow: var(--tw-ring-inset) 0 0 0 calc(3px + var(--tw-ring-offset-width)) var(--tw-ring-color);
        border-color: #34D399;
    }

    /* Butonlara ekstra "pop" efekti */
    .auth-button {
        transition: all 0.3s ease;
        box-shadow: 0 4px 15px -5px rgb(52 211 153 / 0.4); /* Ana renge uygun hafif gölge */
        border-radius: 0.5rem; /* rounded-md */
    }

    .auth-button:hover:not(:disabled) {
        transform: translateY(-2px) scale(1.01);
        box-shadow: 0 6px 20px -5px rgb(52 211 153 / 0.6);
    }
    
    .auth-button:active:not(:disabled) {
        transform: translateY(0px) scale(1);
    }

    /* Şifre gösterme ikonu */
    .password-toggle-icon {
        position: absolute;
        top: 50%;
        right: 0;
        transform: translateY(-50%);
        padding: 0 0.75rem; /* 12px (pr-3) */
        cursor: pointer;
        color: #9ca3af; /* text-gray-400 */
        transition: color 0.2s ease;
    }
    .password-toggle-icon:hover {
        color: #34D399;
    }
</style>
<!-- YENİ Stiller Son -->


<!-- YENİ: İki Bölümlü Ana Konteyner -->
<div class="min-h-screen flex">

    <!-- 1. SOL BÖLÜM (Görsel Alan - Sadece geniş ekranlarda görünür) -->
    <div class="hidden lg:flex w-1/2 flex-col justify-center items-center bg-gradient-to-br from-[#34D399] to-emerald-600 p-12 text-white relative overflow-hidden">
        <!-- Dekoratif daireler -->
        <div class="absolute -top-20 -left-20 w-72 h-72 bg-white/10 rounded-full opacity-50"></div>
        <div class="absolute -bottom-20 -right-20 w-72 h-72 bg-white/10 rounded-full opacity-50"></div>
        
        <div class="z-10 text-center">
            <h1 class="text-6xl font-bold">aynenn<span class="font-light">.com</span></h1>
            <p class="mt-4 text-lg text-emerald-100">Tekrar hoş geldin! Giriş yap ve keşfetmeye başla.</p>
        </div>
    </div>

    <!-- 2. SAĞ BÖLÜM (Form Alanı - Mobil'de tam ekran) -->
    <div class="w-full lg:w-1/2 flex items-center justify-center bg-gray-100">
        
        <!-- Form Kartı (Yeni 'auth-card' tanımı) -->
        <div class="max-w-md w-full bg-white p-8 sm:p-12 shadow-xl rounded-2xl animate-card-in m-4">
            
            <!-- Logo (Mobil ve tablet için burada) -->
            <div class="flex justify-center items-baseline auth-logo lg:hidden mb-6">
                <h1 class="text-5xl font-bold text-[#34D399]">aynenn</h1>
                <span class="text-3xl font-semibold text-slate-600 ml-1">.com</span>
            </div>
            
            <div>
                <h2 class="text-center text-3xl font-extrabold text-gray-900">
                    Hesabına giriş yap
                </h2>
                <p class="mt-2 text-center text-sm text-gray-600">
                    veya
                    <a href="register.php" class="font-medium text-[#34D399] hover:text-emerald-500">
                        yeni bir hesap oluştur
                    </a>
                </p>
            </div>
            
            <!-- Input'ları ayıran -space-y-px kaldırıldı, form'a space-y-6 eklendi -->
            <form id="login-form" class="mt-8 space-y-6" action="#" method="POST">
                
                <!-- Kullanıcı Adı Alanı -->
                <div class="relative">
                     <span class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                        <svg class="h-5 w-5 text-gray-400" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor">
                          <path fill-rule="evenodd" d="M10 9a3 3 0 100-6 3 3 0 000 6zm-7 9a7 7 0 1114 0H3z" clip-rule="evenodd" />
                        </svg>
                     </span>
                    <input id="username" name="username" type="text" autocomplete="username" required class="appearance-none relative block w-full pl-10 pr-3 py-3 border border-gray-300 placeholder-gray-500 text-gray-900 rounded-md focus:outline-none focus:ring-emerald-500 focus:border-emerald-500 focus:z-10 sm:text-sm" placeholder="Kullanıcı Adı">
                </div>
                 <!-- Şifre Alanı -->
                <div class="relative">
                     <span class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                         <svg class="h-5 w-5 text-gray-400" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor">
                           <path fill-rule="evenodd" d="M18 8a6 6 0 01-7.743 5.743L10 14l-1 1-1 1H6v2H2v-4l4.257-4.257A6 6 0 1118 8zm-6-4a1 1 0 100 2 1 1 0 000-2z" clip-rule="evenodd" />
                         </svg>
                     </span>
                    <input id="password" name="password" type="password" autocomplete="current-password" required class="appearance-none relative block w-full pl-10 pr-10 py-3 border border-gray-300 placeholder-gray-500 text-gray-900 rounded-md focus:outline-none focus:ring-emerald-500 focus:border-emerald-500 focus:z-10 sm:text-sm" placeholder="Şifre">
                    <!-- Şifre Gösterme İkonu -->
                    <span class="password-toggle-icon" data-target="password">
                         <svg class="h-5 w-5 eye-icon" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor">
                            <path d="M10 12a2 2 0 100-4 2 2 0 000 4z" />
                            <path fill-rule="evenodd" d="M.458 10C1.732 5.943 5.522 3 10 3s8.268 2.943 9.542 7c-1.274 4.057-5.022 7-9.542 7S1.732 14.057.458 10zM14 10a4 4 0 11-8 0 4 4 0 018 0z" clip-rule="evenodd" />
                         </svg>
                         <svg class="h-5 w-5 eye-off-icon hidden" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor">
                           <path fill-rule="evenodd" d="M13.477 14.89A6 6 0 015.11 6.523l8.367 8.367zm1.414-1.414L6.523 5.11A6 6 0 0114.89 13.477zM18 10c-1.579-4.736-6.075-8-10-8C3.125 2 .83 4.295.458 5.477a.75.75 0 000 .546C1.732 14.057 5.522 17 10 17s8.268-2.943 9.542-7a.75.75 0 000-.546C19.17 5.705 16.875 2 10 2zM10 14a4 4 0 100-8 4 4 0 000 8z" clip-rule="evenodd" />
                         </svg>
                    </span>
                </div>

                <div class="flex items-center justify-between">
                    <div class="flex items-center">
                        <input id="remember_me" name="remember_me" type="checkbox" class="h-4 w-4 text-[#34D399] focus:ring-emerald-500 border-gray-300 rounded">
                        <label for="remember_me" class="ml-2 block text-sm text-gray-900">
                            Beni Hatırla
                        </label>
                    </div>
                    <div class="text-sm">
                        <a href="forgot_password.php" class="font-medium text-[#34D399] hover:text-emerald-500">
                            Şifreni mi unuttun?
                        </a>
                    </div>
                </div>

                <!-- Hata Mesajı Alanı -->
                <div id="form-error" class="hidden p-3 bg-red-50 border border-red-200 rounded-md text-sm text-red-700 flex items-center">
                     <svg class="w-5 h-5 mr-2 flex-shrink-0" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor">
                      <path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7 4a1 1 0 11-2 0 1 1 0 012 0zm-1-9a1 1 0 00-1 1v4a1 1 0 102 0V6a1 1 0 00-1-1z" clip-rule="evenodd" />
                     </svg>
                    <span id="error-message-text"></span>
                </div>

                <div>
                    <!-- Buton Efekti için 'auth-button' sınıfı eklendi -->
                    <button type="submit" class="auth-button group relative w-full flex justify-center items-center py-3 px-4 border border-transparent text-sm font-medium rounded-md text-white bg-[#34D399] hover:bg-emerald-500 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-emerald-500 disabled:opacity-50">
                        <span class="button-text">Giriş Yap</span>
                        <svg class="animate-spin ml-2 h-5 w-5 text-white hidden spinner" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                          <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                          <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                        </svg>
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
// Login formu gönderim işlevi
document.getElementById('login-form').addEventListener('submit', async function(e) {
    e.preventDefault();
    const form = e.target;
    const formData = new FormData(form);
    const errorDiv = document.getElementById('form-error');
    const errorText = document.getElementById('error-message-text');
    errorDiv.classList.add('hidden');
    const submitButton = form.querySelector('button[type="submit"]');
    const buttonText = submitButton.querySelector('.button-text');
    const spinner = submitButton.querySelector('.spinner');

    submitButton.disabled = true;
    buttonText.textContent = 'Giriş yapılıyor...';
    spinner.classList.remove('hidden');

    try {
        const response = await fetch('api/login_action.php', {
            method: 'POST',
            body: formData
        });
        const result = await response.json();
        if (result.success) {
            window.location.href = 'index.php';
        } else {
            errorText.textContent = result.message || 'Giriş başarısız oldu.';
            errorDiv.classList.remove('hidden');
            submitButton.disabled = false;
            buttonText.textContent = 'Giriş Yap';
            spinner.classList.add('hidden');
        }
    } catch (error) {
        console.error('Giriş hatası:', error);
        errorText.textContent = 'Bir ağ hatası oluştu. Lütfen tekrar deneyin.';
        errorDiv.classList.remove('hidden');
        submitButton.disabled = false;
        buttonText.textContent = 'Giriş Yap';
        spinner.classList.add('hidden');
    }
});

// Şifre Gösterme/Gizleme İşlevi
document.querySelectorAll('.password-toggle-icon').forEach(icon => {
    icon.addEventListener('click', function() {
        const targetInputId = this.dataset.target;
        const targetInput = document.getElementById(targetInputId);
        const eyeIcon = this.querySelector('.eye-icon');
        const eyeOffIcon = this.querySelector('.eye-off-icon');

        if (targetInput && eyeIcon && eyeOffIcon) {
            if (targetInput.type === 'password') {
                targetInput.type = 'text';
                eyeIcon.classList.add('hidden');
                eyeOffIcon.classList.remove('hidden');
            } else {
                targetInput.type = 'password';
                eyeIcon.classList.remove('hidden');
                eyeOffIcon.classList.add('hidden');
            }
        }
    });
});
</script>

</body>
</html>