# Sınav öncesi faz penceresinin uzunluğu (2024/2)

> **Bu dosya ELLE YAZILMADI.** `sinav_oncesi_pencere.py` koşulduğunda ölçtüğü sayılardan üretilir;
> betik yeniden koşulunca bu metin de güncellenir. Elle düzenlenmemelidir —
> düzeltme gerekiyorsa betikteki paragraf şablonu düzeltilmelidir.
>
> Üretim tarihi: 2027-01-01 · Üretici: `sinav_oncesi_pencere.py`

Sınav öncesi fazın uzunluğu, etkinliğin sınav tarihine göre hizalanması yoluyla belirlenmiştir. 2024/2 döneminin erişim kayıtları (505.223 ayrı öğrenci-gün) her iki sınav tarihine ayrı ayrı hizalanmış ve yedişer günlük bloklara toplanmıştır. Blok uzunluğunun yedi gün seçilmesi zorunludur: her blokta haftanın her günü tam bir kez yer aldığından, haftanın gününe bağlı dalgalanma bloklar arasında sabit kalmakta ve ardışık blokların oranında sadeleşmektedir. Sınav günlerinin kendisi, bu günlerde yönlendirme mesajı gönderilmediği için bloklardan çıkarılmıştır.

Sınavdan önceki son hafta, kendisinden önceki haftanın ara sınavda 1,85, finalde 1,84 katı düzeyinde etkinlik taşımaktadır. İkinci hafta ise ara sınavda 2,28, finalde 1,36 kat artış göstermektedir. Bu oranlar, sınava uzak bloklarda ölçülen arka plan eğilimiyle karşılaştırılmıştır (ara sınav 0,87, final 1,29 kat); böylece dönem ilerledikçe görülen genel yükselişin etkisi denetlenmiştir. Ara sınav öncesinde ikinci haftanın artışı arka plan eğiliminin 2,61 katıdır ve eğilimle açıklanamamaktadır; final öncesinde ise bu oran 1,05 olup artış arka plan eğiliminden ayırt edilememektedir.

Bulgu, sınav hazırlığı davranışının sınavdan iki hafta önce başladığı yönündedir ve faz penceresi buna göre **14 gün** olarak tanımlanmıştır; bu değer sistemin `term_phases` tablosundaki üretim tanımıyla da örtüşmektedir. Bulgunun **ara sınava özgü olduğu açıkça belirtilmelidir**: final öncesinde ikinci haftanın yükselişi arka plan eğiliminden ayrılamamaktadır, dolayısıyla on dört günlük pencerenin ampirik dayanağı iki sınavdan yalnızca birinde güçlüdür. Ölçüm tek döneme ve iki sınav tarihine dayanmaktadır; yeni dönem verisi sağlandığında aynı yöntemle yinelenecektir.
