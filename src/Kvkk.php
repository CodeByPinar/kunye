<?php
declare(strict_types=1);

namespace Kunye;

/** KVKK kavramları: hukuki sebepler, haklar, aktarım dayanakları ve durum etiketleri. */
final class Kvkk
{
    /** KVKK m.5 (genel) ve m.6/3 (özel nitelikli) hukuki sebepler. */
    public const BASES_GENERAL = [
        '5_1'   => 'Açık rıza (m.5/1)',
        '5_2a'  => 'Kanunlarda açıkça öngörülmesi (m.5/2-a)',
        '5_2b'  => 'Fiili imkânsızlık; hayat veya beden bütünlüğünün korunması (m.5/2-b)',
        '5_2c'  => 'Sözleşmenin kurulması veya ifası (m.5/2-c)',
        '5_2cc' => 'Hukuki yükümlülüğün yerine getirilmesi (m.5/2-ç)',
        '5_2d'  => 'İlgili kişinin kendisince alenileştirilmesi (m.5/2-d)',
        '5_2e'  => 'Bir hakkın tesisi, kullanılması veya korunması (m.5/2-e)',
        '5_2f'  => 'Veri sorumlusunun meşru menfaati (m.5/2-f)',
    ];

    public const BASES_SPECIAL = [
        '6_3a'  => 'Açık rıza (m.6/3-a)',
        '6_3b'  => 'Kanunlarda açıkça öngörülmesi (m.6/3-b)',
        '6_3c'  => 'Fiili imkânsızlık; hayat veya beden bütünlüğünün korunması (m.6/3-c)',
        '6_3cc' => 'İlgili kişinin alenileştirmesi ve iradesine uygunluk (m.6/3-ç)',
        '6_3d'  => 'Bir hakkın tesisi, kullanılması veya korunması için zorunluluk (m.6/3-d)',
        '6_3e'  => 'Kamu sağlığı, tıbbi teşhis, tedavi ve bakım; sır saklama yükümlülüğü (m.6/3-e)',
        '6_3f'  => 'İstihdam, iş sağlığı ve güvenliği, sosyal güvenlik, sosyal hizmetler ve sosyal yardım alanlarında hukuki yükümlülük (m.6/3-f)',
        '6_3g'  => 'Siyasi, felsefi, dini veya sendikal amaçlı vakıf, dernek ve kâr amacı gütmeyen kuruluşların üye ve mensuplarına yönelik faaliyetleri (m.6/3-g)',
    ];

    /** Açık rızaya dayanan sebepler: bu faaliyetler ayrı bir açık rıza metni gerektirir. */
    public const CONSENT_BASES = ['5_1', '6_3a'];

    /** Aydınlatma metninde kullanılan kısa ifadeler. */
    public const BASES_SHORT = [
        '5_1' => 'açık rızanız', '5_2a' => 'kanunlarda açıkça öngörülmesi', '5_2b' => 'fiili imkânsızlık hâlinde hayatın veya beden bütünlüğünün korunması',
        '5_2c' => 'bir sözleşmenin kurulması veya ifası', '5_2cc' => 'hukuki yükümlülüğümüzü yerine getirmemiz', '5_2d' => 'verinin sizin tarafınızdan alenileştirilmiş olması',
        '5_2e' => 'bir hakkın tesisi, kullanılması veya korunması', '5_2f' => 'temel hak ve özgürlüklerinize zarar vermemek kaydıyla meşru menfaatimiz',
        '6_3a' => 'açık rızanız', '6_3b' => 'kanunlarda açıkça öngörülmesi', '6_3c' => 'fiili imkânsızlık hâlinde hayatın veya beden bütünlüğünün korunması',
        '6_3cc' => 'verinin sizin tarafınızdan iradenize uygun olarak alenileştirilmiş olması', '6_3d' => 'bir hakkın tesisi, kullanılması veya korunması için zorunlu olması',
        '6_3e' => 'kamu sağlığının korunması, tıbbi teşhis, tedavi ve bakım hizmetlerinin yürütülmesi', '6_3f' => 'istihdam, iş sağlığı ve güvenliği, sosyal güvenlik, sosyal hizmetler ve sosyal yardım alanlarındaki hukuki yükümlülüklerimiz',
        '6_3g' => 'siyasi, felsefi, dini veya sendikal amaçlı vakıf, dernek ve kâr amacı gütmeyen kuruluşların üye ve mensuplarına yönelik faaliyetleri',
    ];

    /** KVKK m.11 ilgili kişi hakları. */
    public const RIGHTS = [
        'learn'            => 'Kişisel verilerinin işlenip işlenmediğini öğrenme',
        'info'             => 'İşlenmişse buna ilişkin bilgi talep etme',
        'purpose'          => 'İşlenme amacını ve amacına uygun kullanılıp kullanılmadığını öğrenme',
        'third_parties'    => 'Yurt içinde veya yurt dışında aktarıldığı üçüncü kişileri bilme',
        'rectify'          => 'Eksik veya yanlış işlenmişse düzeltilmesini isteme',
        'erase'            => 'KVKK m.7 çerçevesinde silinmesini veya yok edilmesini isteme',
        'notify_third'     => 'Düzeltme, silme ve yok etme işlemlerinin aktarılan üçüncü kişilere bildirilmesini isteme',
        'object_automated' => 'Münhasıran otomatik sistemlerle analiz sonucu aleyhe bir sonuca itiraz etme',
        'damages'          => 'Kanuna aykırı işleme sebebiyle zarara uğramışsa zararın giderilmesini talep etme',
    ];

    public const RIGHT_LETTERS = [
        'learn' => 'a', 'info' => 'b', 'purpose' => 'c', 'third_parties' => 'ç', 'rectify' => 'd',
        'erase' => 'e', 'notify_third' => 'f', 'object_automated' => 'g', 'damages' => 'ğ',
    ];

    /** KVKK m.9 yurt dışına aktarım dayanakları. */
    public const MECHANISMS = [
        'adequacy'    => 'Yeterlilik kararı (m.9/1)',
        'agreement'   => 'Kamu kurumları arası anlaşma ve Kurul izni (m.9/4-a)',
        'bcr'         => 'Bağlayıcı şirket kuralları (m.9/4-b)',
        'scc'         => 'Standart sözleşme (m.9/4-c)',
        'undertaking' => 'Yazılı taahhütname ve Kurul izni (m.9/4-ç)',
        'incidental'  => 'Arızi aktarım (m.9/6)',
    ];

    public const RECIPIENT_ROLES = [
        'processor'  => 'Veri işleyen',
        'controller' => 'Veri sorumlusu (bağımsız alıcı)',
        'authority'  => 'Yetkili kamu kurum ve kuruluşu',
        'group'      => 'Grup şirketi',
        'other'      => 'Diğer',
    ];

    /** VERBİS'teki yaygın alıcı grupları (serbest metin önerisi). */
    public const RECIPIENT_GROUPS = [
        'Yetkili Kamu Kurum ve Kuruluşları', 'Tedarikçiler', 'İş Ortakları', 'Hissedarlar',
        'Gerçek Kişiler veya Özel Hukuk Tüzel Kişileri', 'Grup Şirketleri', 'Bankalar', 'Hukuk ve Danışmanlık Firmaları',
    ];

    public const CHANNELS = [
        'paper'       => 'Basılı form',
        'web'         => 'Web sitesi / çevrim içi form',
        'email'       => 'E-posta',
        'phone'       => 'Telefon / çağrı merkezi',
        'mobile'      => 'Mobil uygulama',
        'camera'      => 'Kamera (CCTV)',
        'contract'    => 'Sözleşme',
        'third_party' => 'Üçüncü kişiden (iş ortağı, kamu kurumu)',
        'system'      => 'Bilgi sistemi kayıtları',
        'in_person'   => 'Yüz yüze',
    ];

    public const DISPOSAL_METHODS = [
        'delete'    => 'Silme',
        'destroy'   => 'Yok etme',
        'anonymize' => 'Anonim hâle getirme',
    ];

    public const MEDIA = [
        'electronic' => 'Elektronik',
        'physical'   => 'Fiziksel (kâğıt)',
        'hybrid'     => 'Elektronik ve fiziksel',
    ];

    public const MEASURE_KINDS = [
        'technical'      => 'Teknik',
        'administrative' => 'İdari',
    ];

    public const ACTIVITY_STATUSES = [
        'draft'   => 'Taslak',
        'active'  => 'Yürürlükte',
        'retired' => 'Sona erdi',
    ];

    public const VERSION_STATUSES = [
        'draft'      => 'Taslak',
        'in_review'  => 'Onayda',
        'approved'   => 'Onaylı',
        'superseded' => 'Eski sürüm',
    ];

    public const NOTICE_KINDS = [
        'notice'  => 'Aydınlatma metni',
        'consent' => 'Açık rıza metni',
    ];

    public const REQUEST_STATUSES = [
        'received'    => 'Alındı',
        'in_progress' => 'İnceleniyor',
        'responded'   => 'Yanıtlandı',
        'closed'      => 'Kapatıldı',
    ];

    public const REQUEST_CHANNELS = [
        'written'          => 'Yazılı (elden / posta / noter)',
        'kep'              => 'Kayıtlı elektronik posta (KEP)',
        'registered_email' => 'Sistemde kayıtlı e-posta adresi',
        'form'             => 'Güvenli elektronik imza / mobil imza ile form',
        'other'            => 'Diğer',
    ];

    public const OUTCOMES = [
        'accepted' => 'Kabul edildi',
        'partial'  => 'Kısmen kabul',
        'rejected' => 'Reddedildi',
    ];

    public const DISPOSAL_KINDS = [
        'periodic' => 'Periyodik imha',
        'request'  => 'Başvuru üzerine imha',
        'ad_hoc'   => 'Tek seferlik imha',
    ];

    public const DISPOSAL_STATUSES = [
        'planned'   => 'Planlandı',
        'completed' => 'Tamamlandı',
        'cancelled' => 'İptal',
    ];

    public const SEVERITIES = [
        'crit' => 'Kritik',
        'high' => 'Yüksek',
        'med'  => 'Orta',
        'low'  => 'Düşük',
    ];

    public static function bases(): array
    {
        return self::BASES_GENERAL + self::BASES_SPECIAL;
    }

    public static function baseLabel(?string $code): string
    {
        return self::bases()[$code ?? ''] ?? '—';
    }

    /** @var array<string,string>|null tarih → tür ('public' | 'half_day') */
    private static ?array $holidays = null;

    /** Testler ve tatil tablosu değiştiğinde önbelleği boşaltır. */
    public static function resetHolidays(?array $days = null): void
    {
        self::$holidays = $days;
    }

    /** @return array<string,string> */
    private static function holidays(): array
    {
        if (self::$holidays === null) {
            self::$holidays = [];
            foreach (Db::all('SELECT day, kind FROM holidays') as $h) {
                self::$holidays[$h['day']] = $h['kind'];
            }
        }
        return self::$holidays;
    }

    /** Tatil takviminin kapsadığı yıllar (settings.holiday_years). */
    public static function holidayYears(): array
    {
        return array_map('intval', array_filter(array_map('trim', explode(',', setting('holiday_years')))));
    }

    /**
     * Bir tarihten sonraki N. iş günü. Başlangıç günü sayılmaz; cumartesi, pazar ve tatil
     * takvimindeki tam gün resmî tatiller atlanır. Arife (yarım gün) iş günü sayılır, böylece
     * süre ihtiyatlı (erken) biter.
     */
    public static function addBusinessDays(string $date, int $days): string
    {
        $off = self::holidays();
        $d = new \DateTimeImmutable(substr($date, 0, 10));
        while ($days > 0) {
            $d = $d->modify('+1 day');
            if ((int) $d->format('N') <= 5 && ($off[$d->format('Y-m-d')] ?? '') !== 'public') {
                $days--;
            }
        }
        return $d->format('Y-m-d');
    }

    /** [from, to] aralığında tatil takviminin kapsamadığı yıllar; boşsa hesap tatilleri bilerek yapılmıştır. */
    public static function uncoveredYears(string $from, string $to): array
    {
        $covered = self::holidayYears();
        return array_values(array_diff(range((int) substr($from, 0, 4), (int) substr($to, 0, 4)), $covered));
    }

    /** Ülke kodu → Türkçe ad (sık kullanılanlar); bilinmeyen kod olduğu gibi döner. */
    public const COUNTRIES = [
        'TR' => 'Türkiye', 'DE' => 'Almanya', 'US' => 'ABD', 'GB' => 'Birleşik Krallık', 'NL' => 'Hollanda',
        'IE' => 'İrlanda', 'FR' => 'Fransa', 'IT' => 'İtalya', 'ES' => 'İspanya', 'BE' => 'Belçika',
        'AT' => 'Avusturya', 'CH' => 'İsviçre', 'SE' => 'İsveç', 'FI' => 'Finlandiya', 'DK' => 'Danimarka',
        'PL' => 'Polonya', 'AZ' => 'Azerbaycan', 'AE' => 'Birleşik Arap Emirlikleri', 'SG' => 'Singapur', 'IN' => 'Hindistan',
    ];

    public static function country(string $code): string
    {
        return self::COUNTRIES[$code] ?? $code;
    }
}
