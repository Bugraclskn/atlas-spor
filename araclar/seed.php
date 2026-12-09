<?php
/**
 * Atlas Spor — örnek içerik yükleyici.
 * Kullanım:  wp eval-file seed.php   (WP-CLI)
 * Tüm kişiler, belgeler ve fiyatlar ÖRNEK VERİDİR.
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }
require_once ABSPATH . 'wp-admin/includes/image.php';
require_once ABSPATH . 'wp-admin/includes/file.php';
require_once ABSPATH . 'wp-admin/includes/media.php';

global $pg, $IMG;
$IMG = getenv( 'ATLAS_IMG' ) ?: '/home/claude/build/img';

function s_img( $file, $title ) {
	global $IMG;
	$src = "$IMG/$file"; if ( ! file_exists( $src ) ) { return 0; }
	$up = wp_upload_dir(); $dest = $up['path'] . '/' . $file; copy( $src, $dest );
	$id = wp_insert_attachment( array( 'post_mime_type' => 'image/jpeg', 'post_title' => $title, 'post_status' => 'inherit' ), $dest );
	wp_update_attachment_metadata( $id, wp_generate_attachment_metadata( $id, $dest ) );
	update_post_meta( $id, '_wp_attachment_image_alt', $title );
	return $id;
}
function s_post( $type, $title, $content, $meta = array(), $extra = array() ) {
	$id = wp_insert_post( array_merge( array( 'post_type' => $type, 'post_title' => $title, 'post_content' => $content, 'post_status' => 'publish' ), $extra ) );
	foreach ( $meta as $k => $v ) { update_post_meta( $id, '_atlas_' . $k, $v ); }
	return $id;
}
function sc( $code ) { return "<!-- wp:shortcode -->\n$code\n<!-- /wp:shortcode -->"; }
function para( $t ) { return "<!-- wp:paragraph -->\n<p>$t</p>\n<!-- /wp:paragraph -->"; }
function head( $t ) { return "<!-- wp:heading -->\n<h2 class=\"wp-block-heading\">$t</h2>\n<!-- /wp:heading -->"; }

// ------------------------------------------------------------ Temizlik
foreach ( get_posts( array( 'post_type' => array( 'post', 'page' ), 'numberposts' => -1, 'post_status' => 'any' ) ) as $p ) { wp_delete_post( $p->ID, true ); }

// ------------------------------------------------------------ Terimler
$goals = atlas_goal_label_list();
foreach ( $goals as $slug => $name ) { wp_insert_term( $name, 'goal', array( 'slug' => $slug, 'description' => "$name hedefi için antrenörler ve programlar." ) ); }
wp_insert_term( 'Bireysel', 'program_type', array( 'slug' => 'bireysel' ) );
wp_insert_term( 'Grup', 'program_type', array( 'slug' => 'grup' ) );
foreach ( array( 'soyunma' => 'Soyunma Odaları', 'dus' => 'Duşlar', 'otopark' => 'Otopark', 'kafe' => 'Kafe' ) as $s => $n ) { wp_insert_term( $n, 'facility_group', array( 'slug' => $s ) ); }

// ------------------------------------------------------------ Antrenörler
$T = array();
$trainers = array(
 'ad' => array( 'Ahmet Demir', 'Baş Antrenör · Kuvvet & Kondisyon Uzmanı', 'Kuvvet antrenmanı, kas gelişimi, sporcu performansı', 12, 900, 'ileri', array( 'kas-kazanimi', 'performans', 'kondisyon' ),
   "Ahmet Demir, 12 yıldır profesyonel sporcular ve amatör sporseverlerle çalışıyor. Periyodizasyon temelli kuvvet programlarıyla ölçülebilir ilerleme hedefler.\n\nSeanslarında her üyeye başlangıç değerlendirmesi (hareket analizi, kuvvet testleri) yapar ve 12 haftalık yol haritası çıkarır.",
   "Beden Eğitimi ve Spor Öğretmenliği (Lisans)\nSpor Bilimleri (Yüksek Lisans)", "Kuvvet ve Kondisyon Uzmanlığı Sertifikası | NSCA | 2016\nKişisel Antrenörlük Belgesi | Gençlik ve Spor Bakanlığı | 2014\nİleri Düzey Olimpik Kaldırışlar | Spor Akademisi | 2019\nİlk Yardım Sertifikası | Kızılay | 2024",
   array( 1 => '07:00-15:00', 2 => '07:00-15:00', 3 => '07:00-15:00', 4 => '07:00-15:00', 5 => '07:00-15:00', 6 => '09:00-14:00' ), 'Türkçe, İngilizce' ),
 'ey' => array( 'Elif Yıldız', 'Pilates & Postür Antrenörü', 'Reformer/mat pilates, core güçlendirme, postür düzeltme', 8, 750, 'tum', array( 'esneklik', 'rehabilitasyon', 'kilo-verme' ),
   "Elif Yıldız, klinik ve stüdyo pilatesinde 8 yıllık deneyime sahip. Bel-boyun ağrısı, masa başı yaşamın getirdiği postür sorunları ve doğum sonrası toparlanma programlarında uzmanlaşmıştır.\n\nBireysel seanslar ve küçük gruplarla çalışır.",
   "Fizyoterapi ve Rehabilitasyon (Lisans)", "Reformer Pilates Eğitmenliği | Pilates Akademi | 2018\nMat Pilates Eğitmenliği | Pilates Akademi | 2017\nPostür ve Hareket Analizi | Spor Hekimliği Derneği | 2020\nİlk Yardım Sertifikası | Kızılay | 2024",
   array( 1 => '09:00-18:00', 2 => '09:00-18:00', 3 => '09:00-18:00', 4 => '09:00-18:00', 5 => '09:00-17:00' ), 'Türkçe, İngilizce' ),
 'mk' => array( 'Mert Kaya', 'Kilo Yönetimi & HIIT Antrenörü', 'Kilo verme, HIIT, metabolik kondisyon, beslenme koçluğu', 6, 600, 'tum', array( 'kilo-verme', 'kondisyon' ),
   "Mert Kaya, sürdürülebilir kilo yönetimine odaklanır: haftalık hedefler, ölçüm takibi ve motivasyon koçluğu seanslarının merkezindedir.\n\nHIIT ve Functional Circuit derslerini yürütür; yeni başlayanlar için kademeli programlar hazırlar.",
   "Spor Yöneticiliği (Lisans)", "Kişisel Antrenörlük Belgesi | Gençlik ve Spor Bakanlığı | 2019\nHIIT Eğitmenliği | Fitness Akademi | 2020\nSporcu Beslenmesi Temel Eğitimi | Beslenme Derneği | 2021",
   array( 1 => '12:00-21:00', 2 => '12:00-21:00', 3 => '12:00-21:00', 4 => '12:00-21:00', 5 => '12:00-20:00', 7 => '10:00-16:00' ), 'Türkçe' ),
 'sb' => array( 'Selin Bozkurt', 'Yoga & Nefes Çalışması Eğitmeni', 'Hatha/Vinyasa yoga, esneklik, nefes ve gevşeme', 9, 650, 'baslangic', array( 'esneklik', 'kondisyon' ),
   "Selin Bozkurt, 9 yıldır yoga eğitmenliği yapıyor. Stres yönetimi, uyku kalitesi ve esneklik hedefleyen üyeler için nazik ama etkili akışlar tasarlar.\n\nYeni başlayanlar için sakin tempolu, anlatımı yüksek dersler verir.",
   "Psikoloji (Lisans)", "200 Saat Yoga Eğitmenliği (RYT-200) | Yoga Alliance | 2016\nNefes Teknikleri Eğitmenliği | Nefes Akademisi | 2019\nİlk Yardım Sertifikası | Kızılay | 2024",
   array( 1 => '08:00-13:00', 2 => '16:00-21:00', 3 => '08:00-13:00', 4 => '16:00-21:00', 6 => '09:00-14:00' ), 'Türkçe, İngilizce' ),
 'cy' => array( 'Can Yılmaz', 'Spinning & Dayanıklılık Antrenörü', 'Spinning, kardiyo dayanıklılığı, triatlon hazırlık', 7, 700, 'orta', array( 'kondisyon', 'kilo-verme', 'performans' ),
   "Can Yılmaz, amatör bisiklet ve triatlon sporcularının hazırlık antrenörüdür. Watt ve nabız bazlı spinning seansları ile ölçülebilir dayanıklılık gelişimi sağlar.\n\nGrup derslerinin yanı sıra bireysel performans testi ve plan hazırlama hizmeti verir.",
   "Antrenörlük Eğitimi (Lisans)", "Spinning Eğitmenliği | Indoor Cycling Akademi | 2018\nBisiklet Antrenörlüğü 1. Kademe | Türkiye Bisiklet Federasyonu | 2019\nPerformans Testleri ve Laktat Eşiği | Spor Bilimleri Derneği | 2021",
   array( 1 => '06:30-12:00', 2 => '17:00-22:00', 3 => '06:30-12:00', 4 => '17:00-22:00', 5 => '06:30-12:00', 6 => '08:00-13:00', 7 => '09:00-13:00' ), 'Türkçe' ),
 'ds' => array( 'Deniz Aksoy', 'Fizyoterapist · Rehabilitasyon Antrenörü', 'Spor yaralanmaları sonrası rehabilitasyon, postür, mobilite', 10, 850, 'tum', array( 'rehabilitasyon', 'esneklik', 'kas-kazanimi' ),
   "Deniz Aksoy, spor yaralanmaları sonrası güvenli dönüş programlarında 10 yıllık deneyime sahip bir fizyoterapisttir. Hekim yönlendirmesiyle çalışır; ağrısız, kademeli ve ölçülebilir hedefler koyar.\n\nSeans öncesi hareket değerlendirmesi ve ev egzersiz planı sunar.",
   "Fizyoterapi ve Rehabilitasyon (Lisans)\nSpor Fizyoterapisi (Yüksek Lisans)", "Fizyoterapist Diploması ve Meslek Odası Kaydı | Fizyoterapistler Derneği | 2014\nManuel Terapi Temel Eğitimi | Manuel Terapi Derneği | 2017\nKinesiotaping Sertifikası | Kinesio Akademi | 2018\nİlk Yardım Sertifikası | Kızılay | 2024",
   array( 1 => '10:00-19:00', 2 => '10:00-19:00', 3 => '10:00-19:00', 4 => '10:00-19:00', 5 => '10:00-16:00' ), 'Türkçe, İngilizce' ),
);
foreach ( $trainers as $k => $t ) {
	list( $name, $title, $exp, $years, $price, $level, $g, $bio, $edu, $certs, $av, $lang ) = $t;
	$meta = array( 'legal_name' => $name, 'title' => $title, 'expertise' => $exp, 'experience' => $years, 'price' => $price, 'level' => $level, 'education' => $edu, 'certificates' => $certs, 'languages' => $lang,
		'email' => strtolower( str_replace( array( ' ', 'ı', 'ü', 'ö', 'ş', 'ç', 'ğ', 'İ' ), array( '.', 'i', 'u', 'o', 's', 'c', 'g', 'i' ), $name ) ) . '@atlasspor.example', 'phone' => '0 (224) 000 00 0' . ( count( $T ) + 1 ) );
	for ( $d = 1; $d <= 7; $d++ ) { $meta[ 'av_' . $d ] = $av[ $d ] ?? ''; }
	$html = ''; foreach ( explode( "\n\n", $bio ) as $pp ) { $html .= para( $pp ) . "\n"; }
	$id = s_post( 'trainer', $name, $html, $meta, array( 'post_excerpt' => $title ) );
	wp_set_object_terms( $id, $g, 'goal' );
	set_post_thumbnail( $id, s_img( "trainer_$k.jpg", "$name portre fotoğrafı" ) );
	$T[ $k ] = $id;
}

// ------------------------------------------------------------ Programlar
$P = array();
$programs = array(
 'kilo' => array( 'Kilo Verme Koçluğu', 'bireysel', 'Birebir kilo yönetimi: antrenman, haftalık ölçüm ve alışkanlık koçluğu bir arada.', array( 'mk', 'ey' ), 600, 60, 1, 'Başlangıç - Orta', '', "Başlangıç vücut analizi ve hedef belirleme\nHaftalık antrenman planı\nİlerleme ölçümü ve geri bildirim", "Kardiyo + direnç antrenmanı kombinasyonu\nHaftalık ölçüm ve hedef güncelleme\nUyku, su, adım hedefi alışkanlık takibi\nEv egzersiz önerileri", array( 'kilo-verme', 'kondisyon' ), 'kilo' ),
 'kas' => array( 'Kas Geliştirme (Hipertrofi & Güç)', 'bireysel', 'Periyodizasyonlu direnç antrenmanı ile kas kütlesi ve kuvvet artışı.', array( 'ad', 'ds' ), 900, 60, 1, 'Orta - İleri', '', "Hareket kalitesi ve kuvvet testleri\n12 haftalık periyodizasyon\nTeknik düzeltme ve güvenli yük artışı", "Squat, deadlift, press, çekiş temelleri\nBölgesel (split) programlar\nİlerleme yükü takibi\nToparlanma ve esneklik protokolü", array( 'kas-kazanimi', 'performans' ), 'kas' ),
 'rehab' => array( 'Rehabilitasyon & Postür', 'bireysel', 'Yaralanma sonrası güvenli dönüş, bel-boyun ağrısı ve postür düzeltme çalışmaları.', array( 'ds', 'ey' ), 850, 60, 1, 'Tüm seviyeler', '', "Fizyoterapist değerlendirmesi\nAğrısız hareket aralığı hedefleri\nKademeli yüklenme planı", "Mobilite ve stabilizasyon egzersizleri\nPostür düzeltici çalışmalar\nEv egzersiz programı\nHekim iş birliği ve rapor", array( 'rehabilitasyon', 'esneklik' ), 'rehab' ),
 'hiit' => array( 'HIIT Kondisyon', 'grup', 'Yüksek yoğunluklu interval antrenman: 45 dakikada maksimum kalori yakımı.', array( 'mk' ), 250, 45, 16, 'Orta', "Pazartesi 19:00\nÇarşamba 19:00\nCuma 18:30\nCumartesi 10:00", "Tabata ve interval protokolleri\nKendi vücut ağırlığı ve kettlebell\nNabız bölgesi takibi", "10 dk ısınma\n25 dk interval blokları\n10 dk soğuma ve esneme", array( 'kilo-verme', 'kondisyon' ), 'hiit' ),
 'pilates' => array( 'Reformer & Mat Pilates', 'grup', 'Core, esneklik ve postür odaklı küçük grup pilates dersi.', array( 'ey' ), 350, 55, 10, 'Tüm seviyeler', "Salı 10:00\nPerşembe 10:00\nPerşembe 18:30\nCumartesi 11:30", "Core güçlendirme\nPostür ve nefes\nOmurga mobilitesi", "Nefes ve ısınma\nMat/reformer akışı\nEsneme ve gevşeme", array( 'esneklik', 'rehabilitasyon' ), 'pilates' ),
 'yoga' => array( 'Yoga Flow', 'grup', 'Nefes ve hareketin uyumlu akışı: esneklik, denge ve zihinsel rahatlama.', array( 'sb' ), 220, 60, 18, 'Başlangıç - Orta', "Pazartesi 09:00\nÇarşamba 09:00\nSalı 18:00\nPerşembe 18:00\nCumartesi 10:00", "Hatha ve vinyasa temelleri\nNefes teknikleri\nGevşeme (yoga nidra)", "Nefes ve merkezleme\nAsana akışı\nDerin gevşeme", array( 'esneklik', 'kondisyon' ), 'yoga' ),
 'spin' => array( 'Spinning', 'grup', 'Müzik eşliğinde nabız ve güç bazlı indoor cycling dersi.', array( 'cy' ), 240, 45, 22, 'Orta', "Pazartesi 07:00\nSalı 18:30\nPerşembe 18:30\nCuma 07:00\nCumartesi 09:00\nPazar 10:00", "Dayanıklılık ve interval sürüşleri\nNabız/watt bölgesi çalışması\nBacak ve core dayanıklılığı", "Isınma\nTırmanış ve sprint blokları\nSoğuma", array( 'kondisyon', 'kilo-verme', 'performans' ), 'spin' ),
 'circuit' => array( 'Functional Circuit', 'grup', 'İstasyon bazlı fonksiyonel antrenman: güç, denge ve kondisyon bir arada.', array( 'mk', 'ad' ), 260, 50, 14, 'Orta - İleri', "Salı 19:30\nPerşembe 19:30\nCumartesi 12:00", "Fonksiyonel hareket kalıpları\nKuvvet + kardiyo istasyonları\nTakım motivasyonu", "8 istasyon, 3 tur\nTekniğe odaklı geçişler\nSoğuma ve mobilite", array( 'kondisyon', 'kas-kazanimi', 'performans' ), 'circuit' ),
);
foreach ( $programs as $k => $p ) {
	list( $title, $type, $desc, $tr, $price, $dur, $cap, $lvl, $sch, $scope, $content, $g, $img ) = $p;
	$id = s_post( 'program', $title, para( $desc ) . "\n" . para( 'Programa katılmadan önce kısa bir sağlık değerlendirmesi yapılır. Seans saatlerini online takvimden seçebilirsiniz.' ),
		array( 'trainers' => array_map( function ( $x ) use ( $T ) { return $T[ $x ]; }, $tr ), 'price' => $price, 'duration' => $dur, 'capacity' => $cap, 'level' => $lvl, 'schedule' => $sch, 'scope' => $scope, 'content' => $content ), array( 'post_excerpt' => $desc ) );
	wp_set_object_terms( $id, $type, 'program_type' ); wp_set_object_terms( $id, $g, 'goal' );
	set_post_thumbnail( $id, s_img( "program_$img.jpg", "$title kapak görseli" ) );
	$P[ $k ] = $id;
}

// ------------------------------------------------------------ PT paketleri
foreach ( array(
	array( 'Tek Seans', 1, 800, 14, "60 dakikalık birebir seans\nHareket değerlendirmesi\nSeçtiğiniz antrenörle", 0 ),
	array( 'Başlangıç — 10 Seans', 10, 7000, 90, "Seans başı 700 ₺\nBaşlangıç vücut analizi\nHaftalık ilerleme notu\nAntrenör değişikliği hakkı", 0 ),
	array( 'Gelişim — 20 Seans', 20, 12800, 150, "Seans başı 640 ₺\nAylık ölçüm ve hedef güncelleme\nEv egzersiz programı\nSeans erteleme: 24 saat öncesine kadar ücretsiz", 1 ),
	array( 'Performans — 30 Seans', 30, 17100, 240, "Seans başı 570 ₺\nPeriyodize 24 haftalık plan\nBeslenme koçluğu görüşmeleri\n2 bölgesel salon kullanım hakkı", 0 ),
) as $pk ) { s_post( 'pt_package', $pk[0], '', array( 'sessions' => $pk[1], 'price' => $pk[2], 'validity' => $pk[3], 'features' => $pk[4], 'popular' => $pk[5] ? '1' : '0' ) ); }

// ------------------------------------------------------------ Salonlar
$H = array();
$halls = array(
 'ana' => array( 'Ana Fonksiyonel Salon', 'Rack, platform ve serbest ağırlık alanlarıyla tam donanımlı ana antrenman salonu. Özel grup, takım ve atölye etkinlikleri için kiralanabilir.', 40, 320, 1800, '07:00-23:00', "10 adet güç rafı ve olimpik platform\nSerbest ağırlık seti (2,5–60 kg)\nKettlebell, TRX, plyo kutu\nProfesyonel ses sistemi\nİklimlendirme ve havalandırma" ),
 'studyo' => array( 'Stüdyo A — Pilates & Yoga', 'Boydan aynalı, ahşap zeminli sakin stüdyo. Pilates, yoga ve nefes atölyeleri için ideal.', 20, 90, 900, '08:00-22:00', "6 reformer, 20 mat\nBoydan ayna ve ısıtmalı zemin\nAyarlanabilir ışık ve ses sistemi\nBlok, kemer, bolster ekipmanı" ),
 'spin' => array( 'Spinning Salonu', 'Işık ve ses efektli, 24 bisikletli indoor cycling salonu.', 24, 110, 1100, '08:00-22:00', "24 adet watt ölçerli bisiklet\nNabız ekranı ve performans panosu\nIşık ve ses sistemi\nBisiklet ayakkabısı kiralama" ),
 'cok' => array( 'Çok Amaçlı Spor Salonu', 'Basketbol, voleybol, futsal ve turnuva organizasyonlarına uygun geniş kapalı spor salonu.', 120, 600, 3200, '09:00-23:00', "Basketbol/voleybol/futsal çizgileri\nİzleyici tribünü (80 kişilik)\nSkorbord ve hakem masası\nİlk yardım odası" ),
);
foreach ( $halls as $k => $h ) {
	$ids = array(); for ( $v = 0; $v < 3; $v++ ) { $ids[] = s_img( "hall_{$k}_$v.jpg", $h[0] . ' fotoğraf ' . ( $v + 1 ) ); }
	$id = s_post( 'hall', $h[0], para( $h[1] ) . "\n" . para( 'Kiralama saatlik yapılır; etkinlik türü ve katılımcı sayısı rezervasyon notunda belirtilmelidir. Rezervasyon onayı e-posta ile bildirilir.' ),
		array( 'capacity' => $h[2], 'area' => $h[3], 'price' => $h[4], 'open' => $h[5], 'features' => $h[6], 'gallery' => implode( ',', array_slice( $ids, 1 ) ) ), array( 'post_excerpt' => $h[1] ) );
	set_post_thumbnail( $id, $ids[0] ); $H[ $k ] = $id;
}

// ------------------------------------------------------------ Tesis olanakları
$fac = array(
 array( 'Soyunma Odaları', 'soyunma', 'locker', '06:30–23:00', "Kadın ve erkek için ayrı, geniş soyunma odaları\nKişiye özel şifreli dolaplar (ücretsiz)\nSaç kurutma makineleri ve aynalar\nEngelli erişimine uygun ayrı soyunma kabini\nÜyelere ücretsiz havlu hizmeti (Atlas Pro)" ),
 array( 'Duşlar', 'dus', 'shower', '06:30–23:00', "Sıcak su 7/24 kesintisiz\nTek kişilik kapalı duş kabinleri\nEngelli duşu ve oturma bankı\nŞampuan ve duş jeli dispenserleri\nSauna ve buhar odası (üyelik planına dahil)" ),
 array( 'Otopark', 'otopark', 'parking', '24 saat', "120 araçlık açık, 40 araçlık kapalı otopark\nÜyelere 3 saat ücretsiz\nEngelli araçlarına ayrılmış 6 park yeri\nElektrikli araç şarj noktası (4 adet)\nBisiklet park alanı ve güvenlik kamerası" ),
 array( 'Atlas Kafe', 'kafe', 'cafe', '07:00–22:00', "Protein bar, smoothie ve sağlıklı atıştırmalıklar\nFiltre kahve, çay ve bitki çayları\nGlütensiz ve vegan seçenekler\nÇalışma ve buluşma alanı, ücretsiz Wi-Fi\nBahçe terası" ),
);
foreach ( $fac as $i => $f ) {
	$id = s_post( 'facility', $f[0], para( $f[0] . ' ile antrenman öncesi ve sonrası konforunuz için düşündük.' ), array( 'icon' => $f[2], 'hours' => $f[3], 'details' => $f[4] ), array( 'menu_order' => $i ) );
	wp_set_object_terms( $id, $f[1], 'facility_group' );
}

// ------------------------------------------------------------ Üyelik planları
$MP = array();
foreach ( array(
	array( 'Öğrenci', 790, 1, "Öğrenci belgesi ile\nHafta içi 06:30–17:00\nGrup dersleri %20 indirimli", 0 ),
	array( 'Başlangıç', 1190, 1, "Tüm salonlara giriş\nSoyunma odası ve duş\n3 ücretsiz grup dersi/ay", 0 ),
	array( 'Aktif — 3 Aylık', 2990, 3, "Sınırsız grup dersi\nİlk PT seansı hediye\nÜyelik dondurma hakkı (30 gün)\nAylık vücut analizi", 1 ),
	array( 'Atlas Pro — Yıllık', 9900, 12, "Sınırsız grup dersi\n4 PT seansı hediye\nSauna ve buhar odası\nHavlu hizmeti ve ücretsiz otopark\nÜyelik dondurma hakkı (60 gün)", 0 ),
) as $m ) { $MP[] = s_post( 'membership_plan', $m[0], '', array( 'price' => $m[1], 'months' => $m[2], 'features' => $m[3], 'popular' => $m[4] ? '1' : '0' ) ); }

// ------------------------------------------------------------ Sayfalar
$pg = array();
function s_page( $key, $title, $content, $parent = 0, $excerpt = '', $order = 0, $slug = '' ) {
	global $pg;
	$id = wp_insert_post( array( 'post_type' => 'page', 'post_title' => $title, 'post_content' => $content, 'post_status' => 'publish', 'post_parent' => $parent, 'post_excerpt' => $excerpt, 'menu_order' => $order, 'post_name' => $slug ) );
	$pg[ $key ] = $id; update_option( 'atlas_page_' . $key, $id );
	return $id;
}
$home = s_page( 'home', 'Ana Sayfa', '', 0, '', 0, 'ana-sayfa' );

// --- PT Eğitmenleri (derin katman)
$pt = s_page( 'pt', 'PT Eğitmenleri', para( 'Atlas Spor’da kişisel antrenörlük hizmeti; bireysel ve grupsal antrenman, şeffaf paket ve seans ücretleri, detaylı eğitim içeriği, antrenör seçimi ve online randevu adımlarından oluşur. Aşağıdan size uygun adımı seçin.' ) . "\n" . sc( '[atlas_children]' ), 0, 'Bireysel ve grupsal antrenman, paketler, antrenör seçimi ve online randevu.', 1, 'pt-egitmenleri' );
s_page( 'individual', 'Bireysel Antrenman', para( 'Birebir seanslarda program tamamen size göre hazırlanır. Başlangıç değerlendirmesi, ölçülebilir hedefler ve haftalık takip her programın parçasıdır.' ) . "\n" . sc( '[atlas_programs type="bireysel"]' ) . "\n" . head( 'Bireysel antrenmana nasıl başlarım?' ) . "\n" . para( '1) Antrenörünüzü seçin, 2) online takvimden saat ayırın, 3) ilk seansta değerlendirme yapılsın, 4) kişisel yol haritanızı alın.' ), $pt, 'Size özel program, birebir takip ve ölçülebilir hedefler.', 1, 'bireysel-antrenman' );
s_page( 'group', 'Grupsal Antrenman', para( 'Kontenjanlı grup dersleri motivasyonu yükseltir ve bütçe dostudur. Ders programı ve kontenjan durumunu online takvimden görebilir, tek tıkla yerinizi ayırtabilirsiniz.' ) . "\n" . sc( '[atlas_programs type="grup"]' ), $pt, 'HIIT, Pilates, Yoga, Spinning ve Functional Circuit dersleri.', 2, 'grupsal-antrenman' );
s_page( 'packages', 'PT Paketleri & Seans Ücretleri', para( 'Paket aldıkça seans başı ücret düşer. Aşağıda paketleri ve antrenör bazlı tekil seans ücretlerini bulabilirsiniz. Tüm fiyatlara KDV dahildir.' ) . "\n" . sc( '[atlas_packages]' ) . "\n" . head( 'Antrenör bazlı seans ücretleri' ) . "\n" . sc( '[atlas_session_prices]' ), $pt, 'Şeffaf seans ücretleri ve avantajlı PT paketleri.', 3, 'pt-paketleri-seans-ucretleri' );
s_page( 'details', 'Eğitim Detayları', para( 'Her programın kapsamı, içeriği ve günleri aşağıda listelenmiştir. Ayrıntı için başlığa tıklayın.' ) . "\n" . sc( '[atlas_training_details]' ), $pt, 'Programların kapsamı, içeriği, günleri ve saatleri.', 4, 'egitim-detaylari' );
s_page( 'trainer-pick', 'Antrenör Seçimi', para( 'Hedefinize, seviyenize ve bütçenize göre filtreleyin; beğendiğiniz antrenörün profilini inceleyin veya doğrudan randevu alın. Karar vermekte zorlanıyorsanız <a href="' . '/atlas-lab/akilli-eslestirme/' . '">Akıllı Eşleştirme</a> aracını deneyin.' ) . "\n" . sc( '[atlas_trainer_picker]' ), $pt, 'Filtreleyin, karşılaştırın, antrenörünüzü seçin.', 5, 'antrenor-secimi' );
s_page( 'booking', 'Online Randevu & Rezervasyon', para( 'Bireysel PT, grup dersi veya salon kiralama için üç adımda rezervasyon yapın. Onay bilgisi e-posta ile iletilir.' ) . "\n" . sc( '[atlas_booking]' ), $pt, 'PT, grup dersi ve salon için 3 adımda online rezervasyon.', 6, 'online-randevu-rezervasyon' );

// --- Antrenörler
s_page( 'trainers', 'Antrenörlerimiz', para( 'Her antrenörümüzün resmi adı, uzmanlık alanları, özgeçmişi, sertifika/belgeleri ve online takvimi profil sayfasındadır.' ) . "\n" . sc( '[atlas_trainers]' ), 0, 'Uzmanlık alanları, özgeçmiş, belgeler ve online takvim.', 2, 'antrenorler' );

// --- Salon & Kiralama
$halls_p = s_page( 'halls', 'Salon & Kiralama', para( 'Dört farklı salonumuzu saatlik olarak kiralayabilirsiniz. Her salon sayfasında fotoğraflar, donanım, kapasite ve haftalık doluluk takvimi bulunur.' ) . "\n" . sc( '[atlas_halls]' ), 0, 'Salon bilgileri, fotoğraflar ve online rezervasyon.', 3, 'salon-kiralama' );
s_page( 'terms', 'Kiralama Koşulları', head( 'Salon kiralama koşulları' ) . "\n" . para( 'Rezervasyonlar saatliktir ve en az 1 saatlik süre için yapılır. Onay e-postası alınmadan rezervasyon kesinleşmiş sayılmaz.' ) . "\n" . para( 'Ücretsiz iptal: etkinlikten 24 saat öncesine kadar. Sonrasındaki iptallerde bir saatlik bedel tahsil edilir. Salonlarda kullanılan ekipman için hasar bedeli kiracıya aittir.' ) . "\n" . para( 'Etkinlik türü ve katılımcı sayısı rezervasyon notunda belirtilmelidir. Kapasite aşımına izin verilmez.' ), $halls_p, 'Rezervasyon, iptal ve kullanım koşulları.', 1, 'kiralama-kosullari' );

// --- Tesis Olanakları
$fac_p = s_page( 'facilities', 'Tesis Olanakları', para( 'Antrenman öncesi ve sonrası konforunuz için soyunma odaları, duşlar, otopark ve kafe hizmetlerimiz sizi bekliyor.' ) . "\n" . sc( '[atlas_children]' ), 0, 'Soyunma odası, duş, otopark ve kafe.', 4, 'tesis-olanaklari' );
foreach ( array( array( 'locker', 'Soyunma Odaları', 'soyunma', 'Ayrı kadın ve erkek soyunma odaları, şifreli dolaplar.' ), array( 'shower', 'Duşlar', 'dus', 'Sıcak su kesintisiz, kapalı duş kabinleri ve engelli duşu.' ), array( 'parking', 'Otopark', 'otopark', '160 araçlık otopark, engelli park yerleri ve şarj noktaları.' ), array( 'cafe', 'Kafe', 'kafe', 'Sağlıklı menü, vegan ve glütensiz seçenekler.' ) ) as $i => $f ) {
	s_page( 'fac-' . $f[0], $f[1], sc( '[atlas_facilities group="' . $f[2] . '"]' ), $fac_p, $f[3], $i + 1, sanitize_title( $f[1] ) );
}

// --- Üyelik
$mem = s_page( 'plans', 'Üyelik', para( 'Size uygun planı seçin, online üye olun. Üyeler randevularını, ilerleme günlüklerini ve üyelik işlemlerini üye panelinden yönetir.' ) . "\n" . sc( '[atlas_plans]' ) . "\n" . head( 'Sık sorulan sorular' ) . "\n" . "<!-- wp:html -->\n<details class=\"atlas-acc\"><summary>Üyeliğimi dondurabilir miyim?</summary><div class=\"atlas-acc__body\"><p>Aktif üyeliklerde panelden dondurma yapabilirsiniz. Dondurma sonlandığında bitiş tarihiniz dondurulan gün kadar uzar (en fazla 30 gün).</p></div></details>\n<details class=\"atlas-acc\"><summary>Ödemeyi nasıl yaparım?</summary><div class=\"atlas-acc__body\"><p>Plan seçimi sonrası üyeliğiniz “ödeme bekleniyor” durumunda oluşur. Ödeme tesis kasasında tamamlandığında yönetim üyeliğinizi aktifleştirir.</p></div></details>\n<details class=\"atlas-acc\"><summary>Üyeliğimi iptal edebilir miyim?</summary><div class=\"atlas-acc__body\"><p>Evet, üye panelindeki “Üyelik İşlemleri” bölümünden iptal edebilirsiniz.</p></div></details>\n<!-- /wp:html -->", 0, 'Esnek üyelik planları ve online üye işlemleri.', 5, 'uyelik' );
s_page( 'register', 'Kayıt Ol', sc( '[atlas_register]' ), $mem, 'Online üyelik başvurusu.', 1, 'kayit-ol' );
s_page( 'login', 'Giriş Yap', sc( '[atlas_login]' ), $mem, 'Üye girişi.', 2, 'giris-yap' );
s_page( 'panel', 'Üye Paneli', sc( '[atlas_member_panel]' ), $mem, 'Randevular, ilerleme günlüğü, profil ve üyelik işlemleri.', 3, 'uye-paneli' );

// --- Atlas Lab (Farklılık)
$lab = s_page( 'lab', 'Atlas Lab', para( 'Atlas Spor’u farklı kılan dijital araçlar: antrenör eşleştirme sihirbazı, sağlık hesaplayıcıları, canlı salon doluluğu ve üye ilerleme günlüğü.' ) . "\n" . sc( '[atlas_children]' ) . "\n" . head( 'Bugünkü salon doluluğu' ) . "\n" . sc( '[atlas_load_widget]' ), 0, 'Akıllı eşleştirme, hesaplayıcılar ve canlı doluluk.', 6, 'atlas-lab' );
s_page( 'matcher', 'Akıllı Eşleştirme', para( 'Beş soruyu yanıtlayın; hedefiniz, seviyeniz, bütçeniz ve zamanınıza göre en uyumlu antrenörleri puanlayıp sıralayalım.' ) . "\n" . sc( '[atlas_matcher]' ), $lab, 'Beş soruda size en uygun antrenör ve paket.', 1, 'akilli-eslestirme' );
s_page( 'tools', 'Sağlık Hesaplayıcıları', para( 'VKİ, günlük kalori ihtiyacı, 1RM ve hedef nabız bölgelerinizi tek yerden hesaplayın.' ) . "\n" . sc( '[atlas_tools]' ), $lab, 'VKİ, kalori, 1RM ve nabız bölgeleri.', 2, 'saglik-hesaplayicilari' );

// --- Hakkımızda + alt sayfalar
$about = s_page( 'about', 'Hakkımızda', para( 'Atlas Spor Kompleksi; uzman antrenör kadrosu, modern salonları ve erişilebilir tesisiyle her seviyeden sporcuya hizmet verir. Misyonumuz herkes için güvenli, ulaşılabilir ve ölçülebilir ilerleme sağlamaktır.' ) . "\n" . sc( '[atlas_stats]' ) . "\n" . sc( '[atlas_children]' ), 0, 'Kurumsal bilgiler, iletişim, erişilebilirlik ve gizlilik.', 7, 'hakkimizda' );
s_page( 'contact', 'İletişim', "<!-- wp:html -->\n<p><strong>Adres:</strong> Spor Caddesi No: 12, Nilüfer / Bursa<br><strong>Telefon:</strong> <a href=\"tel:+902240000000\">0 (224) 000 00 00</a><br><strong>E-posta:</strong> <a href=\"mailto:info@atlasspor.example\">info@atlasspor.example</a><br><strong>Çalışma saatleri:</strong> Hafta içi 06:30–23:00, hafta sonu 08:00–21:00</p>\n<!-- /wp:html -->\n" . sc( '[atlas_contact]' ), $about, 'Adres, telefon ve iletişim formu.', 1, 'iletisim' );
s_page( 'a11y', 'Erişilebilirlik Beyanı', head( 'Erişilebilirlik taahhüdümüz' ) . "\n" . para( 'Atlas Spor, web sitesinin engelli bireyler dahil herkes tarafından kullanılabilir olması için WCAG 2.2 AA düzeyini hedefler.' ) . "\n" . head( 'Sitede sunulan erişilebilirlik özellikleri' ) . "\n" . "<!-- wp:html -->\n<ul class=\"atlas-list\"><li>Her sayfada “İçeriğe geç”, “Ana menüye geç” ve “Alt bilgiye geç” bağlantıları</li><li>Tamamen klavye ile gezilebilen 3 seviyeli menü (Tab, Enter, Esc)</li><li>Sol altta Erişilebilirlik Araç Çubuğu: yazı boyutu, yüksek kontrast, koyu tema, gri tonlama, bağlantı vurgulama, okunaklı yazı tipi, satır/harf aralığı, animasyon durdurma ve büyük imleç</li><li>Ekran okuyucular için anlamlı başlık yapısı, ARIA etiketleri ve canlı bölge duyuruları</li><li>Tüm formlarda görünür etiketler, hata mesajları ve otomatik doldurma</li><li>Odak göstergesi ve en az 44 px dokunma hedefleri</li><li>Görseller için alternatif metinler; süs görselleri ekran okuyuculardan gizlenir</li><li>“Hareket azalt” tercihine saygı; animasyonlar durdurulabilir</li><li>Engelli erişimine uygun soyunma kabini, duş, park yeri ve rampa bilgileri Tesis Olanakları sayfasında</li></ul>\n<!-- /wp:html -->\n" . head( 'Geri bildirim' ) . "\n" . para( 'Erişilemeyen bir içerikle karşılaşırsanız <a href="/hakkimizda/iletisim/">iletişim formundan</a> bize yazın; en geç 5 iş günü içinde dönüş yapıyoruz.' ), $about, 'WCAG 2.2 AA hedefi ve erişilebilirlik özellikleri.', 2, 'erisilebilirlik-beyani' );
s_page( 'kvkk', 'Gizlilik ve KVKK', para( 'Bu metin örnek bir aydınlatma metnidir; yayına almadan önce hukuk danışmanınızla gözden geçiriniz.' ) . "\n" . head( 'Kişisel verilerin işlenmesi' ) . "\n" . para( 'Rezervasyon ve üyelik süreçlerinde ad-soyad, e-posta, telefon ve sağlık hedefi bilgileriniz; hizmetin sunulması, rezervasyon yönetimi ve iletişim amaçlarıyla, 6698 sayılı KVKK kapsamında işlenir. Verileriniz yasal zorunluluklar dışında üçüncü kişilerle paylaşılmaz.' ) . "\n" . para( 'KVKK madde 11 kapsamındaki haklarınız için <a href="/hakkimizda/iletisim/">iletişim</a> sayfamızdan başvurabilirsiniz.' ), $about, 'KVKK aydınlatma metni.', 3, 'gizlilik-kvkk' );

// ------------------------------------------------------------ Menüler
$menu = wp_create_nav_menu( 'Ana Menü' ); $fmenu = wp_create_nav_menu( 'Alt Menü' );
function mi( $menu, $args ) { return wp_update_nav_menu_item( $menu, 0, array_merge( array( 'menu-item-status' => 'publish' ), $args ) ); }
function m_post( $menu, $id, $parent = 0, $pos = 0, $title = '' ) { $a = array( 'menu-item-object-id' => $id, 'menu-item-object' => get_post_type( $id ), 'menu-item-type' => 'post_type', 'menu-item-parent-id' => $parent, 'menu-item-position' => $pos ); if ( $title ) { $a['menu-item-title'] = $title; } return mi( $menu, $a ); }
function m_link( $menu, $title, $url, $parent = 0, $pos = 0 ) { return mi( $menu, array( 'menu-item-type' => 'custom', 'menu-item-title' => $title, 'menu-item-url' => $url, 'menu-item-parent-id' => $parent, 'menu-item-position' => $pos ) ); }
function m_term( $menu, $term, $parent = 0, $pos = 0 ) { return mi( $menu, array( 'menu-item-type' => 'taxonomy', 'menu-item-object' => $term->taxonomy, 'menu-item-object-id' => $term->term_id, 'menu-item-parent-id' => $parent, 'menu-item-position' => $pos ) ); }

$n = 0;
// 1) PT Eğitmenleri
$m_pt = m_post( $menu, $pg['pt'], 0, ++$n );
$m_ind = m_post( $menu, $pg['individual'], $m_pt, ++$n );
foreach ( array( 'kilo', 'kas', 'rehab' ) as $k ) { m_post( $menu, $P[ $k ], $m_ind, ++$n ); }
$m_grp = m_post( $menu, $pg['group'], $m_pt, ++$n );
foreach ( array( 'hiit', 'pilates', 'yoga', 'spin', 'circuit' ) as $k ) { m_post( $menu, $P[ $k ], $m_grp, ++$n ); }
foreach ( array( 'packages', 'details', 'trainer-pick', 'booking' ) as $k ) { m_post( $menu, $pg[ $k ], $m_pt, ++$n ); }
// 2) Antrenörler
$m_tr = m_post( $menu, $pg['trainers'], 0, ++$n );
foreach ( $T as $id ) { m_post( $menu, $id, $m_tr, ++$n ); }
$m_goal = m_link( $menu, 'Hedefe Göre Antrenörler', '#', $m_tr, ++$n );
foreach ( array_keys( $goals ) as $slug ) { m_term( $menu, get_term_by( 'slug', $slug, 'goal' ), $m_goal, ++$n ); }
// 3) Salon & Kiralama
$m_h = m_post( $menu, $pg['halls'], 0, ++$n );
foreach ( $H as $id ) { m_post( $menu, $id, $m_h, ++$n ); }
m_link( $menu, 'Salon Rezervasyonu', add_query_arg( 'type', 'hall', get_permalink( $pg['booking'] ) ) . '#atlas-booking', $m_h, ++$n );
m_post( $menu, $pg['terms'], $m_h, ++$n );
// 4) Tesis
$m_f = m_post( $menu, $pg['facilities'], 0, ++$n );
foreach ( array( 'locker', 'shower', 'parking', 'cafe' ) as $k ) { m_post( $menu, $pg[ 'fac-' . $k ], $m_f, ++$n ); }
// 5) Üyelik
$m_m = m_post( $menu, $pg['plans'], 0, ++$n );
foreach ( array( 'register', 'login', 'panel' ) as $k ) { m_post( $menu, $pg[ $k ], $m_m, ++$n ); }
// 6) Atlas Lab
$m_l = m_post( $menu, $pg['lab'], 0, ++$n );
foreach ( array( 'matcher', 'tools' ) as $k ) { m_post( $menu, $pg[ $k ], $m_l, ++$n ); }
// 7) Hakkımızda
$m_a = m_post( $menu, $pg['about'], 0, ++$n );
foreach ( array( 'contact', 'a11y', 'kvkk' ) as $k ) { m_post( $menu, $pg[ $k ], $m_a, ++$n ); }
$fn = 0; foreach ( array( 'about', 'contact', 'a11y', 'kvkk', 'terms' ) as $k ) { m_post( $fmenu, $pg[ $k ], 0, ++$fn ); }
set_theme_mod( 'nav_menu_locations', array( 'primary' => $menu, 'footer' => $fmenu ) );

// ------------------------------------------------------------ Ayarlar
update_option( 'show_on_front', 'page' ); update_option( 'page_on_front', $home ); update_option( 'default_comment_status', 'closed' ); update_option( 'default_ping_status', 'closed' );
update_option( 'blog_public', 1 ); update_option( 'users_can_register', 0 ); update_option( 'WPLANG', '' );
global $wp_rewrite; $wp_rewrite->set_permalink_structure( '/%postname%/' ); flush_rewrite_rules( true );

// ------------------------------------------------------------ Örnek rezervasyonlar (doluluk göstergesi için)
$tz = wp_timezone();
$seed_res = array(
	array( 'hall', $H['ana'], 1, '10:00' ), array( 'hall', $H['ana'], 1, '11:00' ), array( 'hall', $H['ana'], 1, '18:00' ), array( 'hall', $H['ana'], 0, '21:00' ),
	array( 'hall', $H['studyo'], 1, '09:00' ), array( 'hall', $H['cok'], 2, '19:00' ), array( 'hall', $H['cok'], 2, '20:00' ),
	array( 'pt', $T['ad'], 1, '09:00' ), array( 'pt', $T['ad'], 1, '10:00' ), array( 'pt', $T['mk'], 2, '18:00' ), array( 'pt', $T['ey'], 2, '11:00' ),
);
foreach ( $seed_res as $r ) {
	$d = new DateTime( 'today', $tz ); $d->modify( '+' . $r[2] . ' day' ); $date = $d->format( 'Y-m-d' );
	$id = wp_insert_post( array( 'post_type' => 'reservation', 'post_status' => 'publish', 'post_title' => 'Örnek rezervasyon — ' . get_the_title( $r[1] ) . ' — ' . $date . ' ' . $r[3] ) );
	foreach ( array( 'res_type' => $r[0], 'target_id' => $r[1], 'date' => $date, 'time' => $r[3], 'end' => sprintf( '%02d:00', (int) $r[3] + 1 ), 'name' => 'Örnek Müşteri', 'email' => 'ornek@atlasspor.example', 'phone' => '05000000000', 'note' => 'Örnek veri', 'status' => 'onaylandi', 'user_id' => 0 ) as $k => $v ) { update_post_meta( $id, '_atlas_' . $k, $v ); }
}

mt_srand( 42 );
$busy = array( 'ana' => 0.55, 'studyo' => 0.4, 'spin' => 0.5, 'cok' => 0.3 );
foreach ( $H as $hk => $hid ) {
	for ( $dd = 0; $dd < 7; $dd++ ) {
		$d = new DateTime( 'today', $tz ); $d->modify( "+$dd day" ); $date = $d->format( 'Y-m-d' );
		foreach ( atlas_slots( 'hall', $hid, $date ) as $sl ) {
			$h = (int) $sl['time']; $peak = ( $h >= 17 && $h <= 21 ) ? 1.5 : ( ( $h >= 7 && $h <= 10 ) ? 1.0 : 0.6 );
			if ( ! $sl['available'] || mt_rand( 0, 999 ) / 1000 > $busy[ $hk ] * $peak * 0.7 ) { continue; }
			$id = wp_insert_post( array( 'post_type' => 'reservation', 'post_status' => 'publish', 'post_title' => 'Örnek rezervasyon — ' . get_the_title( $hid ) . ' — ' . $date . ' ' . $sl['time'] ) );
			foreach ( array( 'res_type' => 'hall', 'target_id' => $hid, 'date' => $date, 'time' => $sl['time'], 'end' => $sl['end'], 'name' => 'Örnek Müşteri', 'email' => 'ornek@atlasspor.example', 'phone' => '05000000000', 'note' => 'Örnek veri', 'status' => 'onaylandi', 'user_id' => 0 ) as $k => $v ) { update_post_meta( $id, '_atlas_' . $k, $v ); }
		}
	}
}

// ------------------------------------------------------------ Demo üye
$uid = wp_insert_user( array( 'user_login' => 'demo.uye', 'user_pass' => 'Demo.2026!', 'user_email' => 'demo.uye@atlasspor.example', 'display_name' => 'Demo Üye', 'first_name' => 'Demo Üye', 'role' => 'atlas_member' ) );
if ( ! is_wp_error( $uid ) ) {
	update_user_meta( $uid, 'atlas_member_no', 'ATL-' . str_pad( $uid, 6, '0', STR_PAD_LEFT ) ); update_user_meta( $uid, 'atlas_phone', '05000000000' ); update_user_meta( $uid, 'atlas_goal', 'kilo-verme' );
	update_user_meta( $uid, 'atlas_plan_id', $MP[2] ); update_user_meta( $uid, 'atlas_status', 'aktif' ); update_user_meta( $uid, 'atlas_start', wp_date( 'Y-m-d', strtotime( '-20 days' ) ) ); update_user_meta( $uid, 'atlas_end', wp_date( 'Y-m-d', strtotime( '+70 days' ) ) );
	$log = array(); foreach ( array( array( -28, 86.4 ), array( -21, 85.6 ), array( -14, 84.9 ), array( -7, 84.1 ), array( 0, 83.5 ) ) as $e ) { $log[] = array( 'd' => wp_date( 'Y-m-d', strtotime( $e[0] . ' days' ) ), 'w' => $e[1], 'b' => 0 ); }
	update_user_meta( $uid, 'atlas_progress', $log );
}
// Yönetici düzeni
update_option( 'admin_email', 'admin@atlasspor.example' );
echo "SEED TAMAM: " . count( $pg ) . " sayfa, " . count( $T ) . " antrenör, " . count( $P ) . " program, " . count( $H ) . " salon\n";
