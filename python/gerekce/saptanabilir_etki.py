"""
Saptanabilir En Küçük Etki (MDE) ve Güç Karşılaştırması
=======================================================
`Degerlendirme_Tasarimi.docx` Bölüm 3.1 ve Ek A'nın sayılarını üretir.

BİRİNCİL ÇIKTI MDE'DİR (TABLO 1). Gerekçe: güç hesabı beklenen etki büyüklüğünü (d)
BİLMEYİ gerektirir, oysa d bu çalışmada varsayımdır (Ek A: "literatürden değil,
varsayım"). MDE aynı denklemi ters çözer — gücü %80'de sabitler ve d'yi çözer — böylece
varsayımı ortadan kaldırır ve tasarımın NE GÖREBİLDİĞİNİ söyler. Tezde savunulacak cümle
budur; güç tabloları (TABLO 2–4) etik kurul dosyası için tutulur.

İKİNCİL SORU (TABLO 2–4): randomize iki kol mu, eşlenmiş kohort mu? Randomize kol gücü
küçük gönüllü havuzunu İKİYE BÖLEREK arar; eşlenmiş kohort kesinliği kurumsal veride zaten
var olan büyük havuzdan çeker ve 60 gönüllünün tamamı müdahale grubunda kalır.

SONUÇ DEĞİŞKENİ (Bölüm 4.2): aktif_gün_oranı = (en az bir materyal erişimi olan ayrı gün
sayısı) / (dönemdeki gün sayısı). MDE bu ölçekte raporlanır; gün karşılığı yalnızca
sezgisel okuma içindir.

YÖNTEM
  Test: fark-içinde-fark — değişim skoru üzerinde iki grup karşılaştırması, z yaklaşımı.
  Değişim skorunun standart sapması sigma*sqrt(2*(1-r)) olduğundan, ham ölçekte d
  büyüklüğündeki etki değişim skorunda d/sqrt(2*(1-r))'ye karşılık gelir.
  MDE: d = (z_{1-alfa/2} + z_{guc}) * sqrt(1/n1 + 1/n2) * sqrt(2*(1-r)).

SINIRLARI — tez metnine yazılmalı:
  - DAĞILIM ÇARPIK. 2024 bahar verisinde aktif gün oranının ortalaması 0,069, standart
    sapması 0,091 — standart sapma ortalamadan büyük (çok sayıda sıfıra yakın öğrenci,
    az sayıda çok yüksek). Normal varsayımına dayanan d bu veride KABADIR; gerçek analizde
    oran ölçeği ya da logit dönüşüm kullanılacağı için rakam değişecektir. MDE bir büyüklük
    mertebesi olarak okunmalıdır.
  - z yaklaşımı; küçük örneklemde t dağılımı biraz daha muhafazakârdır.
  - Eşleştirmenin kazancı YALNIZCA r üzerinden modellenir; eşleştirme kalitesi
    (gözlenmeyen karıştırıcılar) güce değil YANLILIĞA etki eder ve burada yoktur.
  - Kümelenme (ders, program) yok sayılmıştır.
  - Hesap GÜÇ sorusunu yanıtlar, İÇ GEÇERLİK sorusunu değil: randomize bir kol daha düşük
    güçlü ama daha az yanlı olurdu. Seçilim yanlılığı Bölüm 11.2'de ayrıca raporlanır.

YÖNTEMİN ADI (tezde böyle anılacak)
-----------------------------------
**Saptanabilir en küçük etki (MDE) hesabı**, eşlenmiş fark-içinde-fark tasarımı için; normal
yaklaşımla, duyarlılık bandıyla birlikte (minimum detectable effect, paired difference-in-
differences, z-approximation).

    did_etkisi(d, r) = d / √(2·(1 − r))          eşleştirme kazancı YALNIZCA r üzerinden
    MDE(n₁, n₂, r)   = (z_{1−α/2} + z_{güç}) · √(1/n₁ + 1/n₂) · √(2·(1 − r))
    α = 0,05 · güç = 0,80 · r ∈ {0,50; 0,65; 0,80}

NE DEĞİL: hipotez testi değildir, veriden bir etki KESTİRMEZ. Veri toplanmadan ÖNCE "bu örneklem
bu etkiyi görebilir mi" sorusunu yanıtlar. Ayrıca **güce** etki eder, **yanlılığa** etmez: yanlış
bir r sonucu yanlış yapmaz, çalışmayı gereğinden KÜÇÜK yapar.

MÜDAHALEYE ETKİSİ YOK (2027-01-01'de doğrulandı): `r` ve `did_etkisi()` yalnızca bu betikte
geçiyor; hiçbir üretim kodu (PHP, cron betikleri, kuyruk, tetikleyiciler) okumuyor. Kime, ne
zaman, hangi metnin gideceği bu değerden bağımsızdır.

r HAKKINDA: r, aynı öğrencilerin iki ardışık AYNI MEVSİM dönemindeki aktif gün oranları
arasındaki korelasyondur. İki ön-dönem gerekir; biri veritabanında VAR (Şubat–Haziran 2025 =
`yil=2024, donem=2`), ikincisi (Şubat–Haziran 2026 = `yil=2025, donem=2`) kurumdan
istenecektir. O veri yüklendiğinde r hesaplanıp `--r` ile verilmeli ve tablolar yeniden
üretilmelidir; o zamana kadar varsayılan r = 0,65 bir VARSAYIMDIR (Ek A) ve TABLO 4
duyarlılığı gösterir.

DÖNEM ETİKETLEME TUZAĞI: `yil` akademik yılın BAŞLANGIÇ yılıdır — (2024, 2) satırları
Şubat–Haziran 2025'i taşır. Yeni dönem (2025, 2) olarak yüklenmelidir; aksi halde
"aynı mevsim dönemi" eşleştirmesi sessizce yanlış çalışır.

KULLANIM:
    docker compose exec python python saptanabilir_etki.py
    python saptanabilir_etki.py --std 0.0908        # veritabanı olmadan
    python saptanabilir_etki.py --gonullu 120 --r 0.5
"""

import argparse
import csv
import pathlib
import sys
from math import sqrt
from statistics import NormalDist

# KLASÖR VE ÇIKTI DÜZELTMESİ (2027-01-01). Betik `python/` kökündeyken
# `parent.parent` bir üst dizine FAZLA çıkıyordu: CSV konteynerin `/var/` yoluna, yani
# mount'un DIŞINA yazılıyordu ve konteyner yeniden oluşturulunca kayboluyordu. Bu, bu projede
# defalarca yaşanan "kaybolan çıktı" deseninin aynısıydı. Betik artık `python/gerekce/`
# altında (tezde geçecek numaralı tablo üretiyor, koda hiçbir sabit taşımıyor — Z11 kuralı)
# ve çıktısı `gerekce/raporlar/` altına gidiyor.
_KOK = pathlib.Path(__file__).resolve().parent.parent
sys.path.insert(0, str(_KOK / "kalibrasyon"))
sys.path.insert(0, str(_KOK))

import _ortak                                            # noqa: E402

PROJE_KOKU = _KOK.parent
N = NormalDist()

ALFA = 0.05
HEDEF_GUC = 0.80
ETKI_BUYUKLUKLERI = (0.30, 0.50)    # Ek A: 0,50 iyimser, 0,30 gerçekçi
R_DUYARLILIK = (0.50, 0.65, 0.80)   # Ek A varsayımı 0,65
DONEM_GUN = 98                      # 14 hafta
# Yürürlükteki eşleşme oranı (1:3) — `KARARLAR.md` 2026-11-xx: "Eşlenmiş kohort 1:3" seçildi,
# doygunluk 1:5'te ama kazanç 1:3'ten sonra ucuzluyor. Tez metni bu orandan üretiliyor; aşağıdaki
# tasarım listesinde de aynı sayı geçiyor (tek kaynak olmadığı için DEĞİŞİRSE İKİSİ DE değişmeli).
ESLESME_ORANI = 3
HAVUZ = 7288                        # 3. sınıf havuzu (Bölüm 3.1)


def did_etkisi(d, r):
    return d / sqrt(2 * (1 - r))


def guc(n1, n2, d_etkin):
    za = N.inv_cdf(1 - ALFA / 2)
    lam = d_etkin / sqrt(1 / n1 + 1 / n2)
    return 1 - N.cdf(za - lam) + N.cdf(-za - lam)


def mde(n1, n2, r, hedef=HEDEF_GUC):
    za, zb = N.inv_cdf(1 - ALFA / 2), N.inv_cdf(hedef)
    return (za + zb) * sqrt(1 / n1 + 1 / n2) * sqrt(2 * (1 - r))


def gereken_n(d_etkin, hedef=HEDEF_GUC):
    n = 2
    while guc(n, n, d_etkin) < hedef and n < 100000:
        n += 1
    return n


def _tablo_bas(basliklar, satirlar):
    g = [len(b) for b in basliklar]
    for s in satirlar:
        for i, h in enumerate(s):
            g[i] = max(g[i], len(str(h)))
    print("  ".join(b.ljust(g[i]) for i, b in enumerate(basliklar)))
    print("  ".join("-" * x for x in g))
    for s in satirlar:
        print("  ".join(str(h).ljust(g[i]) for i, h in enumerate(s)))


def _vir(x, basamak=2):
    return f"{x:.{basamak}f}".replace(".", ",")


def secenekler(gonullu):
    yari = gonullu // 2
    return [
        (f"Randomize iki kol ({yari} / {yari})", yari, yari),
        (f"Eşlenmiş kohort 1:1 ({gonullu} / {gonullu})", gonullu, gonullu),
        (f"Eşlenmiş kohort 1:3 ({gonullu} / {3*gonullu})", gonullu, 3 * gonullu),
        (f"Eşlenmiş kohort 1:5 ({gonullu} / {5*gonullu})", gonullu, 5 * gonullu),
    ]


def dagilimi_oku(std, ortalama):
    """Aktif gün oranının std/ortalamasını veritabanından okur; --std verilmişse atlar."""
    if std is not None:
        return std, ortalama, "parametre"
    try:
        from db import get_connection
        sorgu = """
            SELECT STDDEV_SAMP(oran) AS std, AVG(oran) AS ort, COUNT(*) AS n FROM (
              SELECT COUNT(DISTINCT DATE(islem_zamani)) /
                     (SELECT DATEDIFF(MAX(islem_zamani), MIN(islem_zamani)) + 1
                      FROM materyal_erisim_log WHERE yil=%s AND donem=%s) AS oran
              FROM materyal_erisim_log WHERE yil=%s AND donem=%s GROUP BY ogrenci_no) x
        """
        with get_connection() as conn, conn.cursor() as c:
            c.execute(sorgu, (2024, 2, 2024, 2))
            satir = c.fetchone()        # db.py DictCursor kullanır
        return (float(satir["std"]), float(satir["ort"]),
                f"2024 bahar, n={satir['n']:,}".replace(",", "."))
    except Exception as hata:
        print(f"UYARI: dağılım veritabanından okunamadı ({hata}); gün karşılığı basılmayacak.",
              file=sys.stderr)
        return None, None, None


def tablo_1_mde(gonullu, r, std, ortalama, kaynak):
    print("\n" + "=" * 78)
    print(f"TABLO 1 — Saptanabilir en küçük etki (güç %{HEDEF_GUC*100:.0f}, "
          f"alfa={_vir(ALFA)}, r={_vir(r)})")
    print("=" * 78)
    basliklar = ["tasarım", "d"]
    if std:
        basliklar += ["oran puanı", f"≈ gün / {DONEM_GUN}", "taban üstü artış"]
    satirlar = []
    for etiket, n1, n2 in secenekler(gonullu):
        d = mde(n1, n2, r)
        satir = [etiket, _vir(d)]
        if std:
            oran = d * std
            satir += [_vir(oran, 4), _vir(oran * DONEM_GUN, 1),
                      f"%{100*oran/ortalama:.0f}"]
        satirlar.append(satir)
    _tablo_bas(basliklar, satirlar)
    if std:
        print(f"\nDağılım kaynağı: {kaynak} — aktif gün oranı ort. {_vir(ortalama,4)}, "
              f"std {_vir(std,4)} (taban ≈ {_vir(ortalama*DONEM_GUN,1)} gün).")
        print("DİKKAT: std > ortalama, dağılım ağır çarpık. Normal varsayımına dayanan d bu")
        print("veride KABADIR; rakam büyüklük mertebesi olarak okunmalıdır (modül başlığı).")
    print("\nOkunuşu: bu tasarım, tablodaki değerden KÜÇÜK gerçek bir etkiyi büyük")
    print("olasılıkla saptayamaz. 'Etki yoktur' değil, 'bu eşiğin altı görünmez' denir.")
    return satirlar


def tablo_2_guc(gonullu, r):
    print("\n" + "=" * 78)
    print(f"TABLO 2 — Tasarım seçeneklerinin gücü (n={gonullu}, r={_vir(r)})")
    print("=" * 78)
    satirlar = [[etiket] + [f"%{100*guc(n1, n2, did_etkisi(d, r)):.0f}"
                            for d in ETKI_BUYUKLUKLERI]
                for etiket, n1, n2 in secenekler(gonullu)]
    _tablo_bas(["tasarım"] + [f"d={_vir(d)}" for d in ETKI_BUYUKLUKLERI], satirlar)
    return satirlar


def tablo_3_gereken(gonullu, r):
    print("\n" + "=" * 78)
    print(f"TABLO 3 — Randomize iki kolun %{HEDEF_GUC*100:.0f} güce ulaşması için gereken gönüllü")
    print("=" * 78)
    satirlar = []
    for d in ETKI_BUYUKLUKLERI:
        n = gereken_n(did_etkisi(d, r))
        satirlar.append([f"d={_vir(d)}", n, 2 * n, f"%{100*2*n/HAVUZ:.1f}".replace(".", ",")])
    _tablo_bas(["etki", "kol başına", "toplam gönüllü", f"havuzun ({HAVUZ}) payı"], satirlar)
    print(f"\nBeklenen katılım: {gonullu} gönüllü = %{100*gonullu/HAVUZ:.1f}".replace(".", ",") + ".")
    return satirlar


def tablo_4_duyarlilik(gonullu):
    print("\n" + "=" * 78)
    print("TABLO 4 — r varsayımına duyarlılık (saptanabilir en küçük etki, d)")
    print("=" * 78)
    satirlar = [[etiket] + [_vir(mde(n1, n2, r)) for r in R_DUYARLILIK]
                for etiket, n1, n2 in secenekler(gonullu)]
    _tablo_bas(["tasarım"] + [f"r={_vir(r)}" for r in R_DUYARLILIK], satirlar)
    print("\nSıralama r'nin her değerinde aynı: eşlenmiş kohort randomize koldan daha küçük")
    print("etkileri saptayabilir. Sonuç r varsayımına bağlı DEĞİLDİR.")
    return satirlar


def tablo_5_dal_esigi(r, std, ortalama, oran=3):
    """Gönüllü sayısına göre MDE — dal kuralının eşiğini seçmek için (bkz. No 20).

    Örneklem havuzu kararı (YBS / kurum geneli) katılımcı sayısına göre verilecekse,
    eşik ÖNCEDEN sayıyla tanımlanmalıdır; Bölüm 1'in birinci ilkesi katılımcı sayısına
    göre dal seçmeyi meşru sayar, SONUÇ verisine göre seçmeyi saymaz.
    """
    print("\n" + "=" * 78)
    print(f"TABLO 5 — Gönüllü sayısına göre saptanabilir etki (1:{oran} eşleşme, "
          f"r={_vir(r)})")
    print("=" * 78)
    basliklar = ["gönüllü", "MDE (d)"] + (
        [f"≈ gün / {DONEM_GUN}", "taban üstü artış"] if std else [])
    satirlar = []
    for n in (20, 30, 40, 50, 60, 80, 100, 120, 150, 200):
        d = mde(n, oran * n, r)
        satir = [n, _vir(d)]
        if std:
            satir += [_vir(d * std * DONEM_GUN, 1), f"%{100*d*std/ortalama:.0f}"]
        satirlar.append(satir)
    _tablo_bas(basliklar, satirlar)
    print("\nKazanç doğrusal DEĞİLDİR: 60'tan 120'ye çıkmak MDE'yi yalnızca 0,35'ten")
    print("0,25'e indirir, 60'tan 30'a düşmek ise 0,49'a çıkarır. Eşik seçilirken")
    print("MDE'nin taban katılım düzeyine oranı okunmalıdır.")
    return satirlar


def main(gonullu=60, r=0.65, std=None, ortalama=None, csv_yolu=None):
    if not 0 <= r < 1:
        print("r 0 ile 1 arasında olmalı.", file=sys.stderr)
        return 1
    std, ortalama, kaynak = dagilimi_oku(std, ortalama)

    t1 = tablo_1_mde(gonullu, r, std, ortalama, kaynak)
    t2 = tablo_2_guc(gonullu, r)
    t3 = tablo_3_gereken(gonullu, r)
    t4 = tablo_4_duyarlilik(gonullu)
    t5 = tablo_5_dal_esigi(r, std, ortalama)

    hedef = pathlib.Path(csv_yolu) if csv_yolu \
        else _ortak.rapor_dizini(__file__) / "saptanabilir_etki.csv"
    hedef.parent.mkdir(parents=True, exist_ok=True)
    with hedef.open("w", encoding="utf-8", newline="") as f:
        y = csv.writer(f)
        y.writerow(["tablo", "satir", "sutun", "deger"])
        sutunlar = {
            "TABLO 1": ["d", "oran_puani", "gun", "taban_ustu_artis"][:len(t1[0]) - 1],
            "TABLO 2": [f"d={d}" for d in ETKI_BUYUKLUKLERI],
            "TABLO 3": ["kol_basina", "toplam", "havuz_payi"],
            "TABLO 4": [f"r={r}" for r in R_DUYARLILIK],
            "TABLO 5": ["mde_d", "gun", "taban_ustu_artis"][:len(t5[0]) - 1],
        }
        for ad, tablo in (("TABLO 1", t1), ("TABLO 2", t2), ("TABLO 3", t3), ("TABLO 4", t4), ("TABLO 5", t5)):
            for satir in tablo:
                for i, s in enumerate(sutunlar[ad]):
                    y.writerow([ad, satir[0], s, satir[i + 1]])
    # ---------------- TEZ METNİ ----------------
    # BANT RAPORLANIYOR, NOKTA DEĞİL (2027-01-01, kullanıcı kararı / `degisken_kararlari.md`
    # md. 15): r bir VARSAYIM olduğu için tek bir MDE sayısı da varsayım olur. Tasarım
    # sıralaması r'den bağımsız olduğundan bant, iddiayı zayıflatmadan dürüst kılıyor.
    bant = [mde(gonullu, ESLESME_ORANI * gonullu, rr) for rr in R_DUYARLILIK]
    _ortak.tez_metni_yaz(
        __file__, "saptanabilir_etki",
        f"Saptanabilir en küçük etki ({gonullu} gönüllü, 1:{ESLESME_ORANI} eşleşme)",
        [
            f"Çalışmanın istatistiksel gücü, saptanabilir en küçük etki (MDE) üzerinden "
            f"değerlendirilmiştir. Hesap, eşlenmiş fark-içinde-fark tasarımı için "
            f"α = {_vir(ALFA, 2)} ve %{HEDEF_GUC*100:.0f} güç varsayımıyla normal yaklaşım "
            f"kullanılarak "
            f"yapılmıştır. Eşleştirmenin sağladığı kazanç, aynı öğrencilerin iki ardışık aynı "
            f"mevsim dönemindeki aktif gün oranları arasındaki korelasyon (r) üzerinden "
            f"modellenmektedir.",

            f"**r BİR VARSAYIMDIR ve bu nedenle sonuç nokta değil ARALIK olarak "
            f"raporlanmaktadır.** Değerin hesaplanması iki ön-döneme ihtiyaç duymakta; "
            f"veritabanında bunlardan yalnızca biri bulunmaktadır. {gonullu} gönüllü ve "
            f"1:{ESLESME_ORANI} eşleşme altında saptanabilir en küçük etki, "
            f"r = {_vir(R_DUYARLILIK[0])} için {_vir(bant[0])}, "
            f"r = {_vir(R_DUYARLILIK[1])} için {_vir(bant[1])} ve "
            f"r = {_vir(R_DUYARLILIK[-1])} için {_vir(bant[-1])} standart sapmadır.",

            f"**Tasarım tercihi bu varsayımdan bağımsızdır.** Eşlenmiş kohortun randomize iki "
            f"kola göre daha küçük etkileri saptayabildiği sıralama, denenen tüm r "
            f"değerlerinde değişmemektedir; dolayısıyla randomizasyon yerine eşleştirmeye "
            f"dayanma kararı r'nin gerçek değerine bağlı değildir. Varsayıma bağlı olan "
            f"yalnızca mutlak MDE düzeyidir.",

            f"Bu hesap **güce** ilişkindir, **yanlılığa** değil: gerçek r varsayılandan düşükse "
            f"çalışma yanlış sonuç vermez, var olan bir etkiyi saptayamayacak kadar küçük "
            f"kalır. Şubat–Haziran 2026 dönemi verisi sağlandığında r hesaplanacak ve tablolar "
            f"`--r` parametresiyle yeniden üretilecektir.",
        ])

    print(f"\nCSV yazıldı: {hedef}")
    return 0


if __name__ == "__main__":
    ap = argparse.ArgumentParser(
        description="Saptanabilir en küçük etki (MDE) ve güç karşılaştırması.")
    ap.add_argument("--gonullu", type=int, default=60)
    ap.add_argument("--r", type=float, default=0.65)
    ap.add_argument("--std", type=float, default=None,
                    help="aktif gün oranının std sapması (verilmezse veritabanından okunur)")
    ap.add_argument("--ortalama", type=float, default=None)
    ap.add_argument("--csv", dest="csv_yolu", default=None)
    a = ap.parse_args()
    sys.exit(main(gonullu=a.gonullu, r=a.r, std=a.std, ortalama=a.ortalama,
                  csv_yolu=a.csv_yolu))
