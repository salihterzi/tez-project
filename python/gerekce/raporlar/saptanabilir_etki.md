# Saptanabilir en küçük etki (60 gönüllü, 1:3 eşleşme)

> **Bu dosya ELLE YAZILMADI.** `saptanabilir_etki.py` koşulduğunda ölçtüğü sayılardan üretilir;
> betik yeniden koşulunca bu metin de güncellenir. Elle düzenlenmemelidir —
> düzeltme gerekiyorsa betikteki paragraf şablonu düzeltilmelidir.
>
> Üretim tarihi: 2027-01-01 · Üretici: `saptanabilir_etki.py`

Çalışmanın istatistiksel gücü, saptanabilir en küçük etki (MDE) üzerinden değerlendirilmiştir. Hesap, eşlenmiş fark-içinde-fark tasarımı için α = 0,05 ve %80 güç varsayımıyla normal yaklaşım kullanılarak yapılmıştır. Eşleştirmenin sağladığı kazanç, aynı öğrencilerin iki ardışık aynı mevsim dönemindeki aktif gün oranları arasındaki korelasyon (r) üzerinden modellenmektedir.

**r BİR VARSAYIMDIR ve bu nedenle sonuç nokta değil ARALIK olarak raporlanmaktadır.** Değerin hesaplanması iki ön-döneme ihtiyaç duymakta; veritabanında bunlardan yalnızca biri bulunmaktadır. 60 gönüllü ve 1:3 eşleşme altında saptanabilir en küçük etki, r = 0,50 için 0,42, r = 0,65 için 0,35 ve r = 0,80 için 0,26 standart sapmadır.

**Tasarım tercihi bu varsayımdan bağımsızdır.** Eşlenmiş kohortun randomize iki kola göre daha küçük etkileri saptayabildiği sıralama, denenen tüm r değerlerinde değişmemektedir; dolayısıyla randomizasyon yerine eşleştirmeye dayanma kararı r'nin gerçek değerine bağlı değildir. Varsayıma bağlı olan yalnızca mutlak MDE düzeyidir.

Bu hesap **güce** ilişkindir, **yanlılığa** değil: gerçek r varsayılandan düşükse çalışma yanlış sonuç vermez, var olan bir etkiyi saptayamayacak kadar küçük kalır. Şubat–Haziran 2026 dönemi verisi sağlandığında r hesaplanacak ve tablolar `--r` parametresiyle yeniden üretilecektir.
