# Kişiselleştirilen gün sayısının belirlenmesi (2024/2, 14 günlük sınav öncesi pencere)

> **Bu dosya ELLE YAZILMADI.** `kisisel_gun_sayisi.py` koşulduğunda ölçtüğü sayılardan üretilir;
> betik yeniden koşulunca bu metin de güncellenir. Elle düzenlenmemelidir —
> düzeltme gerekiyorsa betikteki paragraf şablonu düzeltilmelidir.
>
> Üretim tarihi: 2027-01-01 · Üretici: `kisisel_gun_sayisi.py`

Öğrencinin kendi erişim geçmişinden sıralanacak gün sayısı (`KISISEL_GUN_SAYISI`), iki boyutlu ampirik alt-örnekleme ile belirlenmiştir. Veri bakımından zengin öğrencilerin (30 ve üzeri gözlem) tüm verisinden çıkan en sık N gün "gerçek" sıralama kabul edilmiş; ardından her (N, n) çifti için bu öğrencilerin gözlemlerinden yerine koymadan n tanesi çekilerek (60 yineleme, sabit tohum) elde edilen sıralamanın gerçek sıralamayla örtüşme oranı hesaplanmıştır. Ölçüt, sabit bir örtüşme hedefi değil, **her N için ayrı hesaplanan popülasyon taban çizgisidir**: örtüşme oranı kesişimin N'ye bölünmesiyle tanımlandığından N büyüdükçe örtüşme kendiliğinden kolaylaşmakta ve taban çizgisi de yükselmektedir (normal haftada %38,8 düzeyinden %68,7 düzeyine). Sabit bir eşik, farklı N değerlerini karşılaştırılamaz kılacağından kullanılmamıştır.

Sınav öncesi faz penceresi 14 gün alınarak (`gerekce/sinav_oncesi_pencere.py` bulgusu ve sistemin üretim tanımıyla uyumlu biçimde) yapılan tarama, üretimde kullanılan gözlem eşiğinde (n = 10) bireysel verinin popülasyon taban çizgisini 4 değerine kadar aştığını göstermektedir. Üç fazın üçünde de bu sınır aynı çıkmış, dolayısıyla **fazlara göre ayrı değer kullanılmasını destekleyen bir bulgu elde edilmemiştir**. Normal hafta için üretimde kullanılan üç günlük sınırın, ölçülen sınırın altında kaldığı; sınav öncesi fazlarda kullanılan dört günlük sınırın ise doğrulandığı görülmektedir.

Bir sonraki basamağın (N = 5) taban çizgisini aşabilmesi için gereken asgari gözlem sayısı fazlara göre değişmektedir: ara_sinav_oncesi için n = 12 · final_oncesi için n = 12 · normal_hafta için n = 20. Sınav öncesi fazlarda bu eşik, normal haftadakinden düşüktür; çünkü ilgili pencerede etkinlik daha dar bir gün kümesine toplanmaktadır. Bu nedenle kişiselleştirilen gün sayısı ile bireysel sıralamanın gerektirdiği asgari gözlem sayısı **bağımsız olarak seçilememekte**, birlikte belirlenmektedir; asgari gözlem eşiği yükseltilirse kişiselleştirilebilecek gün sayısı da artmaktadır.

Ölçümün iki sınırlılığı belirtilmelidir. Birincisi, bulgular tek bir döneme (2024/2) dayanmaktadır. İkincisi, "gerçek" sıralama öğrencinin kendi verisinin tamamından türetildiğinden ölçüm kendi kaynağını kestirmekte ve bireysel tarafa yapısal bir üstünlük sağlamaktadır; bu, ölçülen sınırı olduğundan geniş gösterme yönünde bir yanlılıktır.
