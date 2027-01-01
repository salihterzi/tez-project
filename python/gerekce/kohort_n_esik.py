"""Karşılaştırma kohortu için minimum öğrenci sayısı — GEREKÇELENDİRME betiği (TABLO 1).

KLASÖR: `python/gerekce/` (2026-12-31'de `kalibrasyon/`'dan taşındı). NİÇİN: bu betik koda
taşınan bir SABİT ÜRETMİYOR — bir n → karar uyuşmazlığı EĞRİSİ üretiyor ve ondan bir
`KOHORT_MIN_N` çıkarılmadı (kısıt bilerek konmadı, bkz. `reports/method.md` §7.10). Z11
kuralına göre sabit üretmeyen betik `gerekce/` altındadır. `kalibrasyon/OKUBENI.md` bir süre
bu betiğin "T4 kohort eşiğini" ürettiğini yazıyordu — YANLIŞTI: eşiği belirleyen
`T4_KOHORT_ORANI`, kayıp `t4_kohort_orani.py`'den gelir (`method.md` §7.2).

SORU: T4 tetikleyicisi "kümülatif erişim < kohort medyanı × T4_KOHORT_ORANI" kuralıyla
çalışıyor (bkz. `App\\Service\\DailyTriggerEvaluator`; oran **0,50**, 2026-12-29'da 0,70'ten
düşürüldü). Kohort n kişiden oluşuyorsa, bu n kaç olmalı ki (a) medyan örneklem gürültüsünden
ötürü savrulmasın, (b) bir öğrenci hakkındaki T4 kararı "kohort kim denk geldi"ye bağlı olmasın?

KOHORT = ÖĞRENCİNİN KENDİ BÖLÜMÜ (2026-12-31, kullanıcı kararı). Bu soru tam da o yüzden
canlı: havuzun tamamı tek kohortken (öncesi) n = 53.431 idi ve savrulma yok sayılabilirdi.

YÖNTEM: parametrik varsayım YOK. Gerçek dağılımdan (ogrenci_erisim_ozeti'ndeki
donem_kumulatif_erisim_sayisi, 53k öğrenci) n kişilik örneklemler çekilir (yerine koymadan,
gerçek bir kohort seçimi gibi) ve her örneklem için:

  * medyan ve ondan türeyen T4 eşiği (medyan × T4_KOHORT_ORANI),
  * KARAR UYUŞMAZLIĞI: tam popülasyon eşiğine göre verdiği karar kaç öğrenci için
    değişiyor. Eşik skaler olduğu için iki karar kümesi iç içe geçmiş aralıklardır;
    uyuşmazlık tam olarak iki eşik arasında kalan öğrenci oranıdır (sıralı diziyle
    `searchsorted`, yaklaşım değil tam hesap),
  * DEJENERE MEDYAN RİSKİ: `medyan × T4_KOHORT_ORANI <= 1` olduğunda T4'ün ön koşulu
    ({@see DailyTriggerEvaluator::T4_MIN_ANLAMLI_ESIK}) sağlanmaz ve tetikleyici TAMAMEN
    devre dışı kalır.

    BU RİSK BU VERİDE DOĞRULANMADI (2026-12-31): aday n'lerin hiçbirinde dejenere medyan
    çıkmıyor (sütun baştan sona %0,0) — havuz medyanı 29 ve n = 20'de bile 2,5. yüzdebirlik
    8. Betiğin önceki hâli "küçük kohortlarda sıfır yığını bunu gerçekten üretiyor" diyordu;
    ifade bu çıktıyla desteklenmediği için kaldırıldı. Dejenere medyan gerçek bir risk olarak
    ZAMAN ekseninde duruyor (dönem başında kümülatif medyan 0'dır; 4. ve 8. hafta kontrol
    noktaları bu yüzden sessiz), örneklem hacmi ekseninde değil. Bu betik dönem SONU anlık
    görüntüsünü örnekliyor: `ogrenci_erisim_ozeti`'nde `student_id` birincil anahtar, yani
    öğrenci başına tek satır ve `donem_kumulatif_erisim_sayisi` o ana kadarki toplam.

YÖNTEMİN ADI (tezde böyle anılacak)
-----------------------------------
**Monte Carlo yeniden örnekleme ile medyanın örnekleme dağılımı + karar uyuşmazlığı.**
Parametrik varsayım YOK: örneklem gerçek dağılımdan, YERİNE KOYMADAN çekilir (gerçek bir
kohort seçimi böyle olur).

    m_r(n)            = medyan( n kişilik r. örneklem ),  r = 1..R,  R = TEKRAR = 4000
    eşik_r(n)         = m_r(n) · T4_KOHORT_ORANI
    DK(n)             = sd(m(n)) / ort(m(n))                   (değişim katsayısı)
    uyuşmazlık_r(n)   = | #{x < eşik_r(n)} − #{x < eşik_pop} | / N
    dejenere(n)       = (1/R) Σ_r 1[ eşik_r(n) <= T4_MIN_ANLAMLI_ESIK ]

`#{x < e}` sıralı dizide `searchsorted` ile **tam** hesaplanır, yaklaşım değil: eşik skaler
olduğu için iki karar kümesi iç içe aralıklardır ve uyuşmazlık tam olarak iki eşik arasında
kalan öğrenci sayısıdır. Tohum sabit (20261209), sonuç yeniden üretilebilir.

SEÇİM ÖLÇÜTÜ YOK — kısıt bilerek konmadı (`method.md` §7.10). Betik bir eğri üretir, bir
sabit değil.

NE DEĞİL: güven aralığı ya da hipotez testi değildir. %2,5–%97,5 yüzdebirlikleri medyanın
örnekleme dağılımının **yayılımını** gösterir; bir parametre hakkında çıkarım yapmaz.

SINIRLILIK — HAVUZ DAĞILIMI VEKİLDİR (2026-12-31'de DÜZELTİLDİ). Önceki hâli "`ogrenci`
tablosunda bölüm/program kolonu YOK" diyordu; bu YANLIŞ: `bolum_kodu` ve `bolum_adi` kolonları
VAR (`bolum_kodu` indeksli). Gerçek sınırlılık doluluk: 53.431 satırın **53.331'inde boş**,
çünkü tarihsel erişim havuzu anonim geldi; dolu olan 100 satır anket/pilot kayıtlarıdır ve
bölüm başına 12-25 kişi düşüyor. Bu yüzden bölüm İÇİ dağılım ölçülemiyor ve havuz dağılımı
vekil olarak kullanılıyor. Bölüm içi dağılım daha homojen olacağından gerçek savrulma buradaki
sayılardan bir miktar KÜÇÜK olabilir. Bölüm bilgisi dolu bir dönem verisi gelince bu betik
bölüm bazında yeniden koşulmalı.

Çalıştırma:
    docker compose exec python python gerekce/kohort_n_esik.py
"""

import numpy as np

# KLASÖR İKİ KEZ DEĞİŞTİ (2026-12-31): `python/` kökü → `kalibrasyon/` → `gerekce/`.
# `from db import ...` `python/` kökünü gerektirdiği için yol burada açıkça kuruluyor —
# `_ortak.py`'nin yaptığının aynısı, ama bu betik onu kullanmıyor (kendi bağımlılıkları
# farklı). Derinlik iki taşımada da aynı kaldığı için `parent.parent` değişmedi.
import pathlib
import sys

PYTHON_KOKU = pathlib.Path(__file__).resolve().parent.parent
if str(PYTHON_KOKU) not in sys.path:
    sys.path.insert(0, str(PYTHON_KOKU))

from db import get_connection

# DailyTriggerEvaluator'daki sabitlerin aynısı -- elle kopyalanmış değerler kaynağından
# sapmasın diye tek yerde ve yorumda nereden geldiği yazılı.
T4_KOHORT_ORANI = 0.50          # DailyTriggerEvaluator::T4_KOHORT_ORANI (2026-12-29: 0,70 -> 0,50)
T4_MIN_ANLAMLI_ESIK = 1.0       # DailyTriggerEvaluator::T4_MIN_ANLAMLI_ESIK

# Kullanıcının gerçek senaryosu (5 bölüm, 200 öğrenci) + referans için daha büyük n'ler.
ADAY_N = [20, 30, 36, 50, 64, 100, 200, 500, 1000, 5000]
TEKRAR = 4000
TOHUM = 20261209                # sabit tohum: sonuç yeniden üretilebilir olmalı


def kumulatif_degerleri_oku():
    with get_connection() as conn, conn.cursor() as c:
        c.execute("SELECT donem_kumulatif_erisim_sayisi AS k FROM ogrenci_erisim_ozeti")
        return np.array([int(r["k"]) for r in c.fetchall()], dtype=np.int64)


def main():
    degerler = kumulatif_degerleri_oku()
    n_toplam = len(degerler)
    sirali = np.sort(degerler)

    medyan_pop = float(np.median(degerler))
    esik_pop = medyan_pop * T4_KOHORT_ORANI
    # Tam popülasyon eşiğine göre "geride" sayılan öğrenci sayısı.
    altta_pop = int(np.searchsorted(sirali, esik_pop, side="left"))

    print(f"Popülasyon: {n_toplam} öğrenci · medyan = {medyan_pop:.1f} · "
          f"T4 eşiği (medyan×{T4_KOHORT_ORANI}) = {esik_pop:.2f} · "
          f"eşiğin altında = {altta_pop} öğrenci (%{100 * altta_pop / n_toplam:.1f})")
    print(f"Sıfır erişimli öğrenci: {int((degerler == 0).sum())} "
          f"(%{100 * (degerler == 0).mean():.1f})")
    print(f"\nTekrar = {TEKRAR} · tohum = {TOHUM}")
    print("\n" + "=" * 78)
    print("TABLO 1 — Kohort büyüklüğü ile T4 eşiğinin ölçüm hatası")
    print("=" * 78 + "\n")

    rng = np.random.default_rng(TOHUM)

    basliklar = ["n", "medyan %2,5", "medyan %50", "medyan %97,5", "medyan DK",
                 "karar uyuşmazlığı ort.", "uyuşmazlık %95 üst", "T4 devre dışı"]
    print("| " + " | ".join(basliklar) + " |")
    print("|" + "|".join(["---"] * len(basliklar)) + "|")

    for n in ADAY_N:
        if n > n_toplam:
            continue

        # Yerine koymadan örnekleme: gerçek bir kohort seçimi böyle olur.
        ornekler = np.array([
            rng.choice(degerler, size=n, replace=False) for _ in range(TEKRAR)
        ])
        medyanlar = np.median(ornekler, axis=1)
        esikler = medyanlar * T4_KOHORT_ORANI

        # Her örneklem eşiğinin altında kalan öğrenci sayısı (tam hesap, sıralı dizi).
        altta = np.searchsorted(sirali, esikler, side="left")
        uyusmazlik = np.abs(altta - altta_pop) / n_toplam

        dejenere = float((esikler <= T4_MIN_ANLAMLI_ESIK).mean())

        dk = float(medyanlar.std() / medyanlar.mean()) if medyanlar.mean() else float("nan")

        print("| {:d} | {:.0f} | {:.0f} | {:.0f} | %{:.1f} | %{:.2f} | %{:.2f} | %{:.1f} |".format(
            n,
            float(np.percentile(medyanlar, 2.5)),
            float(np.percentile(medyanlar, 50)),
            float(np.percentile(medyanlar, 97.5)),
            100 * dk,
            100 * uyusmazlik.mean(),
            100 * float(np.percentile(uyusmazlik, 95)),
            100 * dejenere,
        ))

    print("\nOkuma: 'karar uyuşmazlığı', n kişilik kohortun ürettiği eşikle tam popülasyon")
    print(f"eşiğinin FARKLI karar verdiği öğrenci oranı. 'T4 devre dışı', "
          f"medyan×{T4_KOHORT_ORANI} <= {T4_MIN_ANLAMLI_ESIK:.0f}")
    print("çıkıp tetikleyicinin hiç çalışmadığı örneklem oranı.")


if __name__ == "__main__":
    main()
