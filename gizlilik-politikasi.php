<?php
require_once __DIR__ . '/includes/init.php';
$SITE_NAME     = 'aynenn.com';
$PLATFORM_NAME = 'Aynenn';
$COMPANY_NAME  = getenv('COMPANY_NAME') ?: 'Aynenn (Platform)';
$DATA_CONTACT  = getenv('DATA_CONTACT_EMAIL') ?: 'kvkk@aynenn.com';
$LEGAL_CONTACT = getenv('LEGAL_CONTACT_EMAIL') ?: 'legal@aynenn.com';
$ADDRESS       = getenv('COMPANY_ADDRESS') ?: 'Türkiye';
include __DIR__ . '/templates/header.php';
?>
<main class="container mx-auto px-4 py-6 prose max-w-none"><div class="bg-slate-50 py-8"><div class="max-w-5xl mx-auto px-4"><div class="bg-white rounded-2xl shadow p-6 md:p-8">
<div class="flex items-center justify-between py-4">
  <a href="/index.php" class="font-semibold text-slate-800 hover:text-slate-900">Aynenn</a>
  <a href="/index.php" class="text-sm text-slate-600 hover:text-slate-800 underline">Akışa dön</a>
</div>
<h1 class="text-2xl font-semibold text-slate-900 mb-4">Gizlilik Politikası</h1>
<p class="text-slate-700 mb-4"><strong>Veri sorumlusu:</strong> Aynenn (bireysel) — <strong>E‑posta:</strong> iletisim@aynenn.com — <strong>Adres:</strong> Çorum, Türkiye</p>
<h2 class="text-xl font-semibold text-slate-900 mt-6 mb-2">1. İşlenen Veriler</h2>
<ul class="list-disc pl-5 text-slate-700">
  <li>Hesap/iletişim: e‑posta, kullanıcı adı, parola özetleri</li>
  <li>Kullanım/log: IP, tarayıcı/cihaz bilgisi, tarih/saat, güvenlik logları</li>
  <li>İçerik: gönderiler, yorumlar, beğeniler, şikâyet kayıtları</li>
  <li>Çerezler: oturum, tercih, performans (ayrıntı: Çerez Politikası)</li>
</ul>
<h2 class="text-xl font-semibold text-slate-900 mt-6 mb-2">2. Amaç ve Hukuki Sebep</h2>
<ul class="list-disc pl-5 text-slate-700">
  <li>Hizmetin sunulması/üyelik yönetimi</li>
  <li>Güvenlik ve kötüye kullanımın önlenmesi (meşru menfaat)</li>
  <li>Hukuki yükümlülüklerin yerine getirilmesi</li>
  <li>Rıza gerektiren işlemler için açık rıza</li>
</ul>
<h2 class="text-xl font-semibold text-slate-900 mt-6 mb-2">3. Aktarımlar</h2>
<p class="text-slate-700">Barındırma, e‑posta ve güvenlik hizmet sağlayıcılarıyla sözleşmesel ve KVKK’ya uygun paylaşımlar yapılabilir; kanunen yetkili kurumlara bildirim yükümlülükleri saklıdır.</p>
<h2 class="text-xl font-semibold text-slate-900 mt-6 mb-2">4. Saklama Süreleri</h2>
<p class="text-slate-700">Hesap açık kaldığı sürece ve yasal zamanaşımı boyunca; loglar güvenlik/yükümlülükler için makul süre tutulur. Süre sonunda silme/yok etme/anonimleştirme uygulanır.</p>
<h2 class="text-xl font-semibold text-slate-900 mt-6 mb-2">5. Hakların</h2>
<p class="text-slate-700">KVKK m.11 kapsamındaki haklarını kullanmak için <a class="underline" href="mailto:iletisim@aynenn.com">iletisim@aynenn.com</a> adresine başvurabilirsin. Başvurular en geç 30 gün içinde yanıtlanır.</p>
<h2 class="text-xl font-semibold text-slate-900 mt-6 mb-2">6. Değişiklik</h2>
<p class="text-slate-700">Politika gerektiğinde güncellenebilir; yürürlük tarihi üstte yer alır.</p>
</div></div></div></main>
<?php include __DIR__ . '/templates/footer.php'; ?>
