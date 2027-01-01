# `python/gerekce/` — gerekçelendirme betikleri

Bu klasördeki betikler **hiçbir sabit üretmez** ve sistemin çalışmasına hiç karışmaz. Tek
işleri, tezde geçecek **numaralı tabloları** üretmek.

`python/kalibrasyon/`'dan farkı tam olarak budur:

| | Ne üretir | Çıktısı nereye |
|---|---|---|
| `kalibrasyon/` | bir **sabit** | koda elle taşınır, sistemi **değiştirir** |
| **`gerekce/`** | numaralı **tablo** | tez metnine taşınır, koda **hiçbir şey** |

Ayrım kasıtlı: biri sistemi değiştirir, diğeri yalnızca **anlatır**. Bir gerekçelendirme
betiğini koşturmak hiçbir şeyi bozamaz; bir kalibrasyon betiğinin çıktısını koda taşımak
davranış değiştirir.

## Betikler

| Betik | Ne üretir | Hangi iddiayı taşır |
|---|---|---|
| `gun_ekseni.py` | Gün ekseni TABLO 1–4 | Gün kişiselleştirmesinin üst sınırı, sınav günü kirliliği, popülasyon sıralaması, bireysel/popülasyon payı |
| `saptanabilir_etki.py` | MDE TABLO 1–5 | Örneklem büyüklüğü savunması: eşlenmiş fark-içinde-fark tasarımında saptanabilir en küçük etki, r duyarlılık bandıyla |
| `sinav_oncesi_pencere.py` | Pencere TABLO 1–3 | Sınav öncesi faz 7 gün mü 14 gün mü: olaya hizalanmış blok karşılaştırması, hafta günü tuzağının kontrolü |
| `kisisel_gun_sayisi.py` | Kişisel gün TABLO 1–4 | `KISISEL_GUN_SAYISI`'nın 3/4 ayrımı gerekçeli mi: iki boyutlu (N × n) tarama, N'e özgü popülasyon tabanı |
| `ipf_sinav_gunu_elemesi.py` | İP-F TABLO 1–5 | Sınav günleri zamanlama modellerinden niçin ÇIKARILDI (dilim ekseni): düşen hacim, geceye kayıklık, popülasyon diliminin 10 saat kayması, sınav OLAYININ kirletici olmadığı, bedeli |
| `sinav_gunu_tetikleyici.py` | Sınav günü TABLO 1–3 | Sınav günleri `ogrenci_erisim_ozeti`'nde niçin ELENMİYOR: T3'teki bozulma (%14,2) ölçülü, ama eleme T1/T2'yi bozardı |
| `kohort_n_esik.py` | Kohort n TABLO 1 | T4 eşiği kohort medyanından TAHMİN edildiği için, küçük kohortta eşiğin ölçüm hatası ne kadar öğrenci hakkında farklı karar verdirir |

## Çalıştırma

```
docker compose exec python python gerekce/gun_ekseni.py --yil 2024 --donem 2
docker compose exec python python gerekce/kohort_n_esik.py          # parametresiz
docker compose exec python python gerekce/sinav_gunu_tetikleyici.py --yil 2024 --donem 2
docker compose exec python python gerekce/ipf_sinav_gunu_elemesi.py --yil 2024 --donem 2
```

**Önkoşullar:** `gun_ekseni.py` için `pipeline.TAKVIM_KAYITLARI`'nda o dönemin takvim kaydı
olmalı; TABLO 3 ve 4 `gun_tahmini_gecmisi`'nden okuduğu için `mesaj_zamanlamasi_gun_hibrit.py`
o dönem için koşmuş olmalı. `kohort_n_esik.py`'nin önkoşulu yok, yalnızca
`ogrenci_erisim_ozeti`'ni okur.

**NE ZAMAN KOŞULUR.** `kohort_n_esik.py`'nin girdisi dönem sonu anlık görüntüsü ve tohumu sabit
(20261209), yani bugün koşmak dünkü sayıları birebir tekrar üretir. Yeniden koşulması gereken
üç an var: (1) yeni dönem verisi geldiğinde, (2) `ogrenci.bolum_kodu` dolu bir veri kümesi
geldiğinde — T4 kohortu artık BÖLÜM olduğu için örnekleme bölüm İÇİ dağılımdan yapılmalı,
(3) minimum n kısıtı koymaya karar verilirse.

## Çıktılar

CSV'ler **`python/gerekce/raporlar/`** altına yazılır (2026-12-31, kullanıcı kararı), dosya adı
dönemi içerir. Dizin betiğin konumundan türetilir (`_ortak.rapor_dizini(__file__)`) ve
**gitignore'da değildir** — tezde geçecek tabloları taşıyor. Döküm: o klasörün `OKUBENI.md`'si.

`kohort_n_esik.py` **CSV yazmaz**, yalnızca ekrana basar.

## Bağımlılık

`_ortak.py` **`python/kalibrasyon/` altındadır** ve buradan import edilir — bağımlılık yönü
`gerekce → kalibrasyon`. Kopyalanmadı: iki yerde elle tutulan her şey bu projede sapmıştır
(CLAUDE.md: üç sapma, biri veri kaybı riskiydi).

## Niçin var — `/olcum` kuralı

> *"Tezde geçecek her sayı `python/` altında bir betikten, numaralı bir tablo olarak
> üretilmeli. Sohbette hesaplanıp dokümana yazılan sayı savunulamaz."*

Bu klasörün tek varlık sebebi o kural. Nitekim `gun_ekseni.py` yazılırken sohbette hesaplanmış
iki sayının yanlış olduğu ortaya çıktı (%26,6 → %27,2): sohbet koşumu farklı olay kümesi
kullanmıştı. Kuralın varlık sebebi tam olarak budur.

**`gun_ekseni.py`'nin çıktısı** `python/var/` altına CSV olarak yazılır, **gitignore'dadır** ve
dosya adı dönemi içerir (`gun_ekseni_2024_2.csv`) — aksi halde ikinci dönem koşumu ilkinin üstüne yazar ve
dönem karşılaştırması imkânsız hale gelir. `kohort_n_esik.py` CSV **yazmaz**, yalnızca ekrana
basar: çıktısı tek bir tablo ve dönemden bağımsız. `sinav_gunu_tetikleyici.py`
`sinav_gunu_tetikleyici_{yil}_{donem}.csv` yazar ve `pipeline.TAKVIM_KAYITLARI`'nda o dönemin
takvim kaydını (sınav tarihleri) ŞART koşar — yoksa açık hata verir, tahmin etmez.

## Yöntem

Her betiğin **istatistiksel yönteminin adı ve formülü** kendi docblock'undaki **YÖNTEMİN ADI**
bloğundadır; toplu döküm **`reports/method.md` §4.3**'tedir.

Bu klasördeki dördü de bir sabit ÜRETMEZ, dolayısıyla hiçbirinde **seçim ölçütü yoktur**:
`gun_ekseni` betimsel oran analizi (şans düzeyine göre) · `kohort_n_esik` Monte Carlo yeniden
örnekleme · `sinav_gunu_tetikleyici` ve `ipf_sinav_gunu_elemesi` karşı-olgusal yeniden koşum.
