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
<h1 class="text-2xl font-semibold text-slate-900 mb-4">İletişim ve Künye</h1>
<p class="text-slate-700"><strong>Platform:</strong> Aynenn</p>
<p class="text-slate-700"><strong>E‑posta (KVKK):</strong> <a class="underline" href="mailto:iletisim@aynenn.com">iletisim@aynenn.com</a></p>
<p class="text-slate-700"><strong>Hukukî iletişim:</strong> <a class="underline" href="mailto:iletisim@aynenn.com">iletisim@aynenn.com</a></p>
<p class="text-slate-700"><strong>Adres:</strong> Çorum, Türkiye</p>
<p class="text-slate-500 text-sm mt-3">Bu sayfa 5651 kapsamındaki tanıtıcı/irtibat bilgileri içindir.</p>
</div></div></div></main>
<?php include __DIR__ . '/templates/footer.php'; ?>
