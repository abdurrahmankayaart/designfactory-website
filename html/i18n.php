<?php
// ─────────────────────────────────────────────────────────────
//  Çok dil (TR / EN) — hafif sözlük tabanlı i18n
//  Kullanım: t('key') HTML-hazır metin döndürür (şablonlarda ham echo).
//            tset('setting_key','EN karşılığı') ayar-tabanlı metin.
//            tsvc($tr) / tcat($slug) DB/sabit içerik çevirisi.
// ─────────────────────────────────────────────────────────────

const LANGS = ['tr' => 'TR', 'en' => 'EN'];

function cur_lang(): string {
    static $lang = null;
    if ($lang !== null) return $lang;
    // Varsayılan HEP Türkçe. EN yalnızca URL'de ?lang=en varsa.
    // Çerez/otomatik algılama YOK — site kendiliğinden İngilizce açılmaz.
    $l = $_GET['lang'] ?? 'tr';
    if (!isset(LANGS[$l])) $l = 'tr';
    return $lang = $l;
}

// EN seçiliyken sayfa-değiştiren linklerde dili taşımak için ekleme (?lang=en)
function lang_q(): string {
    return cur_lang() === 'en' ? '?lang=en' : '';
}

function t(string $key): string {
    $l = cur_lang();
    return I18N[$l][$key] ?? I18N['tr'][$key] ?? $key;
}

// Geçerli dil için aynı sayfaya dil-değiştirme bağlantısı
function lang_url(string $code): string {
    $path = strtok($_SERVER['REQUEST_URI'] ?? '/', '?');
    $q = $_GET; unset($q['lang']); $q['lang'] = $code;
    return $path . '?' . http_build_query($q);
}

// Ayar-tabanlı metin: TR'de mevcut ayar, EN'de <key>_en ayarı ya da verilen EN
function tset(string $key, string $en): string {
    if (cur_lang() === 'en') {
        $v = get_setting($key . '_en');
        return $v !== '' ? $v : $en;
    }
    return get_setting($key);
}

// Hizmet başlık/açıklama (DB TR) → EN eşlemesi (yoksa TR)
function tsvc(string $tr): string {
    if (cur_lang() !== 'en') return $tr;
    return SVC_EN[$tr] ?? $tr;
}

// Kategori etiketi — dile göre
function tcat(string $slug): string {
    if (cur_lang() === 'en') return CAT_EN[$slug] ?? cat_label($slug);
    return cat_label($slug);
}

const CAT_EN = [
    'arka-plan' => 'Backdrop & Wall',
    'sahne'     => 'Stage & Platform',
    'zemin'     => 'Floor Covering',
    'masa'      => 'Table Décor',
    'sandalye'  => 'Seating',
    'isik'      => 'Lighting',
    'cicek'     => 'Flowers & Styling',
    'genel'     => 'General',
];

const SVC_EN = [
    'Arka Plan & Fon Tasarımı'   => 'Backdrop & Wall Design',
    'Sahne & Platform Kurulumu'  => 'Stage & Platform Setup',
    'Zemin Kaplama'              => 'Floor Covering',
    'Masa Dekoru'                => 'Table Décor',
    'Sandalye & Oturma Düzeni'   => 'Seating & Layout',
    'Işık & Çiçek Süsleme'       => 'Lighting & Florals',
    // Açıklamalar
    'Konseptinize özel arka fon, backdrop ve dekoratif duvar tasarımı ile sahnenizi kusursuz bir çerçeveye alıyoruz.'
        => 'Custom backdrops and decorative walls that frame your stage flawlessly.',
    'Gelin–damat sahnesi, defile yolu ve platform kurulumu; dengeli, güvenli ve göz alıcı sahneler.'
        => 'Bride & groom stages, runways and platforms — balanced, safe and striking.',
    'Yürüyüş yolu, dans pisti ve tören alanı için şık zemin kaplama ve halı uygulamaları.'
        => 'Elegant floor coverings and carpets for walkways, dance floors and ceremony areas.',
    'Masa örtüleri, runnerlar, menaj ve merkez süslemelerle davet masalarınızı özenle donatıyoruz.'
        => 'Linens, runners, place settings and centrepieces to dress your tables with care.',
    'Sandalye giydirme, fiyonk ve oturma düzeni ile misafirleriniz için konforlu ve zarif bir alan.'
        => 'Chair covers, sashes and seating layouts for a comfortable, elegant guest area.',
    'Ambiyans aydınlatması, spot ve ışık gösterileri; taze ve yapay çiçek düzenlemeleriyle tamamlayıcı dokunuşlar.'
        => 'Ambient lighting and shows, with fresh and faux floral arrangements as finishing touches.',
];

const I18N = [
  'tr' => [
    'meta_title_suffix' => 'Etkinlik Tasarım Stüdyosu',
    // Nav
    'nav_services' => 'Hizmetler', 'nav_about' => 'Hakkımızda', 'nav_works' => 'İşler',
    'nav_blog' => 'Blog', 'nav_contact' => 'İletişim', 'nav_quote' => 'Teklif Al',
    'dd_wedding' => 'Düğün', 'dd_engagement' => 'Nişan', 'dd_henna' => 'Kına',
    // Hero
    'tagline_default' => 'Etkinlik Tasarımı & Organizasyonu',
    'hero_cta' => 'Teklif Al', 'hero_works' => 'İşlerimiz', 'scroll_down' => 'Aşağı',
    // Hakkımızda
    'about_kicker' => 'Hakkımızda',
    'about_h2' => 'Mekânı değil, <em>atmosferi</em> kuruyoruz',
    'about_p1' => '%s; düğün, nişan ve kına gecelerinizde konsept tasarımından kuruluma uzanan uçtan uca bir dekor stüdyosudur. Her etkinliği, çiftin tarzına ve mekânın ruhuna göre sıfırdan tasarlıyoruz.',
    'about_p2' => 'Arka plan ve sahneden zemin kaplamasına, masa dekorundan aydınlatmaya kadar her yüzeyi tek elden hazırlıyor; kurulum ve sökümü biz üstleniyoruz. Size yalnızca anın tadını çıkarmak kalıyor.',
    'stat1_lbl' => 'Bu yıldan beri', 'stat2_num' => '500+', 'stat2_lbl' => 'Tamamlanan etkinlik',
    'stat3_num' => 'İstanbul', 'stat3_lbl' => '&amp; Türkiye geneli',
    'feat1_t' => 'Tek elden çözüm', 'feat1_d' => 'Konsept, tasarım, kurulum ve söküm — hepsi tek ekipte.',
    'feat2_t' => 'Mekâna özel tasarım', 'feat2_d' => 'Salon, otel, kır bahçesi ya da açık alan; her mekâna uyarlanır.',
    'feat3_t' => 'Zamanında, kusursuz kurulum', 'feat3_d' => 'Etkinlik öncesi eksiksiz kurulum, sonrası sorunsuz söküm.',
    // Hizmetler
    'svc_kicker' => 'Ne Yapıyoruz', 'svc_h2' => 'Uçtan uca <em>dekor</em>',
    'svc_intro' => 'Konsept tasarımından kuruluma, etkinliğinizin her yüzeyini tek elden hazırlıyoruz.',
    // Süreç
    'proc_kicker' => 'Nasıl Çalışıyoruz', 'proc_h2' => 'Dört adımda <em>kusursuz</em>',
    'proc_intro' => 'İlk görüşmeden etkinlik gününe kadar her aşamada yanınızdayız.',
    'step1_t' => 'Keşif & Görüşme', 'step1_d' => 'Tarihinizi, mekanınızı ve beklentilerinizi dinliyor; ücretsiz keşif yapıyoruz.',
    'step2_t' => 'Konsept & Tasarım', 'step2_d' => 'Zevkinize ve bütçenize uygun konsepti, renk ve dekor planını birlikte netleştiriyoruz.',
    'step3_t' => 'Kurulum', 'step3_d' => 'Arka plan, sahne, zemin, masa ve aydınlatmayı etkinlikten önce eksiksiz kuruyoruz.',
    'step4_t' => 'Etkinlik Günü', 'step4_d' => 'Gün boyunca akışı yönetiyor, etkinlik sonunda sökümü biz üstleniyoruz.',
    // İşler
    'works_kicker' => 'Portföy', 'works_h2' => 'Seçili <em>işlerimiz</em>',
    'works_quote' => '“Her etkinlik kendi hikâyesiyle tasarlanır.”',
    'works_empty_p' => 'Yeni kurulumlarımızın kareleri çok yakında burada olacak. Dilerseniz hemen ücretsiz keşif için bize ulaşın.',
    'works_cta' => 'Teklif Al', 'works_photos' => 'kare', 'works_detail' => 'Detay',
    'works_prep' => 'Portföy hazırlanıyor',
    // Galeri
    'gal_kicker' => 'Galeri', 'gal_h2' => 'Tüm <em>kareler</em>',
    'gal_intro' => 'Arka plan, sahne, zemin, masa ve sandalye dekorlarımızdan bir seçki.',
    'gal_all' => 'Tümü', 'gal_empty_t' => 'Kareler çok yakında',
    'gal_empty_p' => 'Yeni kurulumlarımızı yakında burada paylaşacağız.',
    // SSS
    'faq_kicker' => 'Sık Sorulanlar', 'faq_h2' => 'Aklınızdaki <em>sorular</em>',
    'faq_intro' => 'İlk merak edilenlere kısa yanıtlar. Dahası için bize yazın.',
    'faq1_q' => 'Hangi şehir ve mekanlarda hizmet veriyorsunuz?',
    'faq1_a' => 'İstanbul başta olmak üzere düğün salonları, oteller, kır bahçeleri ve açık alanlarda kurulum yapıyoruz. Biz bir mekan değil, mekanınıza gelen tasarım ekibiyiz.',
    'faq2_q' => 'Fiyatlar nasıl belirleniyor?',
    'faq2_a' => 'Fiyat; etkinlik türü, konsept, davetli sayısı ve seçilen dekor kapsamına göre kişiye özel çıkarılır. Ücretsiz keşif sonrası net bir teklif sunuyoruz.',
    'faq3_q' => 'Ne kadar önceden görüşmeliyiz?',
    'faq3_a' => 'Yoğun sezonda tarihler hızla dolduğu için 1–3 ay önceden iletişime geçmenizi öneririz. Yine de kısa sürede de çözüm üretebiliyoruz.',
    'faq4_q' => 'Kurulum ve söküm size mi ait?',
    'faq4_a' => 'Evet. Etkinlikten önce tüm kurulumu biz yapıyor, etkinlik bitiminde sökümü de biz üstleniyoruz. Siz yalnızca anın tadını çıkarıyorsunuz.',
    'faq5_q' => 'Sadece tek bir bölümü (ör. sahne) yaptırabilir miyim?',
    'faq5_a' => 'Elbette. Komple organizasyon da yapıyoruz; yalnızca arka plan, sahne, masa dekoru veya zemin gibi tek bir kalemi de üstlenebiliyoruz.',
    // Instagram
    'ig_kicker' => 'Instagram', 'ig_follow_suffix' => 'bizi takip edin',
    'ig_intro' => 'En yeni kurulumlarımızı, sahne arkasını ve mutlu anları Instagram\'da paylaşıyoruz.',
    'ig_follow' => 'Takip Et',
    // CTA
    'cta_kicker' => 'Başlayalım', 'cta_h2' => 'Hayalinizi <em>kuralım</em>',
    'cta_quote' => 'Teklif Al', 'cta_wa' => 'WhatsApp',
    // İletişim
    'con_kicker' => 'İletişim', 'con_h2' => 'Konuşalım',
    'con_intro' => 'Formu doldurun, en kısa sürede dönelim. Telefon ve WhatsApp\'tan da ulaşabilirsiniz.',
    'lbl_phone' => 'Telefon', 'lbl_email' => 'E-posta', 'lbl_instagram' => 'Instagram',
    'lbl_location' => 'Konum', 'lbl_hours' => 'Çalışma', 'lbl_social' => 'Sosyal Medya &amp; Hızlı İletişim',
    'form_name' => 'Adınız Soyadınız *', 'form_phone' => 'Telefon', 'form_email' => 'E-posta',
    'form_etype' => 'Organizasyon Türü', 'form_select' => 'Seçiniz',
    'form_date' => 'Organizasyon Tarihi', 'form_msg' => 'Mesajınız',
    'form_msg_ph' => 'Hayalinizdeki dekoru kısaca anlatın...', 'form_submit' => 'Teklif Talebi Gönder',
    'form_note' => 'Göndererek, iletişim bilgilerinizin size dönüş yapılması amacıyla işlenmesini kabul etmiş olursunuz. Detay:',
    'opt_wedding' => 'Düğün', 'opt_engagement' => 'Nişan', 'opt_proposal' => 'Söz / İsteme',
    'opt_henna' => 'Kına Gecesi', 'opt_birthday' => 'Doğum Günü', 'opt_corporate' => 'Kurumsal', 'opt_other' => 'Diğer',
    'form_err' => 'Lütfen adınızı ve en az bir iletişim bilgisi (telefon veya e-posta) girin.',
    'form_ok' => 'Talebiniz alındı. En kısa sürede dönüş yapacağız.',
    'kvkk' => 'Gizlilik &amp; KVKK',
    // Footer
    'footer_tagline' => 'Düğün, nişan ve özel günleriniz için anahtar teslim dekor stüdyosu.',
    'foot_menu' => 'Menü', 'foot_process' => 'Süreç', 'foot_admin' => 'Yönetim',
    'wa_text' => 'Merhaba, etkinlik dekoru için bilgi almak istiyorum.',
  ],
  'en' => [
    'meta_title_suffix' => 'Event Design Studio',
    'nav_services' => 'Services', 'nav_about' => 'About', 'nav_works' => 'Works',
    'nav_blog' => 'Blog', 'nav_contact' => 'Contact', 'nav_quote' => 'Get a Quote',
    'dd_wedding' => 'Wedding', 'dd_engagement' => 'Engagement', 'dd_henna' => 'Henna Night',
    'tagline_default' => 'Event Design & Planning',
    'hero_cta' => 'Get a Quote', 'hero_works' => 'Our Work', 'scroll_down' => 'Scroll down',
    'about_kicker' => 'About',
    'about_h2' => 'We create the <em>atmosphere</em>, not just the venue',
    'about_p1' => '%s is an end-to-end décor studio for weddings, engagements and henna nights — from concept design to on-site setup. We design every event from scratch, around the couple\'s style and the spirit of the venue.',
    'about_p2' => 'From backdrops and stages to floor coverings, table décor and lighting, we prepare every surface in-house; we handle setup and teardown. All that is left for you is to enjoy the moment.',
    'stat1_lbl' => 'In business since', 'stat2_num' => '500+', 'stat2_lbl' => 'Events delivered',
    'stat3_num' => 'İstanbul', 'stat3_lbl' => '&amp; across Türkiye',
    'feat1_t' => 'One team, end to end', 'feat1_d' => 'Concept, design, setup and teardown — all by one team.',
    'feat2_t' => 'Tailored to the venue', 'feat2_d' => 'Ballroom, hotel, garden or open air — adapted to any space.',
    'feat3_t' => 'On-time, flawless setup', 'feat3_d' => 'Complete setup before the event, smooth teardown after.',
    'svc_kicker' => 'What We Do', 'svc_h2' => 'End-to-end <em>décor</em>',
    'svc_intro' => 'From concept to setup, we prepare every surface of your event under one roof.',
    'proc_kicker' => 'How We Work', 'proc_h2' => '<em>Flawless</em> in four steps',
    'proc_intro' => 'From the first meeting to the big day, we are with you at every step.',
    'step1_t' => 'Discovery & Consultation', 'step1_d' => 'We listen to your date, venue and expectations, and make a free site visit.',
    'step2_t' => 'Concept & Design', 'step2_d' => 'We shape the concept, colour and décor plan to your taste and budget, together.',
    'step3_t' => 'Setup', 'step3_d' => 'We install backdrop, stage, flooring, tables and lighting in full before the event.',
    'step4_t' => 'Event Day', 'step4_d' => 'We manage the flow throughout the day and handle teardown at the end.',
    'works_kicker' => 'Portfolio', 'works_h2' => 'Selected <em>works</em>',
    'works_quote' => '“Every event is designed around its own story.”',
    'works_empty_p' => 'Frames from our latest setups are coming here very soon. In the meantime, reach out for a free consultation.',
    'works_cta' => 'Get a Quote', 'works_photos' => 'photos', 'works_detail' => 'Details',
    'works_prep' => 'Portfolio in progress',
    'gal_kicker' => 'Gallery', 'gal_h2' => 'Every <em>frame</em>',
    'gal_intro' => 'A selection from our backdrop, stage, flooring, table and seating décor.',
    'gal_all' => 'All', 'gal_empty_t' => 'Frames coming soon',
    'gal_empty_p' => 'We will share our latest setups here soon.',
    'faq_kicker' => 'FAQ', 'faq_h2' => 'Your <em>questions</em>',
    'faq_intro' => 'Quick answers to the most common questions. For more, just write to us.',
    'faq1_q' => 'Which cities and venues do you serve?',
    'faq1_a' => 'Primarily İstanbul — wedding halls, hotels, garden venues and open-air spaces. We are not a venue; we are the design team that comes to yours.',
    'faq2_q' => 'How is pricing determined?',
    'faq2_a' => 'Pricing is tailored to the event type, concept, guest count and the chosen décor scope. After a free site visit we provide a clear quote.',
    'faq3_q' => 'How far in advance should we talk?',
    'faq3_a' => 'In peak season dates fill up fast, so we recommend reaching out 1–3 months ahead. That said, we can also deliver on short notice.',
    'faq4_q' => 'Do you handle setup and teardown?',
    'faq4_a' => 'Yes. We do the full setup before the event and handle teardown afterwards. You simply enjoy the moment.',
    'faq5_q' => 'Can I request just one part (e.g. the stage)?',
    'faq5_a' => 'Of course. We do full organisations, but can also take on a single item such as the backdrop, stage, table décor or flooring.',
    'ig_kicker' => 'Instagram', 'ig_follow_suffix' => 'follow us',
    'ig_intro' => 'We share our latest setups, behind-the-scenes and happy moments on Instagram.',
    'ig_follow' => 'Follow',
    'cta_kicker' => 'Let\'s Start', 'cta_h2' => 'Let\'s <em>build</em> your dream',
    'cta_quote' => 'Get a Quote', 'cta_wa' => 'WhatsApp',
    'con_kicker' => 'Contact', 'con_h2' => 'Let\'s talk',
    'con_intro' => 'Fill in the form and we will get back to you shortly. You can also reach us by phone or WhatsApp.',
    'lbl_phone' => 'Phone', 'lbl_email' => 'Email', 'lbl_instagram' => 'Instagram',
    'lbl_location' => 'Location', 'lbl_hours' => 'Hours', 'lbl_social' => 'Social &amp; Quick Contact',
    'form_name' => 'Full Name *', 'form_phone' => 'Phone', 'form_email' => 'Email',
    'form_etype' => 'Event Type', 'form_select' => 'Select',
    'form_date' => 'Event Date', 'form_msg' => 'Your Message',
    'form_msg_ph' => 'Briefly describe the décor you dream of...', 'form_submit' => 'Send Request',
    'form_note' => 'By submitting, you consent to your contact details being processed so we can reply. Details:',
    'opt_wedding' => 'Wedding', 'opt_engagement' => 'Engagement', 'opt_proposal' => 'Proposal',
    'opt_henna' => 'Henna Night', 'opt_birthday' => 'Birthday', 'opt_corporate' => 'Corporate', 'opt_other' => 'Other',
    'form_err' => 'Please enter your name and at least one contact detail (phone or email).',
    'form_ok' => 'Your request has been received. We will get back to you soon.',
    'kvkk' => 'Privacy &amp; GDPR',
    'footer_tagline' => 'Turn-key décor studio for weddings, engagements and special days.',
    'foot_menu' => 'Menu', 'foot_process' => 'Process', 'foot_admin' => 'Admin',
    'wa_text' => 'Hello, I would like information about event décor.',
  ],
];
