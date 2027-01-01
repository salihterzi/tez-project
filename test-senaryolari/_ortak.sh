# Senaryo betikleri için ortak yardımcılar (2026-12-28).
#
# SESSİZLİK TABANI: 2026-12-27'de eklenen küresel sessizlik kuralı
# ({@see App\Service\DailyTriggerEvaluator} SESSIZLIK_ESIGI_GUN), son DİNLEYEN gelen mesajdan
# 7 gün geçtiyse TÜM proaktif kanalları durduruyor. S3-S6 eşik mantığını sınıyor ve AÇIK bir
# yayın varsayıyor; hiçbiri `oturum_mesaji`'ne dokunmadığı için kural eklenince hepsi
# "tetiklenmedi" vermeye başladı (2026-12-28'de yaşandı — S4'ün üç satırı birden düştü).
#
# Bu yüzden her senaryo koşumundan önce, simüle edilen tarihin BİR GÜN ÖNCESİNE dinleyen bir
# gelen mesaj konuyor. Varsayım açık hâle geliyor: "bu senaryo yayın açıkken geçerlidir".
#
# Çağıran betik `$MY` (tek argümanlı SQL koşucusu) ve `$OG` (öğrenci no) tanımlamış olmalı.
sessizlik_tabani_kur() {
  _tarih="$1"
  ${MY} "DELETE FROM oturum_mesaji WHERE ogrenci_no=${OG:-2572} AND wamid LIKE 'senaryo.taban.%';
         INSERT INTO oturum_mesaji (ogrenci_no, yon, metin, wamid, olusturulan_at, yanit_tipi)
           VALUES (${OG:-2572},'gelen','[senaryo: sessizlik tabanı]','senaryo.taban.1',
                   DATE_SUB('${_tarih} 10:00:00', INTERVAL 1 DAY),'serbest_metin');"
}

sessizlik_tabani_sil() {
  ${MY} "DELETE FROM oturum_mesaji WHERE ogrenci_no=${OG:-2572} AND wamid LIKE 'senaryo.taban.%';"
}
