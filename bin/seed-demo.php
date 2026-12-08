<?php
declare(strict_types=1);

// DEMO verisi: hayali "Örnek Lojistik A.Ş." için işleme envanteri, alıcılar,
// onaylı ve onay bekleyen metinler, başvurular ve imha kayıtları. Bazı
// eksikler kasıtlıdır (bildirilmemiş standart sözleşme, süresi geçmiş
// başvuru, metne bağlanmamış faaliyet), panelde nasıl göründüklerini
// göstermek için.
//
// Kullanım: php bin/seed-demo.php
// GÜVENLİK: Veritabanında kullanıcı varsa çalışmaz. Demo parolası herkesçe
// bilinir; bu betik yalnızca deneme/sunum kurulumları içindir.

require __DIR__ . '/../src/bootstrap.php';

use Kunye\Activities;
use Kunye\Auth;
use Kunye\Breaches;
use Kunye\Db;
use Kunye\Disposal;
use Kunye\Measures;
use Kunye\Notices;
use Kunye\Registers;
use Kunye\Requests;

if (PHP_SAPI !== 'cli') {
    exit(1);
}
if ((int) Db::value('SELECT COUNT(*) FROM users') > 0) {
    fwrite(STDERR, "Veritabanında kullanıcı var; demo verisi yalnızca boş kuruluma yüklenir.\n");
    exit(1);
}

const DEMO_PASSWORD = 'demo-parola-2026';

$users = [];
foreach ([
    'admin'    => ['admin@ornek-lojistik.test',   'Deniz Yılmaz',  'admin'],
    'editor'   => ['ayse@ornek-lojistik.test',    'Ayşe Kaya',     'editor'],
    'approver' => ['mehmet@ornek-lojistik.test',  'Mehmet Demir',  'approver'],
    'editor2'  => ['zeynep@ornek-lojistik.test',  'Zeynep Arslan', 'editor'],
    'viewer'   => ['denetci@ornek-lojistik.test', 'Can Öztürk',    'viewer'],
] as $key => [$email, $name, $role]) {
    $users[$key] = [
        'id' => Db::insert('INSERT INTO users (email, name, role, password_hash) VALUES (?, ?, ?, ?)',
            [$email, $name, $role, password_hash(DEMO_PASSWORD, PASSWORD_DEFAULT)]),
        'email' => $email, 'name' => $name, 'role' => $role,
    ];
}
$as = static function (string $key) use ($users): int {
    Auth::actAs($users[$key]);
    return (int) $users[$key]['id'];
};

foreach ([
    'org_name'    => 'Örnek Lojistik A.Ş.',
    'org_address' => 'Atatürk Mah. Depo Cad. No:12, 34000 Ataşehir/İstanbul',
    'org_mersis'  => '0123456789000015',
    'org_kep'     => 'ornek-lojistik@hs01.kep.tr',
    'org_email'   => 'kvkk@ornek-lojistik.test',
    'org_phone'   => '0216 000 00 00',
    'org_web'     => 'https://ornek-lojistik.test',
    'org_contact' => 'Ayşe Kaya (KVKK irtibat kişisi)',
    'verbis_no'   => 'VRB-0000-DEMO',
    'setup_done'  => '1',
] as $k => $v) {
    Db::exec('REPLACE INTO settings (k, v) VALUES (?, ?)', [$k, $v]);
}
settings_reset();

// Başvuru listelerinden ad → kimlik.
$cat = array_column(Db::all('SELECT id, name FROM data_categories'), 'id', 'name');
$grp = array_column(Db::all('SELECT id, name FROM subject_groups'), 'id', 'name');
$dep = array_column(Db::all('SELECT id, name FROM departments'), 'id', 'name');
$msr = array_column(Db::all('SELECT id, sort_key FROM measures'), 'id', 'sort_key');
$m = static fn (int ...$keys): array => array_map(static fn ($k) => $msr[$k], $keys);
$day = static fn (int $offset, string $time = '10:00'): string => date('Y-m-d', strtotime("$offset days")) . " $time:00";

$editor = $as('editor');

// ---------------------------------------------------------------- Kayıt ortamları
$sys = [];
foreach ([
    'hr'      => ['İK yazılımı (bulut)', 'electronic', 'Yazılım sağlayıcının İstanbul veri merkezi', 'VRL-2026-0004'],
    'archive' => ['Personel arşiv odası', 'physical', 'Merkez ofis, B blok zemin kat, kilitli dolap', null],
    'erp'     => ['ERP ve faturalama', 'electronic', 'Bulut (ABD)', 'VRL-2026-0002'],
    'tms'     => ['Araç takip platformu', 'electronic', 'Sağlayıcı bulutu (Almanya)', null],
    'crm'     => ['CRM ve e-bülten', 'electronic', 'Merkez ofis sunucu odası', null],
    'cctv'    => ['Kamera kayıt cihazı (NVR)', 'electronic', 'Depo güvenlik kulübesi', 'VRL-2026-0009'],
    'logs'    => ['Merkezi log sunucusu', 'electronic', 'Merkez ofis sunucu odası', 'VRL-2026-0011'],
    'files'   => ['Hukuk dosya sunucusu', 'hybrid', 'Merkez ofis ve hukuk bürosu arşivi', null],
] as $k => [$name, $medium, $loc, $asset]) {
    $code = Registers::saveSystem(['name' => $name, 'medium' => $medium, 'location' => $loc, 'asset_code' => $asset, 'owner_user_id' => $editor]);
    $sys[$k] = (int) Db::value('SELECT id FROM systems WHERE code = ?', [$code]);
}

// ---------------------------------------------------------------- Alıcılar
$rcp = [];
foreach ([
    'sgk'     => ['Sosyal Güvenlik Kurumu', 'authority', 'Yetkili Kamu Kurum ve Kuruluşları', 'TR'],
    'gib'     => ['Gelir İdaresi Başkanlığı', 'authority', 'Yetkili Kamu Kurum ve Kuruluşları', 'TR'],
    'payroll' => ['Bordro Hizmetleri A.Ş.', 'processor', 'Tedarikçiler', 'TR', 'dpa_signed_at' => '2025-03-01', 'supplier_code' => 'TED-2026-0003'],
    'osgb'    => ['Sağlıklı İş OSGB Ltd.', 'processor', 'Tedarikçiler', 'TR', 'dpa_signed_at' => '2025-06-15'],
    'tms'     => ['TrackCloud GmbH', 'processor', 'Tedarikçiler', 'DE', 'transfer_mechanism' => 'scc', 'scc_signed_at' => '2026-10-05', 'scc_notified_at' => '2026-10-09', 'dpa_signed_at' => '2026-10-05'],
    'erp'     => ['CloudERP Inc.', 'processor', 'Tedarikçiler', 'US', 'transfer_mechanism' => 'scc', 'scc_signed_at' => '2026-11-16', 'dpa_signed_at' => '2026-11-16', 'supplier_code' => 'TED-2026-0001'],
    'mail'    => ['Toplu E-posta A.Ş.', 'processor', 'Tedarikçiler', 'TR'],
    'law'     => ['Kaya Hukuk Bürosu', 'controller', 'Hukuk ve Danışmanlık Firmaları', 'TR'],
] as $k => $r) {
    [$name, $role, $group, $country] = $r;
    $code = Registers::saveRecipient(['name' => $name, 'role' => $role, 'recipient_group' => $group, 'country' => $country] + $r);
    $rcp[$k] = (int) Db::value('SELECT id FROM recipients WHERE code = ?', [$code]);
}

// ---------------------------------------------------------------- Faaliyetler
$act = static function (array $a) use ($cat, $grp, $dep): string {
    $in = [
        'name' => $a['name'], 'department_id' => $dep[$a['dept']], 'purpose' => $a['purpose'], 'channels' => $a['channels'],
        'collection_note' => $a['note'] ?? '', 'automated_decision' => $a['auto'] ?? '', 'owner_user_id' => $a['owner'] ?? null,
        'retention_years' => intdiv($a['months'] ?? 0, 12), 'retention_months' => ($a['months'] ?? 0) % 12,
        'retention_trigger' => $a['trigger'] ?? '', 'retention_basis' => $a['basis'] ?? '', 'disposal_method' => $a['method'] ?? '',
        'subjects' => array_map(static fn ($g) => $grp[$g], $a['subjects'] ?? []),
        'systems' => $a['systems'] ?? [], 'measures' => $a['measures'] ?? [],
        'recipients' => array_keys($a['recipients'] ?? []), 'recipient_purpose' => $a['recipients'] ?? [],
        'data' => [],
    ];
    foreach ($a['data'] as $name => $basis) {
        $in['data'][$cat[$name]] = $basis;
    }
    $code = Activities::save($in);
    if ($a['active'] ?? true) {
        Activities::setStatus(Activities::get($code), 'active');
    }
    return $code;
};

$A = [];
$A['staff'] = $act([
    'name' => 'Çalışan özlük dosyası ve bordro', 'dept' => 'İnsan Kaynakları', 'owner' => $editor,
    'purpose' => 'İş sözleşmesinin kurulması ve ifası, bordro ve SGK bildirimlerinin yapılması, iş sağlığı ve güvenliği yükümlülüklerinin yerine getirilmesi.',
    'channels' => ['paper', 'in_person', 'system'], 'note' => 'İşe giriş formu, e-Devlet belgeleri ve işe giriş muayenesi',
    'data' => ['Kimlik' => '5_2cc', 'İletişim' => '5_2c', 'Özlük' => '5_2cc', 'Finans' => '5_2c', 'Mesleki Deneyim' => '5_2c',
               'Sağlık Bilgileri' => '6_3f', 'Ceza Mahkûmiyeti ve Güvenlik Tedbirleri' => '6_3b'],
    'subjects' => ['Çalışan'],
    'recipients' => [$rcp['sgk'] => 'Sigortalılık bildirimlerinin yapılması', $rcp['payroll'] => 'Bordro hesaplaması',
                     $rcp['osgb'] => 'İşyeri hekimliği ve iş güvenliği hizmetleri'],
    'months' => 120, 'trigger' => 'İş ilişkisinin sona ermesi', 'basis' => '4857 sayılı İş Kanunu m.75; 6098 sayılı TBK m.146 (10 yıllık zamanaşımı); 5510 sayılı Kanun m.86',
    'method' => 'destroy', 'systems' => [$sys['hr'], $sys['archive']],
    'measures' => $m(10, 30, 50, 60, 200, 210, 220, 250, 260, 300, 310, 320, 330),
]);
$A['candidate'] = $act([
    'name' => 'Çalışan adayı başvurularının değerlendirilmesi', 'dept' => 'İnsan Kaynakları', 'owner' => $editor,
    'purpose' => 'Açık pozisyonlara yapılan başvuruların değerlendirilmesi ve adaylarla iletişim kurulması.',
    'channels' => ['web', 'email', 'in_person'], 'note' => 'Kariyer sayfası formu ve e-posta ile gelen özgeçmişler',
    'data' => ['Kimlik' => '5_2c', 'İletişim' => '5_2c', 'Mesleki Deneyim' => '5_2c'],
    'subjects' => ['Çalışan Adayı'],
    'months' => 24, 'trigger' => 'Başvurunun sonuçlanması', 'basis' => 'Olası açık pozisyonlar için makul süre; 6098 sayılı TBK m.147 (5 yıllık zamanaşımı) dikkate alınarak 2 yıl',
    'method' => 'delete', 'systems' => [$sys['hr']], 'measures' => $m(10, 30, 50, 200, 280),
]);
$A['fleet'] = $act([
    'name' => 'Araç takip ve sürücü konum verisi', 'dept' => 'Operasyon',
    'purpose' => 'Sevkiyatların izlenmesi, teslimat sürelerinin hesaplanması ve araç güvenliğinin sağlanması.',
    'channels' => ['system', 'mobile'], 'note' => 'Araçlardaki takip cihazı ve sürücü mobil uygulaması',
    'data' => ['Kimlik' => '5_2c', 'Lokasyon' => '5_2f', 'İşlem Güvenliği' => '5_2f'],
    'subjects' => ['Çalışan'],
    'recipients' => [$rcp['tms'] => 'Konum verisinin barındırılması ve raporlanması'],
    'months' => 24, 'trigger' => 'Sevkiyatın tamamlanması', 'basis' => 'Müşteri sözleşmelerindeki itiraz süresi ve TTK m.18 (ticari defter kayıtlarına esas belgeler için ayrı süre uygulanır)',
    'method' => 'anonymize', 'systems' => [$sys['tms']], 'measures' => $m(10, 20, 30, 50, 240),
]);
$A['orders'] = $act([
    'name' => 'Müşteri sipariş ve faturalama', 'dept' => 'Satış ve Pazarlama',
    'purpose' => 'Taşıma siparişlerinin alınması, sevkiyatın planlanması, faturalandırma ve tahsilat.',
    'channels' => ['web', 'email', 'phone', 'contract'],
    'data' => ['Kimlik' => '5_2c', 'İletişim' => '5_2c', 'Müşteri İşlem' => '5_2c', 'Finans' => '5_2cc'],
    'subjects' => ['Müşteri'],
    'recipients' => [$rcp['gib'] => 'e-Fatura ve e-Arşiv bildirimleri', $rcp['erp'] => 'ERP sisteminin barındırılması'],
    'months' => 120, 'trigger' => 'Faturanın düzenlendiği yılı izleyen takvim yılı başı', 'basis' => '213 sayılı VUK m.253; 6102 sayılı TTK m.82',
    'method' => 'delete', 'systems' => [$sys['erp']], 'measures' => $m(10, 30, 40, 50, 60, 200, 240),
]);
$A['marketing'] = $act([
    'name' => 'E-bülten ve kampanya iletişimi', 'dept' => 'Satış ve Pazarlama',
    'purpose' => 'Kampanya ve hizmet duyurularının e-posta ve SMS ile gönderilmesi; ilgi alanına göre müşteri segmentlerinin oluşturulması.',
    'channels' => ['web', 'email'], 'note' => 'Web sitesindeki bülten formu', 'auto' => '1',
    'data' => ['İletişim' => '5_1', 'Pazarlama' => '5_1'],
    'subjects' => ['Müşteri', 'Potansiyel Ürün veya Hizmet Alıcısı'],
    'recipients' => [$rcp['mail'] => 'Toplu e-posta gönderimi'],
    'months' => 36, 'trigger' => 'Açık rızanın geri alınması ya da son etkileşim', 'basis' => '6563 sayılı Kanun ve Ticari İletişim Yönetmeliği m.12 (onay kayıtları 3 yıl)',
    'method' => 'delete', 'systems' => [$sys['crm']], 'measures' => $m(10, 30, 200, 280),
]);
$A['visitor'] = $act([
    'name' => 'Ziyaretçi kaydı ve kamera ile izleme', 'dept' => 'İdari İşler',
    'purpose' => 'Depo ve ofis binalarının fiziksel güvenliğinin sağlanması, ziyaretçi giriş-çıkışlarının kaydedilmesi.',
    'channels' => ['camera', 'in_person'], 'note' => 'Güvenlik kulübesindeki ziyaretçi defteri ve kameralar',
    'data' => ['Kimlik' => '5_2f', 'Fiziksel Mekân Güvenliği' => '5_2f', 'Görsel ve İşitsel Kayıtlar' => '5_2f'],
    'subjects' => ['Ziyaretçi', 'Çalışan'],
    'months' => 1, 'trigger' => 'Kaydın alınması', 'basis' => 'Güvenlik amacıyla gerekli makul süre; olay olursa ilgili kayıt ayrıca saklanır',
    'method' => 'destroy', 'systems' => [$sys['cctv']], 'measures' => $m(20, 30, 260),
]);
$A['logs'] = $act([
    'name' => 'Bilgi sistemleri erişim kayıtları', 'dept' => 'Bilgi Teknolojileri',
    'purpose' => 'Bilgi güvenliğinin sağlanması ve 5651 sayılı Kanun kapsamındaki erişim kayıtlarının tutulması.',
    'channels' => ['system'],
    'data' => ['İşlem Güvenliği' => '5_2cc'],
    'subjects' => ['Çalışan', 'Web Sitesi Kullanıcısı'],
    'months' => 24, 'trigger' => 'Kaydın oluşması', 'basis' => '5651 sayılı Kanun m.5 ve İç IP Dağıtım Yönetmeliği',
    'method' => 'delete', 'systems' => [$sys['logs']], 'measures' => $m(20, 30, 40),
]);
$A['legal'] = $act([
    'name' => 'Dava ve icra takibi', 'dept' => 'Hukuk', 'active' => false,
    'purpose' => 'Alacakların takibi ve hukuki uyuşmazlıkların yürütülmesi.',
    'channels' => [], 'data' => ['Kimlik' => '5_2e', 'Hukuki İşlem' => '5_2e'],
    'recipients' => [$rcp['law'] => 'Dava ve icra takibinin yürütülmesi'],
]);
$id = static fn (string $code): int => (int) Db::value('SELECT id FROM activities WHERE code = ?', [$code]);

// ---------------------------------------------------------------- Metinler
$notice = static function (string $kind, string $title, string $group, array $acts, string $channel) use ($grp, $id): array {
    $code = Notices::create(['kind' => $kind, 'title' => $title, 'subject_group_id' => $grp[$group], 'channel' => $channel,
        'is_public' => '1', 'activities' => array_map($id, $acts)]);
    return Notices::get($code);
};
$publish = static function (array $n) use ($as): void {
    $as('editor');
    Notices::submit($n);
    $as('approver');
    Notices::approve(Notices::get($n['code']));
};

$as('editor');
$publish($notice('notice', 'Çalışanlara Yönelik Aydınlatma Metni', 'Çalışan', [$A['staff'], $A['fleet']], 'İşe giriş dosyası ve intranet'));
$publish($notice('notice', 'Çalışan Adaylarına Yönelik Aydınlatma Metni', 'Çalışan Adayı', [$A['candidate']], 'Kariyer sayfası başvuru formu'));
$as('editor');
$publish($notice('consent', 'Ticari Elektronik İleti ve Segmentasyon Açık Rıza Metni', 'Müşteri', [$A['marketing']], 'Web sitesi bülten formu'));
$as('editor');
$visitor = $notice('notice', 'Ziyaretçi Aydınlatma Metni', 'Ziyaretçi', [$A['visitor']], 'Güvenlik kulübesi ve kamera uyarı levhası (karekod)');
$publish($visitor);
$as('editor');
$customer = $notice('notice', 'Müşterilere Yönelik Aydınlatma Metni', 'Müşteri', [$A['orders'], $A['marketing']], 'Web sitesi ve sözleşme eki');
Notices::submit($customer); // onay bekliyor

// Onaydan sonra ziyaretçi faaliyetine yeni bir kanal eklenir: yayındaki metin artık güncel değil.
sleep(1);
$as('editor2');
$v = Activities::get($A['visitor']);
Activities::save([
    'name' => $v['name'], 'department_id' => $v['department_id'], 'purpose' => $v['purpose'], 'channels' => ['camera', 'in_person', 'web'],
    'collection_note' => 'Güvenlik kulübesi, kameralar ve çevrim içi ziyaret randevu formu', 'retention_years' => 0, 'retention_months' => 1,
    'retention_trigger' => $v['retention_trigger'], 'retention_basis' => $v['retention_basis'], 'disposal_method' => $v['disposal_method'],
    'data' => array_column($v['data'], 'legal_basis', 'category_id'), 'subjects' => array_column($v['subjects'], 'id'),
    'systems' => array_column($v['systems'], 'id'), 'measures' => array_column($v['measures'], 'id'),
], $v);
Activities::review(Activities::get($A['staff']));

// ---------------------------------------------------------------- Başvurular
$as('editor');
$r1 = Requests::create(['received_at' => $day(-48), 'channel' => 'kep', 'applicant_name' => 'Ali Veli', 'applicant_contact' => 'ali.veli@hs01.kep.tr',
    'subject_group_id' => $grp['Potansiyel Ürün veya Hizmet Alıcısı'], 'rights' => ['learn', 'erase'], 'handler_user_id' => $editor,
    'description' => 'Bülten listesinden çıkarılmayı ve hakkındaki tüm pazarlama verilerinin silinmesini talep ediyor.']);
Requests::verifyIdentity(Requests::get($r1), 'KEP adresi başvurucunun kimlik bilgileriyle eşleşti');
Requests::respond(Requests::get($r1), ['outcome' => 'accepted', 'responded_at' => $day(-30, '15:20'), 'response_channel' => 'KEP',
    'response' => "Pazarlama amacıyla işlenen iletişim ve tercih verileriniz silinmiş, ticari ileti onayınız İYS üzerinden geri alınmıştır.\nSözleşmeye dayalı fatura kayıtlarınız yasal saklama süresi boyunca saklanmaya devam edecektir."]);
Requests::close(Requests::get($r1));

$r2 = Requests::create(['received_at' => $day(-25, '09:40'), 'channel' => 'registered_email', 'applicant_name' => 'Fatma Şahin', 'applicant_contact' => 'fatma.sahin@example.test',
    'subject_group_id' => $grp['Çalışan'], 'rights' => ['learn', 'info', 'third_parties'], 'handler_user_id' => $editor,
    'description' => 'Eski çalışan; hakkında tutulan veriler ve aktarıldığı kişiler hakkında bilgi istiyor.']);
Requests::verifyIdentity(Requests::get($r2), 'Sistemde kayıtlı e-posta adresinden gönderildi; özlük dosyasındaki adresle aynı');
Requests::note(Requests::get($r2), 'İK ve bordro sağlayıcısından veri dökümü istendi.');

$r3 = Requests::create(['received_at' => $day(-33, '14:05'), 'channel' => 'written', 'applicant_name' => 'Hasan Çelik', 'applicant_contact' => 'Cumhuriyet Mah. 5. Sok. No:3 Kadıköy/İstanbul',
    'subject_group_id' => $grp['Müşteri'], 'rights' => ['rectify', 'notify_third'],
    'description' => 'Faturalarda adresinin yanlış yazıldığını, düzeltilmesini ve kargo firmalarına bildirilmesini istiyor.']);

$r4 = Requests::create(['received_at' => $day(-2, '11:30'), 'channel' => 'form', 'applicant_name' => 'Elif Aydın', 'applicant_contact' => 'elif.aydin@example.test',
    'subject_group_id' => $grp['Ziyaretçi'], 'rights' => ['learn', 'erase'],
    'description' => 'Depo ziyareti sırasında kamera kayıtlarının silinmesini istiyor.']);

$r5 = Requests::create(['received_at' => $day(-70), 'channel' => 'other', 'applicant_name' => 'Kemal Arı', 'applicant_contact' => 'kemal.ari@example.test',
    'rights' => ['info'], 'description' => 'Sosyal medya mesajıyla bilgi istedi.']);
Requests::respond(Requests::get($r5), ['outcome' => 'rejected', 'responded_at' => $day(-60), 'response_channel' => 'E-posta',
    'response' => 'Başvurunuz Tebliğ\'de sayılan yöntemlerden biriyle yapılmadığı ve kimliğiniz doğrulanamadığı için işleme alınamamıştır.',
    'rejection_reason' => 'Veri Sorumlusuna Başvuru Usul ve Esasları Hakkında Tebliğ m.5: başvuru yazılı, KEP, güvenli elektronik imza veya kayıtlı e-posta ile yapılmalıdır.']);
Requests::close(Requests::get($r5));

// ---------------------------------------------------------------- İmha
$as('editor2');
$d1 = Disposal::create(['kind' => 'periodic', 'planned_date' => date('Y-m-d', strtotime('-152 days')),
    'period_start' => date('Y-m-d', strtotime('-335 days')), 'period_end' => date('Y-m-d', strtotime('-153 days')), 'note' => '2026 birinci dönem periyodik imha.']);
Disposal::addItem(Disposal::get($d1), ['activity_id' => $id($A['candidate']), 'category_id' => $cat['Mesleki Deneyim'], 'system_id' => $sys['hr'],
    'method' => 'delete', 'technique' => 'İK yazılımından kalıcı silme; yedeklerin dönüşümle üzerine yazılması', 'record_count' => '214',
    'description' => 'Sonuçlanmasının üzerinden 2 yıl geçen aday başvuruları']);
Disposal::addItem(Disposal::get($d1), ['activity_id' => $id($A['visitor']), 'system_id' => $sys['cctv'],
    'method' => 'destroy', 'technique' => 'NVR üzerinde 30 günü geçen kayıtların otomatik üzerine yazılması', 'description' => 'Kamera kayıtları (dönem boyunca dönüşümlü)']);
Disposal::addItem(Disposal::get($d1), ['activity_id' => $id($A['staff']), 'category_id' => $cat['Özlük'], 'system_id' => $sys['archive'],
    'method' => 'destroy', 'technique' => 'Kâğıt imha makinesi (DIN 66399 P-4)', 'record_count' => '37',
    'description' => '2015 yılında ayrılan çalışanların fiziksel özlük dosyaları']);
Disposal::complete(Disposal::get($d1), ['performed_at' => date('Y-m-d', strtotime('-150 days')) . 'T16:00', 'witness' => 'Mehmet Demir, İdari İşler Müdürü']);

$d2 = Disposal::create(['kind' => 'request', 'planned_date' => date('Y-m-d', strtotime('-31 days')), 'request_code' => $r1]);
Disposal::addItem(Disposal::get($d2), ['activity_id' => $id($A['marketing']), 'system_id' => $sys['crm'], 'method' => 'delete',
    'technique' => 'CRM kaydının ve bülten listesindeki adresin kalıcı silinmesi', 'record_count' => '1', 'description' => 'Başvurucunun pazarlama ve iletişim verileri']);
Disposal::complete(Disposal::get($d2), ['performed_at' => date('Y-m-d', strtotime('-31 days')) . 'T11:00', 'witness' => 'Ayşe Kaya']);

$sch = Disposal::schedule();
Disposal::create(['kind' => 'periodic', 'planned_date' => $sch['due'], 'period_start' => date('Y-m-d', strtotime('-152 days')),
    'period_end' => date('Y-m-d', strtotime(($sch['due'] ?? 'now') . ' -1 day')), 'note' => '2026 ikinci dönem periyodik imha.']);

// ---------------------------------------------------------------- Güvenlik tedbirleri
// Çoğu uygulanıyor; biri uygulanmıyor ama faaliyetler ona dayanıyor (ayrılanların yetkileri, 250),
// biri kısmen, biri 14 ay önce değerlendirilmiş (yeniden bakılmalı), kalanlar değerlendirilmedi.
$as('editor2');
$ago = static fn (int $days): string => date('Y-m-d', strtotime("-$days days"));
foreach ([
    10  => ['implemented', 'Ağ geçidinde IPS açık; uygulamalar yılda bir güvenlik testinden geçiyor (rapor BT-2026-04).', 40],
    20  => ['implemented', 'Merkez ve depolarda yönetilen güvenlik duvarı; kural listesi BT klasöründe.', 40],
    30  => ['implemented', 'Tüm sistemler AD hesaplarıyla; rol bazlı yetki matrisi İK-BT ortak dosyasında.', 60],
    40  => ['partial', 'ERP ve İK yazılımında erişim kayıtları tutuluyor; CRM\'de henüz yok.', 60],
    50  => ['implemented', 'Veritabanları ve yedekler AES-256 ile şifreli; dış aktarımlar TLS 1.2+.', 60],
    60  => ['implemented', 'Gece yedekleri ayrı lokasyonda; üç ayda bir geri dönüş denemesi yapılıyor.', 425],
    250 => ['missing', null, 30],
    100 => ['implemented', 'E-posta, VPN ve bulut yönetim panellerinde zorunlu.', 30],
    200 => ['implemented', 'Kişisel Veri Güvenliği Politikası v2, yönetim kurulu onayı 12.03.2026.', 90],
    210 => ['implemented', 'Yıllık eğitim; 2026 katılım listesi İK\'da (142/150 çalışan).', 90],
    220 => ['implemented', 'İşe girişte imzalatılıyor; özlük dosyasında.', 90],
    280 => ['partial', 'Aday başvuru formundan gereksiz alanlar çıkarıldı; müşteri formları gözden geçiriliyor.', 20],
] as $key => [$state, $evidence, $daysAgo]) {
    Measures::assess($msr[$key], ['state' => $state, 'evidence' => $evidence ?? '', 'checked_on' => $ago($daysAgo), 'owner_user_id' => $users['editor2']['id']]);
}

// ---------------------------------------------------------------- Veri ihlalleri
// Kapatılmış bir ihlal (40 saatte bildirildi) ve 20 saat önce öğrenilmiş, henüz bildirilmemiş bir ihlal.
$as('editor');
$at = static fn (int $hoursAgo): string => date('Y-m-d H:i:s', time() - $hoursAgo * 3600);
$detected = 24 * 54;
$b1 = Breaches::create([
    'title' => 'Bordro dosyası yanlış kişiye e-postayla gitti', 'kind' => 'misdelivery',
    'detected_at' => $at($detected), 'started_at' => $at($detected + 3), 'ended_at' => $at($detected - 6),
    'how_detected' => 'Alıcı aynı gün e-postayla haber verdi.',
    'description' => "Muhasebe, Ekim bordro özetini bordro sağlayıcısı yerine adı benzeyen bir dış adrese gönderdi.\nAlıcı dosyayı açtığını ve sildiğini yazılı olarak bildirdi.",
    'activities' => [$id($A['staff'])], 'categories' => [$cat['Kimlik'], $cat['Özlük'], $cat['Finans']], 'subjects' => [$grp['Çalışan']],
    'people_count' => '38', 'record_count' => '38',
    'consequences' => 'Çalışanların maaş bilgisinin üçüncü kişice öğrenilmesi; kimlik numarasıyla dolandırıcılık riski düşük.',
    'measures_taken' => 'Alıcıdan silme beyanı alındı; e-posta sisteminde dış alıcı uyarısı açıldı.',
    'handler_user_id' => (string) $editor,
]);
Breaches::notifyBoard(Breaches::get($b1), ['board_notified_at' => $at($detected - 40), 'board_ref' => 'VİB-2026-DEMO']);
Breaches::notifySubjects(Breaches::get($b1), ['subjects_notified_at' => $at($detected - 46), 'subjects_method' => 'Her çalışana ayrı e-posta; İK toplantısında sözlü bilgi']);
Breaches::note(Breaches::get($b1), 'Alıcının silme beyanı imzalı olarak alındı ve dosyaya eklendi.', $at($detected - 30));
Breaches::close(Breaches::get($b1), ['root_cause' => 'Adres otomatik tamamlamayla seçildi; dış alıcıya gönderimde uyarı yoktu.',
    'lessons' => 'Dış alıcıya giden eklerde onay penceresi açıldı; bordro dosyaları yalnızca sağlayıcının portalından paylaşılıyor.']);

Breaches::create([
    'title' => 'Saha ekibinin tableti kayboldu', 'kind' => 'lost', 'detected_at' => $at(20), 'started_at' => $at(26),
    'how_detected' => 'Sürücü, teslimat sonrası tabletin araçta olmadığını bildirdi.',
    'description' => "Teslimat imzası alınan tablet Kadıköy rotasında kayboldu. Cihazda teslimat uygulaması oturumu açıktı.\nCihazın şifreli olup olmadığı henüz doğrulanmadı.",
    'activities' => [$id($A['orders'])], 'people_count' => null, 'consequences' => 'Alıcı adları, adresleri ve imzalarının üçüncü kişilerce görülmesi.',
    'measures_taken' => 'Uygulama oturumu kapatıldı; uzaktan silme komutu gönderildi, onay bekleniyor.',
    'handler_user_id' => (string) $editor,
]);

// ---------------------------------------------------------------- Çevrim içi başvuru
Auth::actAs(null);
Db::exec("REPLACE INTO settings (k, v) VALUES ('online_requests', '1')");
settings_reset();
Requests::createOnline(['applicant_name' => 'Selin Koç', 'applicant_id_no' => '10000000146', 'applicant_contact' => 'Bağdat Cad. No:100 Kadıköy/İstanbul',
    'applicant_email' => 'selin.koc@example.test', 'rights' => ['learn', 'purpose'], 'confirm' => '1',
    'description' => 'Müşterinizim. Hangi verilerimin hangi amaçla işlendiğini öğrenmek istiyorum.'], '192.0.2.10');

Auth::actAs(null);
echo "Demo verisi yüklendi: Örnek Lojistik A.Ş.\n";
foreach ($users as $u) {
    printf("  %-30s %-9s %s\n", $u['email'], $u['role'], $u['name']);
}
echo "Parola (hepsi): " . DEMO_PASSWORD . "\n";
