<?php
// register.php - Yeni kullanıcı kayıt sayfası.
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

    .auth-button:hover:not(:disabled):not(.pointer-events-none) {
        transform: translateY(-2px) scale(1.01);
        box-shadow: 0 6px 20px -5px rgb(52 211 153 / 0.6);
    }
    
    .auth-button:active:not(:disabled):not(.pointer-events-none) {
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
            <p class="mt-4 text-lg text-emerald-100">Yeni maceralara atılmak için aramıza katıl.</p>
        </div>
    </div>

    <!-- 2. SAĞ BÖLÜM (Form Alanı - Mobil'de tam ekran) -->
    <div class="w-full lg:w-1/2 flex items-center justify-center bg-gray-100 py-12">
        
        <!-- Form Kartı (Yeni 'auth-card' tanımı) -->
        <div class="max-w-md w-full bg-white p-8 sm:p-12 shadow-xl rounded-2xl animate-card-in m-4">
            
            <!-- Logo (Mobil ve tablet için burada) -->
            <div class="flex justify-center items-baseline auth-logo lg:hidden mb-6">
                <h1 class="text-5xl font-bold text-[#34D399]">aynenn</h1>
                <span class="text-3xl font-semibold text-slate-600 ml-1">.com</span>
            </div>
            
            <div>
                <h2 id="register-title" class="text-center text-3xl font-extrabold text-gray-900">
                    Yeni hesap oluştur
                </h2>
                <p id="login-link-p" class="mt-2 text-center text-sm text-gray-600">
                    Zaten bir hesabın var mı?
                    <a href="login.php" class="font-medium text-[#34D399] hover:text-emerald-500">
                        Giriş yap
                    </a>
                </p>
            </div>

            <!-- Kayıt Formu (Başlangıçta Görünür) -->
            <form id="register-form" class="mt-8 space-y-6" action="#" method="POST">
                
                <!-- Kullanıcı Adı Alanı -->
                 <div class="relative">
                     <span class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                        <svg class="h-5 w-5 text-gray-400" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor">
                          <path fill-rule="evenodd" d="M10 9a3 3 0 100-6 3 3 0 000 6zm-7 9a7 7 0 1114 0H3z" clip-rule="evenodd" />
                        </svg>
                     </span>
                    <input id="username" name="username" type="text" required class="appearance-none relative block w-full pl-10 pr-3 py-3 border border-gray-300 placeholder-gray-500 text-gray-900 rounded-md focus:outline-none focus:ring-emerald-500 focus:border-emerald-500 focus:z-10 sm:text-sm" placeholder="Kullanıcı Adı (en az 3 karakter)">
                </div>
                
                <!-- Şifre Alanı -->
                <div class="relative">
                    <span class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                         <svg class="h-5 w-5 text-gray-400" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor">
                           <path fill-rule="evenodd" d="M18 8a6 6 0 01-7.743 5.743L10 14l-1 1-1 1H6v2H2v-4l4.257-4.257A6 6 0 1118 8zm-6-4a1 1 0 100 2 1 1 0 000-2z" clip-rule="evenodd" />
                         </svg>
                     </span>
                    <input id="password" name="password" type="password" required class="appearance-none relative block w-full pl-10 pr-10 py-3 border border-gray-300 placeholder-gray-500 text-gray-900 rounded-md focus:outline-none focus:ring-emerald-500 focus:border-emerald-500 focus:z-10 sm:text-sm" placeholder="Şifre (en az 6 karakter)">
                    <span class="password-toggle-icon" data-target="password">
                         <svg class="h-5 w-5 eye-icon" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor"><path d="M10 12a2 2 0 100-4 2 2 0 000 4z" /><path fill-rule="evenodd" d="M.458 10C1.732 5.943 5.522 3 10 3s8.268 2.943 9.542 7c-1.274 4.057-5.022 7-9.542 7S1.732 14.057.458 10zM14 10a4 4 0 11-8 0 4 4 0 018 0z" clip-rule="evenodd" /></svg>
                         <svg class="h-5 w-5 eye-off-icon hidden" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor"><path fill-rule="evenodd" d="M13.477 14.89A6 6 0 015.11 6.523l8.367 8.367zm1.414-1.414L6.523 5.11A6 6 0 0114.89 13.477zM18 10c-1.579-4.736-6.075-8-10-8C3.125 2 .83 4.295.458 5.477a.75.75 0 000 .546C1.732 14.057 5.522 17 10 17s8.268-2.943 9.542-7a.75.75 0 000-.546C19.17 5.705 16.875 2 10 2zM10 14a4 4 0 100-8 4 4 0 000 8z" clip-rule="evenodd" /></svg>
                    </span>
                </div>
                
                <!-- Şifre Tekrar Alanı -->
                 <div class="relative">
                    <span class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                         <svg class="h-5 w-5 text-gray-400" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor">
                           <path fill-rule="evenodd" d="M18 8a6 6 0 01-7.743 5.743L10 14l-1 1-1 1H6v2H2v-4l4.257-4.257A6 6 0 1118 8zm-6-4a1 1 0 100 2 1 1 0 000-2z" clip-rule="evenodd" />
                         </svg>
                     </span>
                    <input id="password-confirm" name="password_confirm" type="password" required class="appearance-none relative block w-full pl-10 pr-10 py-3 border border-gray-300 placeholder-gray-500 text-gray-900 rounded-md focus:outline-none focus:ring-emerald-500 focus:border-emerald-500 focus:z-10 sm:text-sm" placeholder="Şifreni tekrar yaz">
                     <span class="password-toggle-icon" data-target="password-confirm">
                         <svg class="h-5 w-5 eye-icon" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor"><path d="M10 12a2 2 0 100-4 2 2 0 000 4z" /><path fill-rule="evenodd" d="M.458 10C1.732 5.943 5.522 3 10 3s8.268 2.943 9.542 7c-1.274 4.057-5.022 7-9.542 7S1.732 14.057.458 10zM14 10a4 4 0 11-8 0 4 4 0 018 0z" clip-rule="evenodd" /></svg>
                         <svg class="h-5 w-5 eye-off-icon hidden" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor"><path fill-rule="evenodd" d="M13.477 14.89A6 6 0 015.11 6.523l8.367 8.367zm1.414-1.414L6.523 5.11A6 6 0 0114.89 13.477zM18 10c-1.579-4.736-6.075-8-10-8C3.125 2 .83 4.295.458 5.477a.75.75 0 000 .546C1.732 14.057 5.522 17 10 17s8.268-2.943 9.542-7a.75.75 0 000-.546C19.17 5.705 16.875 2 10 2zM10 14a4 4 0 100-8 4 4 0 000 8z" clip-rule="evenodd" /></svg>
                     </span>
                </div>


                <!-- Hata Mesajı Alanı -->
                <div id="form-error" class="hidden p-3 bg-red-50 border border-red-200 rounded-md text-sm text-red-700 flex items-center">
                     <svg class="w-5 h-5 mr-2 flex-shrink-0" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor">
                      <path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7 4a1 1 0 11-2 0 1 1 0 012 0zm-1-9a1 1 0 00-1 1v4a1 1 0 102 0V6a1 1 0 00-1-1z" clip-rule="evenodd" />
                     </svg>
                     <span id="error-message-text"></span>
                </div>

                <div>
                    <button type="submit" id="register-submit-btn" class="auth-button group relative w-full flex justify-center items-center py-3 px-4 border border-transparent text-sm font-medium rounded-md text-white bg-[#34D399] hover:bg-emerald-500 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-emerald-500 disabled:opacity-50">
                        <span class="button-text">Kayıt Ol</span>
                        <svg class="animate-spin ml-2 h-5 w-5 text-white hidden spinner" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                          <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                          <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                        </svg>
                    </button>
                </div>
            </form>

            <!-- Kurtarma Anahtarı Gösterme Alanı -->
            <div id="recovery-key-section" class="mt-8 space-y-4 hidden text-center">
                 <h2 class="text-xl font-bold text-gray-900">Kayıt Başarılı! Son Bir Adım...</h2>
                 
                 <div class="flex items-start text-sm text-gray-600 text-left bg-yellow-50 p-3 rounded-md border border-yellow-200">
                    <svg class="w-5 h-5 text-yellow-500 mr-2 flex-shrink-0 mt-0.5" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor">
                      <path fill-rule="evenodd" d="M8.257 3.099a.75.75 0 01.986 0l7.064 6.941c.21.207.34.49.376.793.047.386-.06.777-.294 1.057l-4.516 5.373a.75.75 0 01-1.11.026l-4.48-4.997a.75.75 0 01-.019-1.042l7.072-7.151zM9.04 8.783a.75.75 0 10-1.06 1.06l1.22 1.22H6.75a.75.75 0 000 1.5h2.45l-1.22 1.22a.75.75 0 101.06 1.06l2.5-2.5a.75.75 0 000-1.06l-2.5-2.5z" clip-rule="evenodd" />
                    </svg>
                     <p>Lütfen aşağıdaki Kurtarma Anahtarını <strong>güvenli bir yere kaydedin</strong>. Şifrenizi unutursanız hesabınıza tekrar erişmek için <strong>sadece bu anahtarı</strong> kullanabilirsiniz. <strong>Bu anahtar size tekrar gösterilmeyecektir!</strong></p>
                 </div>
                 
                 <div class="bg-yellow-100 border border-yellow-500 text-yellow-800 p-4 rounded-lg" role="alert">
                    <p class="font-bold mb-2">Kurtarma Anahtarınız:</p>
                    <div class="flex items-center justify-center space-x-2">
                        <code id="recovery-key-display" class="text-lg font-mono break-all p-2 bg-yellow-200 rounded text-yellow-900 flex-grow text-left sm:text-center"></code>
                        <button id="copy-key-btn" title="Kopyala" class="p-2 bg-yellow-200 text-yellow-900 hover:bg-yellow-300 rounded focus:outline-none focus:ring-2 focus:ring-yellow-500">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 16H6a2 2 0 01-2-2V6a2 2 0 012-2h8a2 2 0 012 2v2m-6 12h8a2 2 0 002-2v-8a2 2 0 00-2-2h-8a2 2 0 00-2 2v8a2 2 0 002 2z"></path></svg>
                        </button>
                    </div>
                    <p id="copy-status" class="text-xs mt-2 font-medium hidden">Kopyalandı!</p>
                 </div>

                 <div class="flex items-center justify-center mt-4">
                     <input id="key-saved-checkbox" type="checkbox" class="h-4 w-4 text-[#34D399] focus:ring-emerald-500 border-gray-300 rounded">
                     <label for="key-saved-checkbox" class="ml-2 block text-sm text-gray-900">
                         Kurtarma Anahtarını güvenli bir yere kaydettim.
                     </label>
                 </div>

                 <a href="login.php" id="go-to-login-btn" class="auth-button inline-block mt-4 bg-[#34D399] text-white font-bold py-2 px-6 rounded-lg hover:bg-emerald-500 transition duration-300 opacity-50 cursor-not-allowed pointer-events-none">
                     Giriş Yapmaya Git
                 </a>
            </div>

        </div>
    </div>
</div>

<script>
// Kayıt formu gönderim işlevi (aynı kaldı)
document.getElementById('register-form').addEventListener('submit', async function(e) {
    e.preventDefault();
    const form = e.target;
    const formData = new FormData(form);
    const errorDiv = document.getElementById('form-error');
    const errorText = document.getElementById('error-message-text');
    const submitBtn = document.getElementById('register-submit-btn');
    const buttonText = submitBtn.querySelector('.button-text');
    const spinner = submitBtn.querySelector('.spinner');

    errorText.textContent = '';
    errorDiv.classList.add('hidden');

    const usernameInput = formData.get('username');
    const password = formData.get('password');
    const passwordConfirm = formData.get('password_confirm');

    if (usernameInput.length < 3) {
        errorText.textContent = 'Kullanıcı adı en az 3 karakter olmalıdır.';
        errorDiv.classList.remove('hidden');
        return;
    }
     if (password.length < 6) {
        errorText.textContent = 'Şifre en az 6 karakter olmalıdır.';
        errorDiv.classList.remove('hidden');
        return;
    }
    if (password !== passwordConfirm) {
        errorText.textContent = 'Şifreler eşleşmiyor.';
        errorDiv.classList.remove('hidden');
        return;
    }

    submitBtn.disabled = true;
    buttonText.textContent = 'Kayıt Olunuyor...';
    spinner.classList.remove('hidden');

    try {
        const response = await fetch('api/register_action.php', {
            method: 'POST',
            body: formData
        });
        const result = await response.json();

        if (result.success && result.recovery_key) {
            document.getElementById('register-form').classList.add('hidden');
            document.getElementById('register-title').textContent = 'Kayıt Başarılı! Son Bir Adım...';
            document.getElementById('login-link-p').classList.add('hidden');
            document.getElementById('recovery-key-display').textContent = result.recovery_key;
            document.getElementById('recovery-key-section').classList.remove('hidden');
            spinner.classList.add('hidden');
        } else if (result.success && !result.recovery_key) {
             window.location.href = 'login.php?registered=true';
             spinner.classList.add('hidden');
        } else {
            errorText.textContent = result.message || 'Bilinmeyen bir hata oluştu.';
            errorDiv.classList.remove('hidden');
            submitBtn.disabled = false;
            buttonText.textContent = 'Kayıt Ol';
            spinner.classList.add('hidden');
        }
    } catch (error) {
        console.error('Kayıt hatası:', error);
        errorText.textContent = 'Bir ağ hatası oluştu. Lütfen tekrar deneyin.';
        errorDiv.classList.remove('hidden');
        submitBtn.disabled = false;
        buttonText.textContent = 'Kayıt Ol';
        spinner.classList.add('hidden');
    }
});

// Kopyala Butonu İşlevi (aynı kaldı)
const copyBtn = document.getElementById('copy-key-btn');
const keyDisplay = document.getElementById('recovery-key-display');
const copyStatus = document.getElementById('copy-status');

if (copyBtn && keyDisplay && copyStatus) {
    copyBtn.addEventListener('click', () => {
        const keyToCopy = keyDisplay.textContent;
        try {
            const textArea = document.createElement("textarea");
            textArea.value = keyToCopy;
            textArea.style.position = "fixed"; textArea.style.left = "-9999px"; textArea.style.top = "0";
            document.body.appendChild(textArea);
            textArea.focus(); textArea.select();
            document.execCommand('copy');
            document.body.removeChild(textArea);

            copyStatus.textContent = 'Anahtar panoya kopyalandı!';
            copyStatus.className = 'text-xs mt-2 font-medium text-green-600';
            copyStatus.classList.remove('hidden');
            setTimeout(() => { copyStatus.classList.add('hidden'); }, 2500);
        } catch (err) {
            console.error('Kopyalama başarısız oldu: ', err);
            copyStatus.textContent = 'Otomatik kopyalama başarısız! Lütfen manuel kopyalayın.';
            copyStatus.className = 'text-xs mt-2 font-medium text-red-600';
            copyStatus.classList.remove('hidden');
             setTimeout(() => { copyStatus.classList.add('hidden'); }, 4000);
        }
    });
}

// Şartlı Giriş Yap Butonu İşlevi (aynı kaldı)
const keySavedCheckbox = document.getElementById('key-saved-checkbox');
const goToLoginBtn = document.getElementById('go-to-login-btn');

if (keySavedCheckbox && goToLoginBtn) {
    keySavedCheckbox.addEventListener('change', function() {
        if (this.checked) {
            goToLoginBtn.classList.remove('opacity-50', 'cursor-not-allowed', 'pointer-events-none');
        } else {
            goToLoginBtn.classList.add('opacity-50', 'cursor-not-allowed', 'pointer-events-none');
        }
    });
}


// Şifre Gösterme/Gizleme İşlevi (aynı kaldı)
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