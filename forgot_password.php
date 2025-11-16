<?php
// forgot_password.php - Kullanıcının kurtarma anahtarı ile şifre sıfırlama işlemini başlattığı sayfa.
require_once 'includes/init.php';

// Zaten giriş yapmışsa ana sayfaya yönlendir
if ($user_is_logged_in) {
    header('Location: index.php');
    exit;
}

include 'templates/header.php'; // HTML başlığını ve stilleri içerir
?>

<div class="min-h-screen flex items-center justify-center bg-slate-100 py-12 px-4 sm:px-6 lg:px-8">
    <div class="max-w-md w-full space-y-8 bg-white p-6 sm:p-10 rounded-xl shadow-lg">
        <div>
            <h1 class="text-3xl font-bold text-center text-[#34D399] mb-2">aynenn<span class="text-slate-700">.com</span></h1>
            <h2 class="mt-2 text-center text-2xl font-extrabold text-gray-900">
                Şifreni Sıfırla (Adım 1/2)
            </h2>
            <p class="mt-2 text-center text-sm text-gray-600">
                Hesabını kurtarmak için kullanıcı adını ve kayıt sırasında sana verilen Kurtarma Anahtarını gir.
            </p>
        </div>
        <form id="forgot-password-form" class="mt-8 space-y-6">
            <div class="rounded-md shadow-sm -space-y-px">
                <div>
                    <label for="username" class="sr-only">Kullanıcı Adı</label>
                    <input id="username" name="username" type="text" required class="appearance-none rounded-none relative block w-full px-3 py-3 border border-gray-300 placeholder-gray-500 text-gray-900 rounded-t-md focus:outline-none focus:ring-emerald-500 focus:border-emerald-500 focus:z-10 sm:text-sm" placeholder="Kullanıcı Adı">
                </div>
                <div>
                    <label for="recovery_key" class="sr-only">Kurtarma Anahtarı</label>
                    <input id="recovery_key" name="recovery_key" type="text" required pattern="[a-f0-9]{32}" title="32 karakterlik kurtarma anahtarı" class="appearance-none rounded-none relative block w-full px-3 py-3 border border-gray-300 placeholder-gray-500 text-gray-900 rounded-b-md focus:outline-none focus:ring-emerald-500 focus:border-emerald-500 focus:z-10 sm:text-sm" placeholder="Kurtarma Anahtarı">
                     <p class="mt-1 text-xs text-gray-500 px-1">Kayıt sırasında size verilen 32 karakterlik anahtar.</p>
                </div>
            </div>

            <div id="form-error" class="text-red-500 text-sm hidden"></div>

            <div>
                <button type="submit" class="group relative w-full flex justify-center py-3 px-4 border border-transparent text-sm font-medium rounded-md text-white bg-[#34D399] hover:bg-emerald-500 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-emerald-500">
                    Anahtarı Doğrula ve Devam Et
                </button>
            </div>
             <div class="text-sm text-center">
                <a href="login.php" class="font-medium text-slate-600 hover:text-[#34D399]">
                    Giriş yapmaya geri dön
                </a>
            </div>
        </form>
    </div>
</div>

<script>
document.getElementById('forgot-password-form').addEventListener('submit', async function(e) {
    e.preventDefault();
    const form = e.target;
    const formData = new FormData(form);
    const errorDiv = document.getElementById('form-error');
    errorDiv.classList.add('hidden');
    const submitButton = form.querySelector('button[type="submit"]');
    submitButton.disabled = true;
    submitButton.textContent = 'Doğrulanıyor...';

    try {
        const response = await fetch('api/verify_recovery_key.php', {
            method: 'POST',
            body: formData
        });
        const result = await response.json();
        if (result.success && result.reset_token) {
            // Başarılı: reset_password.php sayfasına token ile yönlendir
            window.location.href = `reset_password.php?token=${result.reset_token}`;
        } else {
            // Hata: API'den gelen mesajı ve debug bilgisini göster
            let errorMessage = result.message || 'Bir hata oluştu.';
            if (result.debug_info) { // GÜNCELLENDİ: Debug bilgisini ekle
                errorMessage += ` (Detay: ${result.debug_info})`;
            }
            errorDiv.textContent = errorMessage;
            errorDiv.classList.remove('hidden');
            submitButton.disabled = false;
            submitButton.textContent = 'Anahtarı Doğrula ve Devam Et';
        }
    } catch (error) {
        console.error('Doğrulama hatası:', error);
        errorDiv.textContent = 'Bir ağ hatası oluştu. Lütfen tekrar deneyin.';
        errorDiv.classList.remove('hidden');
        submitButton.disabled = false;
        submitButton.textContent = 'Anahtarı Doğrula ve Devam Et';
    }
});
</script>

</body>
</html>

