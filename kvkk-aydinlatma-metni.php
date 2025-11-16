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
<h1 class="text-2xl font-semibold text-slate-900 mb-4">KVKK Aydınlatma Metni</h1>
<p class="text-slate-700 mb-4"><strong>Veri Sorumlusu:</strong> Aynenn (bireysel) — <strong>E‑posta:</strong> iletisim@aynenn.com — <strong>Adres:</strong> Çorum, Türkiye</p>
<h2 class="text-xl font-semibold text-slate-900 mt-6 mb-2">1) İşleme Amaçları</h2>
<p class="text-slate-700">Üyelik ve içerik paylaşımı; güvenlik ve kötüye kullanımın önlenmesi; bildirimlerin iletilmesi; yasal yükümlülüklerin yerine getirilmesi.</p>
<h2 class="text-xl font-semibold text-slate-900 mt-6 mb-2">2) Toplama Yöntemi ve Hukuki Sebep</h2>
<p class="text-slate-700">Elektronik ortam (web, mobil). Meşru menfaat, sözleşmenin kurulması/ifası, hukuki yükümlülük; rıza gereken hallerde açık rıza.</p>
<h2 class="text-xl font-semibold text-slate-900 mt-6 mb-2">3) Aktarım</h2>
<p class="text-slate-700">Hizmet sağlayıcılar ve kanunen yetkili kurumlarla, gerekli teknik/idarî tedbirlerle paylaşım yapılabilir.</p>
<h2 class="text-xl font-semibold text-slate-900 mt-6 mb-2">4) Hakların ve Başvuru</h2>
<p class="text-slate-700">KVKK m.11 kapsamındaki hakların için <a class="underline" href="mailto:iletisim@aynenn.com">iletisim@aynenn.com</a>’a başvur. Başvurular en geç 30 gün içinde yanıtlanır.</p>
<h2 class="text-xl font-semibold text-slate-900 mt-6 mb-2">5) Saklama</h2>
<p class="text-slate-700">Amaçla sınırlı süre + yasal süreler; süre sonunda silme/yok etme/anonimleştirme.</p>
</div></div></div></main>
<?php include __DIR__ . '/templates/footer.php'; ?>
