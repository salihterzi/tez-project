# -*- coding: utf-8 -*-
"""`mesaj-akisi-ve-sessizlik.md` → `Mesaj_Akisi_ve_Sessizlik_Kurallari.docx`.

NİYE BETİK: belgenin iddiaları koddan doğrulanmış olgulardır ve kod değiştikçe bayatlar.
Word'e elle dönüştürülen bir kopya ilk değişiklikte sapar; bu betik tek komutla yeniden
üretilebilir tutuyor. Kaynak Markdown commit edilir, düzeltme önce orada yapılır.

Biçim ve markdown ayrıştırıcısı {@see test_raporu_docx}'ten İÇERİ AKTARILIR — ikinci bir
ayrıştırıcı yazmak, iki belgenin biçiminin zamanla birbirinden sapması demekti. Desteklenen
söz dizimi de oradakiyle aynı: `#`-`####` başlık, `>` not kutusu, boru işaretli tablo,
satır içi `**kalın**` ve `` `kod` ``.

Bu belge tez gövdesi değil bir teknik rapordur; `--dikey` tez kılavuzunun A4 dikey düzenini
kurar, varsayılan YATAY çünkü dört ve altı kolonlu tablolar dikeyde sıkışıyor.

KULLANIM (ana makinede — python-docx konteynerde kurulu DEĞİL):
    python3 python/mesaj_akisi_raporu_docx.py
    python3 python/mesaj_akisi_raporu_docx.py --dikey
"""
import sys
from pathlib import Path

from docx import Document

from test_raporu_docx import markdown_isle, sayfa_duzeni, temel_bicim

KOK = Path(__file__).resolve().parent.parent
KAYNAK = KOK / 'mesaj-akisi-ve-sessizlik.md'
CIKTI = KOK / 'Mesaj_Akisi_ve_Sessizlik_Kurallari.docx'


def main():
    if not KAYNAK.exists():
        raise SystemExit(f'kaynak yok: {KAYNAK.name}')

    yatay = '--dikey' not in sys.argv

    belge = Document()
    temel_bicim(belge)
    sayfa_duzeni(belge.sections[0], yatay)

    # Kapak başlığı ve giriş notu ELLE KURULMUYOR: ikisi de kaynak Markdown'ın kendi H1'i ve
    # `>` not kutusu. Elle kurulsaydı belgede iki başlık ve iki giriş paragrafı görünürdü
    # (ilk üretimde tam bu oldu) ve Markdown dosyası tek başına okunduğunda başlıksız kalırdı.
    tablo, satir = markdown_isle(belge, KAYNAK)

    belge.save(CIKTI)
    print(f'Yazıldı: {CIKTI.name} ({tablo} tablo, {satir} satır, '
          f'{"yatay" if yatay else "dikey"})')


if __name__ == '__main__':
    main()
