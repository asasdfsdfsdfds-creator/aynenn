<?php
// reset_password.php - Kullanıcının yeni şifresini belirlediği sayfa.
require_once 'includes/init.php';

// Zaten giriş yapmışsa ana sayfaya yönlendir
if ($user_is_logged_in) {
    header('Location: index.php');
    exit;
}

// URL'den token'ı al
$reset_token = $_GET['token'] ?? null;

// Token yoksa veya formatı bozuksa hata ver (64 hex karakter olmalı)
if (!$reset_token || !preg_match('/^[a-f0-9]{64}$/i', $reset_token)) {
    // Hata mesajını daha kullanıcı dostu yapabiliriz, belki login'e yönlendiririz.
    // Bu örnekte basit bir die() kullanıyoruz.
     include 'templates/header.php'; // Hata sayfası için başlığı yükle
     echo '<div class="min-h-screen flex items-center justify-center bg-slate-100 py-12 px-4 sm:px-6 lg:px-8">
             <div class="max-w-md w-full space-y-8 bg-white p-10 rounded-xl shadow-lg text-center">
                <h2 class="text-2xl font-extrabold text-red-600">Geçersiz veya Eksik Şifre Sıfırlama Kodu</h2>
                <p class="mt-4 text-gray-600">Şifre sıfırlama bağlantınız geçersiz veya süresi dolmuş olabilir. Lütfen işlemi <a href="forgot_password.php" class="text-[#34D399] hover:underline">tekrar başlatın</a>.</p>
             </div>
           </div>';
     exit;
}

// Token geçerli görünüyor, formu göster.
include 'templates/header.php';
?>

<div class="min-h-screen flex items-center justify-center bg-slate-100 py-12 px-4 sm:px-6 lg:px-8">
    <div class="max-w-md w-full space-y-8 bg-white p-6 sm:p-10 rounded-xl shadow-lg">
        <div>
            <h1 class="text-3xl font-bold text-center text-[#34D399] mb-2">aynenn<span class="text-slate-700">.com</span></h1>
            <h2 class="mt-2 text-center text-2xl font-extrabold text-gray-900">
                Yeni Şifreni Belirle (Adım 2/2)
            </h2>
             <p class="mt-2 text-center text-sm text-gray-600">
                Hesabın için yeni bir şifre oluştur.
            </p>
        </div>
        <form id="reset-password-form" class="mt-8 space-y-6" action="#" method="POST">
             <input type="hidden" name="reset_token" value="<?php echo htmlspecialchars($reset_token); ?>">
             <div class="rounded-md shadow-sm space-y-4">
                 <div>
                    <label for="new_password" class="sr-only">Yeni Şifre</label>
                    <input id="new_password" name="new_password" type="password" required class="appearance-none relative block w-full px-3 py-3 border border-gray-300 placeholder-gray-500 text-gray-900 rounded-md focus:outline-none focus:ring-emerald-500 focus:border-emerald-500 sm:text-sm" placeholder="Yeni Şifre (en az 6 karakter)">
                </div>
                <div>
                    <label for="confirm_password" class="sr-only">Yeni Şifre Tekrar</label>
                    <input id="confirm_password" name="confirm_password" type="password" required class="appearance-none relative block w-full px-3 py-3 border border-gray-300 placeholder-gray-500 text-gray-900 rounded-md focus:outline-none focus:ring-emerald-500 focus:border-emerald-500 sm:text-sm" placeholder="Yeni Şifreni Tekrar Gir">
                </div>
            </div>

            <div id="form-error" class="text-red-500 text-sm hidden"></div>
            <div id="form-success" class="text-green-600 text-sm hidden"></div>

            <div>
                <button type="submit" id="submit-reset" class="group relative w-full flex justify-center py-3 px-4 border border-transparent text-sm font-medium rounded-md text-white bg-[#34D399] hover:bg-emerald-500 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-emerald-500">
                    Şifreyi Güncelle
                </button>
            </div>
        </form>
    </div>
</div>

<script>
document.getElementById('reset-password-form').addEventListener('submit', async function(e) {
    e.preventDefault();
    const form = e.target;
    const formData = new FormData(form);
    const errorDiv = document.getElementById('form-error');
    const successDiv = document.getElementById('form-success');
    const submitBtn = document.getElementById('submit-reset');
    errorDiv.textContent = '';
    errorDiv.classList.add('hidden');
    successDiv.textContent = '';
    successDiv.classList.add('hidden');
    submitBtn.disabled = true;
    submitBtn.textContent = 'Güncelleniyor...';

    const newPassword = formData.get('new_password');
    const confirmPassword = formData.get('confirm_password');

    if (newPassword !== confirmPassword) {
        errorDiv.textContent = 'Şifreler eşleşmiyor.';
        errorDiv.classList.remove('hidden');
        submitBtn.disabled = false;
        submitBtn.textContent = 'Şifreyi Güncelle';
        return;
    }
     if (newPassword.length < 6) {
        errorDiv.textContent = 'Yeni şifre en az 6 karakter olmalıdır.';
        errorDiv.classList.remove('hidden');
        submitBtn.disabled = false;
        submitBtn.textContent = 'Şifreyi Güncelle';
        return;
    }


    try {
        const response = await fetch('api/reset_password_action.php', {
            method: 'POST',
            body: formData
        });
        const result = await response.json();

        if (result.success) {
            successDiv.textContent = 'Şifren başarıyla güncellendi! Giriş sayfasına yönlendiriliyorsun...';
            successDiv.classList.remove('hidden');
            form.reset(); // Formu temizle
             setTimeout(() => {
                window.location.href = 'login.php?reset=success'; // Başarı mesajıyla login'e yönlendir
             }, 3000); // 3 saniye sonra yönlendir
        } else {
            errorDiv.textContent = result.message || 'Şifre güncellenirken bir hata oluştu.';
            errorDiv.classList.remove('hidden');
            submitBtn.disabled = false;
            submitBtn.textContent = 'Şifreyi Güncelle';
        }
    } catch (error) {
        errorDiv.textContent = 'Bir ağ hatası oluştu. Lütfen tekrar deneyin.';
        errorDiv.classList.remove('hidden');
        submitBtn.disabled = false;
        submitBtn.textContent = 'Şifreyi Güncelle';
    }
});
</script>

</body>
</html>
