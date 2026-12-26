# Ölçüm raporları

`make olcum` her koşumda buraya `hafta-<NN>-<YYYYAAGG>.md` düşürür: dönem içi ölçüm
serilerinin (yük, yanıt oranı, destek talebi, doz değişimleri) numaralı tabloları.

**Bu dosyalar ÜRETİLİR, elle düzenlenmez.** Kaynak `python/olcum_raporu.py`; tablolar o
betiğin import ettiği dört ölçüm betiğinden gelir. Bir sayıyı düzeltmek gerekiyorsa betik
düzeltilir ve rapor yeniden üretilir — dosyayı elle değiştirmek `/olcum` kuralını ("tezdeki
her sayı bir betikten") sessizce bozar.

**İdempotent:** aynı hafta için ikinci koşum aynı dosyayı üretir. `git diff` boş değilse ya
veri ya betik değişmiştir; ikisi de bilinmesi gereken şey.

**Commit edilmeli.** Ham CSV'ler `python/var/olcum/` altında ve `.gitignore`'da (yeniden
üretilebilir); tez metnine girecek tablo buradaki Markdown'dır.

Koşum kaydı için: `make durum-kosum` (`kosum_gecmisi` tablosu, `olcum_*` iş adları).
