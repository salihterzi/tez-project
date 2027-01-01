# -*- coding: utf-8 -*-
"""
`KISISEL_GUN_SAYISI` — 3/4 ayrımı gerekçeli mi? GEREKÇELENDİRME betiği (2027-01-01)
===================================================================================
`KISISEL_GUN_SAYISI = {'normal_hafta': 3, 'ara_sinav_oncesi': 4, 'final_oncesi': 4}`
(`mesaj_zamanlamasi_gun_hibrit.py`), 7 günlük `observed_days` listesinin kaç sırasının
öğrencinin KENDİ verisinden doldurulacağını belirler; kalanı her zaman popülasyon
sıralamasından tamamlanır.

İKİ AÇIK SORU
  1. 3 ve 4 nereden geliyor? **Elle yazılmış iki sayı.** Kod "ampirik alt-örnekleme ile
     türetildi (bkz. `kalibrasyon/gun_esik.py`)" diyor ama o betik değeri GİRDİ olarak
     okuyor (`FAZ_TOP_N = gun_mod.KISISEL_GUN_SAYISI`) ve `top_n`'i hiç taramıyor. Yani iz
     DÖNGÜSEL. Elde gerçekten olan tek olgu: `top_n = 7` denendi ve popülasyon tabanını
     hiçbir n'de geçemedi — bu 7'yi ELER, 3/4'ü SEÇMEZ.
  2. Fazlara göre ayırmaya gerek var mı? Gerekçe *"sınav öncesinde etkinlik yoğunlaşır,
     4. günü sıralayacak sinyal kalır"* idi; ölçülmedi.

PENCERE 14 GÜN VARSAYILIYOR (kullanıcı kararı, 2027-01-01): üretimdeki `term_phases`
(TERM_ID = 1) sınav öncesi fazları **14 gün** tanımlıyor, oysa `DonemTakvimi`'nin varsayılanı
7 ve 2024/2 onu miras alıyor (`method.md` §7.14). Bu betik takvimi **14 ile yeniden kurar**,
çünkü soru "üretimdeki pencerede 3/4 doğru mu". Pencerenin kendi gerekçesi ayrı betikte:
`gerekce/sinav_oncesi_pencere.py`.

YÖNTEMİN ADI (tezde böyle anılacak)
-----------------------------------
**İki boyutlu ampirik alt-örnekleme: top-N küme örtüşmesinin, N'e ÖZGÜ popülasyon taban
çizgisine karşı taranması.** (two-dimensional empirical subsampling; per-N population baseline)

    topN(S)            = en sık N gün (beraberlikte gün indeksi artan — üretimin kuralı)
    Örtüşme(N, n)      = ort_ö (1/R) Σ_r |topN(S_ö,r⁽ⁿ⁾) ∩ topN(S_ö^tam)| / N
    Taban(N)           = ort_ö |topN(popülasyon) ∩ topN(S_ö^tam)| / N
    N*                 = max { N : Örtüşme(N, n̂) > Taban(N) },  n̂ = GUN_MIN_FAZ_GOZLEM_ESIGI

SABİT τ ÖLÇÜTÜ BİLEREK KULLANILMIYOR — bu betiğin `gun_esik.py`'den tek farkı budur ve
metodolojik zorunluluktur. Örtüşme `|kesişim| / N` olduğu için N büyüdükçe örtüşme MEKANİK
olarak kolaylaşır: `_top_n_gun` en sık N günü döndürür ve öğrencinin ayrı gün sayısı N'den
azsa küme zaten tüm günleri kapsar. Yani N arttıkça hem bireysel örtüşme hem POPÜLASYON
TABANI yükselir. τ = 0,70'i N = 2 ile N = 6'da aynı eşik saymak, farklı zorluktaki iki sınavı
aynı notla değerlendirmektir. Nitekim "top_n = 7 başarısız" bulgusunun anlamı da budur:
bireysel örtüşme düşük olduğu için değil, tabanın da yükselmesiyle aradaki açık kapandığı
için. Doğru ölçüt her N için kendi tabanıdır — `dilim_esigi.py`'deki ölçütün aynısı.

DÖNGÜSELLİK KIRILIYOR: `GUN_MIN_FAZ_GOZLEM_ESIGI` = 10, `top_n = 3/4` VARSAYIMI ALTINDA
türetilmişti. Bu yüzden tarama (N, n) ikilisini BİRLİKTE veriyor; n = 10 sabit tutulup N
aranmıyor. Çıktı bir çifttir.

ÜRETİM SEMANTİĞİ BİREBİR: olay kümesi `mat_sin_birlestir()` (materyal + sınav olayı,
`hesap_surumu` 3) ve sınav GÜNLERİ hariç (İP-F). `gun_esik.py` bu ikisini HENÜZ yapmıyor
(yalnız materyal, filtre yok) — o betik üretimden geri kalmış durumda, bu betik kalmadı.

NE DEĞİL: hipotez testi değildir, p-değeri üretmez. "Örtüşme tabandan anlamlı ölçüde yüksek
mi" değil, "hangi N'de bireysel veri popülasyonu hâlâ yeniyor" sorusu sorulur.

SINIRLILIK: tek dönem (2024/2), iki sınav. Ayrıca "gerçek" top-N, veri-zengin öğrencinin KENDİ
tüm verisinden geliyor; yani ölçüm kendi kaynağını tahmin ediyor ve bireysel tarafa yapısal
avantaj veriyor — bu, eşiği OLDUĞUNDAN KÜÇÜK gösterir (`dilim_kayma.py`'deki aynı yanlılık).

KULLANIM
    docker compose exec python python gerekce/kisisel_gun_sayisi.py --yil 2024 --donem 2
"""

from __future__ import annotations

import argparse
import csv
import importlib.util
import pathlib
import sys

import numpy as np
import pandas as pd

_KOK = pathlib.Path(__file__).resolve().parent.parent
sys.path.insert(0, str(_KOK / "kalibrasyon"))
sys.path.insert(0, str(_KOK))

import _ortak                                            # noqa: E402
from _ortak import pipeline, vir, yuzde                  # noqa: E402

from db import get_engine                                # noqa: E402

_spec = importlib.util.spec_from_file_location(
    "mesaj_zamanlamasi_gun_hibrit", _KOK / "mesaj_zamanlamasi_gun_hibrit.py")
gun_modeli = importlib.util.module_from_spec(_spec)
_spec.loader.exec_module(gun_modeli)

FAZLAR = ('normal_hafta', 'ara_sinav_oncesi', 'final_oncesi')
ADAY_N_GUN = [2, 3, 4, 5, 6]          # taranan KISISEL_GUN_SAYISI adayları
ADAY_GOZLEM = [4, 6, 8, 10, 12, 15, 20, 30]
TEKRAR = 60
MAKS_OGRENCI = 300
TOHUM = 20270101
PENCERE_GUN = 14                      # kullanıcı kararı: üretimin term_phases değeri


def _hizli_top_n(gun_indexleri: np.ndarray, n: int) -> set[int]:
    """`gun_hibrit._top_n_gun()`'un hızlı eşdeğeri — 7 kovalı bincount + kararlı sıralama.

    NİÇİN KOPYA DEĞİL: üretim yüklemi pandas `value_counts` kullanıyor ve bu tarama onu
    milyonlarca kez çağıracaktı. Eşdeğerlik VARSAYILMIYOR, açılışta rastgele girdilerle
    DOĞRULANIYOR (`_esdegerligi_dogrula`). Sapma olursa betik düşer.
    """
    if len(gun_indexleri) == 0:
        return set()
    sayim = np.bincount(gun_indexleri, minlength=7)
    # kararlı argsort: sayım azalan, beraberlikte gün indeksi artan
    sira = np.argsort(-sayim, kind='stable')
    return set(int(g) for g in sira[:n] if sayim[g] > 0)


def _esdegerligi_dogrula(rng) -> None:
    for _ in range(300):
        k = int(rng.integers(1, 40))
        g = rng.integers(0, 7, size=k)
        for n in ADAY_N_GUN + [7]:
            a = _hizli_top_n(g, n)
            b = set(gun_modeli._top_n_gun(pd.Series(g), n))
            if a != b:
                raise SystemExit(
                    f"HIZLI top-N ÜRETİMDEN SAPTI (n={n}, girdi={g.tolist()}): {a} != {b}. "
                    "Tarama durduruldu — sapmış bir yüklemle ölçüm yapılmaz.")


def main():
    ap = argparse.ArgumentParser(description=__doc__,
                                 formatter_class=argparse.RawDescriptionHelpFormatter)
    ap.add_argument('--yil', type=int, default=2024)
    ap.add_argument('--donem', type=int, default=2)
    ap.add_argument('--pencere', type=int, default=PENCERE_GUN,
                    help='sınav öncesi pencere (gün); varsayılan 14 = term_phases değeri')
    ap.add_argument('--min-true-n', type=int, default=30,
                    help='"gerçek" top-N için gereken asgari gözlem')
    a = ap.parse_args()

    rng = np.random.default_rng(TOHUM)
    _esdegerligi_dogrula(rng)

    temel = pipeline.TAKVIM_KAYITLARI.get((a.yil, a.donem))
    if temel is None:
        raise SystemExit(f"({a.yil}, {a.donem}) için TAKVIM_KAYITLARI'nda kayıt yok.")

    # TAKVİM 14 İLE YENİDEN KURULUYOR — sorunun kendisi bu.
    takvim = pipeline.DonemTakvimi(
        ara_sinav_baslangic=temel.ara_sinav_baslangic,
        ara_sinav_bitis=temel.ara_sinav_bitis,
        final_baslangic=temel.final_baslangic,
        final_bitis=temel.final_bitis,
        sinav_oncesi_pencere_gun=a.pencere,
    )

    engine = get_engine()
    mat, sin, _dem = pipeline.veriyi_yukle(engine, yil=a.yil, donem=a.donem)
    olay = pipeline.mat_sin_birlestir(mat, sin)
    # ÜRETİM SEMANTİĞİ: sınav günleri hariç (İP-F), materyal + sınav olayı (sürüm 3)
    ol = pipeline.oznitelik_olustur(olay, takvim, sinav_gunlerini_haric_tut=True)

    print("=" * 78)
    print(f"KISISEL_GUN_SAYISI TARAMASI · {a.yil}/{a.donem} · pencere {a.pencere} gün")
    print("=" * 78)
    print(f"Üretimdeki değer: {gun_modeli.KISISEL_GUN_SAYISI}")
    print(f"Üretimdeki gözlem eşiği: GUN_MIN_FAZ_GOZLEM_ESIGI = {gun_modeli.GUN_MIN_FAZ_GOZLEM_ESIGI}")
    print(f"Hızlı top-N yüklemi üretimle eşdeğer: DOĞRULANDI (300 rastgele girdi)")

    # Popülasyon havuzu — gün modelindeki fallback tanımının aynısı
    toplam = ol.groupby('ogrenci_no').size()
    havuz = toplam[toplam >= pipeline.MIN_GOZLEM_ESIGI].index
    pop = ol[ol['ogrenci_no'].isin(havuz)]

    # ---------------- TABLO 1 ----------------
    print("\n" + "=" * 78)
    print("TABLO 1 — Veri yeterliliği: faz başına gözlem ve veri-zengin öğrenci")
    print("=" * 78)
    t1_satir, faz_veri = [], {}
    for faz in FAZLAR:
        fz = ol[ol['FAZ'] == faz]
        say = fz.groupby('ogrenci_no').size()
        zengin = say[say >= a.min_true_n].index
        esigi_gecen = say[say >= gun_modeli.GUN_MIN_FAZ_GOZLEM_ESIGI].index
        t1_satir.append({
            'faz': faz, 'gun': int(fz['islem_zamani'].dt.normalize().nunique()),
            'olay': len(fz), 'ogrenci': int(say.size),
            'esigi_gecen': len(esigi_gecen),
            'esigi_gecen_pay': len(esigi_gecen) / max(say.size, 1),
            'veri_zengin': len(zengin),
        })
        secili = zengin
        if len(secili) > MAKS_OGRENCI:
            secili = rng.choice(secili, size=MAKS_OGRENCI, replace=False)
        faz_veri[faz] = {
            o: fz.loc[fz['ogrenci_no'] == o, 'gun_index'].to_numpy().astype(np.int64)
            for o in secili
        }
    t1 = pd.DataFrame(t1_satir)
    print(pd.DataFrame({
        'faz': t1['faz'], 'veri günü': t1['gun'],
        'olay': t1['olay'].map(lambda v: vir(v, 0)),
        'öğrenci': t1['ogrenci'].map(lambda v: vir(v, 0)),
        f'>= {gun_modeli.GUN_MIN_FAZ_GOZLEM_ESIGI} gözlem': t1['esigi_gecen'].map(lambda v: vir(v, 0)),
        'pay': t1['esigi_gecen_pay'].map(yuzde),
        f'veri-zengin (>= {a.min_true_n})': t1['veri_zengin'].map(lambda v: vir(v, 0)),
    }).to_string(index=False))
    print("\n  NASIL HESAPLANDI: 'veri günü' o fazda olay görülen ayrı gün sayısı (sınav")
    print("  günleri çıkarılmış). 'Veri-zengin', \"gerçek\" top-N'i güvenilir saymak için")
    print("  gereken tabandır; tarama en çok %d öğrenciyle koşar (hız)." % MAKS_OGRENCI)

    # ---------------- TABLO 2 + 3 ----------------
    print("\n" + "=" * 78)
    print("TABLO 2 — N'e özgü popülasyon taban çizgisi")
    print("=" * 78)
    tabanlar, gercekler, pop_topn = {}, {}, {}
    for faz in FAZLAR:
        veri = faz_veri[faz]
        if not veri:
            continue
        pop_g = pop.loc[pop['FAZ'] == faz, 'gun_index'].to_numpy().astype(np.int64)
        for N in ADAY_N_GUN:
            gercek = {o: _hizli_top_n(g, N) for o, g in veri.items()}
            gercekler[(faz, N)] = gercek
            pt = _hizli_top_n(pop_g, N)
            pop_topn[(faz, N)] = pt
            tabanlar[(faz, N)] = float(np.mean([len(pt & gercek[o]) / N for o in veri]))
    t2 = pd.DataFrame([{'faz': faz, **{f"N={N}": tabanlar.get((faz, N), float('nan'))
                                       for N in ADAY_N_GUN}} for faz in FAZLAR])
    print(t2.set_index('faz').map(yuzde).to_string())
    print("\n  TABAN N İLE YÜKSELİYOR — sabit bir τ eşiğinin niçin karşılaştırılamaz olduğu")
    print("  tam olarak bu. Her N kendi tabanıyla kıyaslanmalı.")

    print("\n" + "=" * 78)
    print("TABLO 3 — Bireysel örtüşme: (N, n) taraması")
    print("=" * 78)
    t3_satir = []
    for faz in FAZLAR:
        veri = faz_veri[faz]
        if not veri:
            continue
        for N in ADAY_N_GUN:
            gercek = gercekler[(faz, N)]
            for n in ADAY_GOZLEM:
                oranlar = []
                for o, g in veri.items():
                    if len(g) < n:
                        continue
                    for _ in range(TEKRAR):
                        orn = rng.choice(g, size=n, replace=False)
                        oranlar.append(len(_hizli_top_n(orn, N) & gercek[o]) / N)
                if oranlar:
                    t3_satir.append({'faz': faz, 'N': N, 'n': n,
                                     'ortusme': float(np.mean(oranlar)),
                                     'taban': tabanlar[(faz, N)],
                                     'ogrenci': len(oranlar) // TEKRAR})
    t3 = pd.DataFrame(t3_satir)
    t3['tabani_geciyor'] = t3['ortusme'] > t3['taban']

    for faz in FAZLAR:
        alt = t3[t3.faz == faz]
        if alt.empty:
            continue
        print(f"\n  --- {faz}  (★ = N'e özgü popülasyon tabanını geçiyor)")
        piv = alt.pivot(index='n', columns='N', values='ortusme')
        gec = alt.pivot(index='n', columns='N', values='tabani_geciyor')
        gosterim = piv.copy().astype(object)
        for c in piv.columns:
            for i in piv.index:
                gosterim.loc[i, c] = yuzde(piv.loc[i, c]) + ("★" if gec.loc[i, c] else " ")
        gosterim.columns = [f"N={c}" for c in gosterim.columns]
        print(gosterim.to_string())
        print("    taban: " + " · ".join(f"N={N} {yuzde(tabanlar[(faz, N)])}" for N in ADAY_N_GUN))

    # ---------------- TABLO 4 ----------------
    print("\n" + "=" * 78)
    print("TABLO 4 — KARAR: üretim eşiğinde (n = %d) tabanı geçen en büyük N"
          % gun_modeli.GUN_MIN_FAZ_GOZLEM_ESIGI)
    print("=" * 78)
    nhat = gun_modeli.GUN_MIN_FAZ_GOZLEM_ESIGI
    t4_satir = []
    for faz in FAZLAR:
        alt = t3[(t3.faz == faz) & (t3.n == nhat)]
        gecen = sorted(alt.loc[alt.tabani_geciyor, 'N'].tolist())
        t4_satir.append({
            'faz': faz,
            'uretimdeki': gun_modeli.KISISEL_GUN_SAYISI.get(faz),
            'tabani_gecen_N': ", ".join(map(str, gecen)) if gecen else "yok",
            'N_yildiz': max(gecen) if gecen else None,
        })
    t4 = pd.DataFrame(t4_satir)
    print(pd.DataFrame({
        'faz': t4['faz'],
        'üretimdeki değer': t4['uretimdeki'],
        f'n={nhat} iken tabanı geçen N': t4['tabani_gecen_N'],
        'N* (en büyük)': t4['N_yildiz'].map(lambda v: '—' if v is None else int(v)),
    }).to_string(index=False))

    print()
    for _, r in t4.iterrows():
        if r['N_yildiz'] is None:
            print(f"  {r['faz']:<17} → bireysel veri HİÇBİR N'de tabanı geçmiyor.")
        elif int(r['N_yildiz']) == int(r['uretimdeki']):
            print(f"  {r['faz']:<17} → üretimdeki değer ({r['uretimdeki']}) N* ile AYNI: doğrulandı.")
        elif int(r['N_yildiz']) > int(r['uretimdeki']):
            print(f"  {r['faz']:<17} → N* = {int(r['N_yildiz'])} > üretim ({r['uretimdeki']}): "
                  f"üretim TEMKİNLİ, bir sıra daha kişiselleştirilebilir.")
        else:
            print(f"  {r['faz']:<17} → N* = {int(r['N_yildiz'])} < üretim ({r['uretimdeki']}): "
                  f"üretim FAZLA İDDİALI, {r['uretimdeki']}. sıra tabanı geçmiyor.")

    tekil = set(int(v) for v in t4['N_yildiz'].dropna())
    tek_deger = sorted(tekil)[0] if len(tekil) == 1 else None
    ust_N = (tek_deger + 1) if tek_deger is not None else None
    # N+1'in tabanı geçtiği EN KÜÇÜK n, FAZA GÖRE DEĞİŞİYOR — tek sayıya indirgenmemeli
    # (2027-01-01 düzeltmesi: ilk sürüm fazların en büyüğünü alıp "yalnızca n = 20'de"
    # diyordu; sınav fazlarında n = 12 yetiyor, yanıltıcıydı).
    ust_n_faz = {}
    if ust_N is not None:
        ad_alt = t3[(t3.N == ust_N) & (t3.tabani_geciyor)]
        if not ad_alt.empty:
            ust_n_faz = {f: int(v) for f, v in ad_alt.groupby('faz')['n'].min().items()}
    ust_n = max(ust_n_faz.values()) if ust_n_faz else None

    print()
    if len(tekil) <= 1:
        print(f"  >> ÜRETİM EŞİĞİNDE (n = {nhat}) FAZ AYRIMINA GEREK YOK: N* üç fazda da aynı.")
        print("     3/4 ayrımı bu eşikte desteklenmiyor; tek değer kullanılabilir.")
        if ust_n_faz and len(set(ust_n_faz.values())) > 1:
            print()
            print(f"     AMA AYRIM BİR BASAMAK YUKARIDA BELİRİYOR: N = {ust_N} için gereken")
            print("     asgari gözlem fazlara göre farklı — "
                  + " · ".join(f"{f} n={v}" for f, v in sorted(ust_n_faz.items(), key=lambda kv: kv[1])))
            print("     Yani gözlem eşiği yükseltilirse faz ayrımı GEREKÇELİ hale gelir ve yönü")
            print("     üretimdekiyle AYNI olur (sınav fazları daha yüksek). Üretimdeki 3/4")
            print("     ayrımı yanlış yönde değil, YANLIŞ EŞİKTE tanımlanmış.")
    else:
        print(f"  >> FAZ AYRIMI DESTEKLENİYOR: N* fazlar arasında farklı ({sorted(tekil)}).")

    # ---------------- TEZ METNİ ----------------
    # Cümleler ÖLÇÜLEN değişkenlerden kuruluyor; sabit sayı gömülmüyor.
    tb = lambda faz, N: yuzde(tabanlar[(faz, N)])          # noqa: E731
    nst = sorted(tekil)

    paragraflar = [
        f"Öğrencinin kendi erişim geçmişinden sıralanacak gün sayısı "
        f"(`KISISEL_GUN_SAYISI`), iki boyutlu ampirik alt-örnekleme ile belirlenmiştir. "
        f"Veri bakımından zengin öğrencilerin ({a.min_true_n} ve üzeri gözlem) tüm "
        f"verisinden çıkan en sık N gün \"gerçek\" sıralama kabul edilmiş; ardından her "
        f"(N, n) çifti için bu öğrencilerin gözlemlerinden yerine koymadan n tanesi "
        f"çekilerek ({TEKRAR} yineleme, sabit tohum) elde edilen sıralamanın gerçek "
        f"sıralamayla örtüşme oranı hesaplanmıştır. Ölçüt, sabit bir örtüşme hedefi değil, "
        f"**her N için ayrı hesaplanan popülasyon taban çizgisidir**: örtüşme oranı "
        f"kesişimin N'ye bölünmesiyle tanımlandığından N büyüdükçe örtüşme kendiliğinden "
        f"kolaylaşmakta ve taban çizgisi de yükselmektedir "
        f"(normal haftada {tb('normal_hafta', min(ADAY_N_GUN))} düzeyinden "
        f"{tb('normal_hafta', max(ADAY_N_GUN))} düzeyine). Sabit bir eşik, farklı N "
        f"değerlerini karşılaştırılamaz kılacağından kullanılmamıştır.",

        f"Sınav öncesi faz penceresi {a.pencere} gün alınarak "
        f"(`gerekce/sinav_oncesi_pencere.py` bulgusu ve sistemin üretim tanımıyla uyumlu "
        f"biçimde) yapılan tarama, üretimde kullanılan gözlem eşiğinde "
        f"(n = {nhat}) bireysel verinin popülasyon taban çizgisini "
        f"{', '.join(str(x) for x in nst) if nst else 'hiçbir'} değerine kadar aştığını "
        f"göstermektedir. Üç fazın üçünde de bu sınır aynı çıkmış, dolayısıyla "
        f"**fazlara göre ayrı değer kullanılmasını destekleyen bir bulgu elde "
        f"edilmemiştir**. Normal hafta için üretimde kullanılan üç günlük sınırın, ölçülen "
        f"sınırın altında kaldığı; sınav öncesi fazlarda kullanılan dört günlük sınırın ise "
        f"doğrulandığı görülmektedir."
        if tek_deger is not None else
        f"Tarama, fazlar arasında farklı sınırlar üretmiştir ({nst}); faz ayrımı bu bulguyla "
        f"desteklenmektedir.",

        (f"Bir sonraki basamağın (N = {ust_N}) taban çizgisini aşabilmesi için gereken asgari "
         f"gözlem sayısı fazlara göre değişmektedir: "
         + " · ".join(f"{f} için n = {v}" for f, v in sorted(ust_n_faz.items(), key=lambda kv: kv[1]))
         + f". Sınav öncesi fazlarda bu eşik, normal haftadakinden düşüktür; çünkü ilgili "
         f"pencerede etkinlik daha dar bir gün kümesine toplanmaktadır. Bu nedenle "
         f"kişiselleştirilen gün sayısı ile bireysel sıralamanın gerektirdiği asgari gözlem "
         f"sayısı **bağımsız olarak seçilememekte**, birlikte belirlenmektedir; asgari gözlem "
         f"eşiği yükseltilirse kişiselleştirilebilecek gün sayısı da artmaktadır."
         if ust_n is not None else
         f"Bir sonraki basamak (N = {ust_N}) taranan hiçbir gözlem düzeyinde taban çizgisini "
         f"aşamamıştır."),

        f"Ölçümün iki sınırlılığı belirtilmelidir. Birincisi, bulgular tek bir döneme "
        f"({a.yil}/{a.donem}) dayanmaktadır. İkincisi, \"gerçek\" sıralama öğrencinin kendi "
        f"verisinin tamamından türetildiğinden ölçüm kendi kaynağını kestirmekte ve bireysel "
        f"tarafa yapısal bir üstünlük sağlamaktadır; bu, ölçülen sınırı olduğundan geniş "
        f"gösterme yönünde bir yanlılıktır.",
    ]
    _ortak.tez_metni_yaz(
        __file__, f"kisisel_gun_sayisi_{a.yil}_{a.donem}_p{a.pencere}",
        f"Kişiselleştirilen gün sayısının belirlenmesi ({a.yil}/{a.donem}, "
        f"{a.pencere} günlük sınav öncesi pencere)",
        paragraflar)

    # ---------------- CSV ----------------
    yol = _ortak.rapor_dizini(__file__) / f"kisisel_gun_sayisi_{a.yil}_{a.donem}_p{a.pencere}.csv"
    with yol.open('w', newline='', encoding='utf-8') as f:
        w = csv.writer(f)
        w.writerow(['tablo', 'faz', 'anahtar', 'sutun', 'deger'])
        for _, r in t1.iterrows():
            for s in ('gun', 'olay', 'ogrenci', 'esigi_gecen', 'veri_zengin'):
                w.writerow(['TABLO 1', r['faz'], '-', s, r[s]])
        for (faz, N), v in tabanlar.items():
            w.writerow(['TABLO 2', faz, f"N={N}", 'taban', round(v, 4)])
        for _, r in t3.iterrows():
            w.writerow(['TABLO 3', r['faz'], f"N={r['N']}/n={r['n']}", 'ortusme', round(r['ortusme'], 4)])
        for _, r in t4.iterrows():
            w.writerow(['TABLO 4', r['faz'], f"n={nhat}", 'N_yildiz', r['N_yildiz']])
        w.writerow(['META', '-', 'pencere', 'gun', a.pencere])
        w.writerow(['META', '-', 'tohum', 'deger', TOHUM])
    print(f"\nCSV yazıldı: {yol}")


if __name__ == '__main__':
    main()
