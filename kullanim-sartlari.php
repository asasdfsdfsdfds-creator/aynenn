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
  <h1>Kullanım Şartları</h1>
  <p><strong>Aynenn</strong>, kullanıcıların itiraf/yorum paylaştığı bir topluluk platformudur. Hizmeti kullanarak bu şartları kabul etmiş sayılırsınız.</p>
  <h2>1) İçerik Sorumluluğu (5651)</h2>
  <p>Platform, kullanıcıların sağladığı içerikler için yer sağlayıcı niteliğindedir. İçeriklerden öncelikle içeriği oluşturan kullanıcı sorumludur. Hukuka aykırı içerikler bildirildiğinde makul sürede kaldırılır.</p>
  <h2>2) Yasaklı içerik</h2>
  <ul>
    <li>Türk hukukuna aykırı, nefret/küfür, kişilik haklarını ihlal eden paylaşımlar</li>
    <li>Telif hakkı (FSEK) ihlali içeren materyaller</li>
    <li>Spam, otomatik etkileşim, sahte beğeni/yorum</li>
  </ul>
  <h2>3) Moderasyon ve yaptırımlar</h2>
  <p>Kurallara aykırı paylaşım ve davranışlar silinebilir; hesap/erişim kısıtlanabilir. Spam ve kötüye kullanım tespiti için teknik önlemler uygulanır.</p>
  <h2>4) İletişim ve bildirim</h2>
  <p>Hukuki bildirimler için: <a href="mailto:iletisim@aynenn.com">iletisim@aynenn.com</a>. İçerik kaldırma talepleri için <a href="/icerik-kaldirma.php">bu formu</a> kullanın. Talepler <a href="/reports.php?tab=takedown">Raporlar</a> ekranında yönetilir.</p>
  <p class="text-sm opacity-70">Yürürlük: 2025-10-27</p>
</div></div></div></main>
<?php include __DIR__ . '/templates/footer.php'; ?>
