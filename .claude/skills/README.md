# Proje becerileri

`/<ad>` ile çağrılır. Her biri bu projede GERÇEKTEN tekrarlayan bir hata türüne karşılık
gelir; ceremoni değil.

| Beceri | Ne zaman | Hangi hatayı önler |
|---|---|---|
| `/tutarlilik` | doküman düzenlemeden ÖNCE, karar uyguladıktan SONRA | kod/doküman/dizgi sapması — 9 gerçek sapma bulundu, biri veri kaybı riski |
| `/olcum` | tezde bir sayı gerekince | sohbette hesaplanıp dokümana yazılan, savunulamaz sayı |
| `/karar` | karar alındıktan hemen sonra | kararın yayıldığı yerlerin güncellenmemesi |
| `/isletim` | her Pazartesi (dönem içi) ve anormallik şüphesinde | sessiz durma — jeton ölümü, kuyruk birikmesi, tetikleyici patlaması |
| `/savunma` | bölüm yazdıktan sonra, savunma öncesi | cevabı olmayan iddia, dokümanlar arası çelişki |
| `/juri` | fayda/etki iddiasını sınamak gerekince | savunulamaz fayda iddiası — 5 soruluk oturum, puanlı rapor |

## Sıra önerisi

```
karar ver        → /karar      (kaydet + yayılma listesi)
uygula           → /tutarlilik (sapma kalmadı mı)
sayı gerekiyorsa → /olcum      (betikten üret)
bölüm yaz        → /savunma    (hakem gibi oku)
fayda iddiası    → /juri       (5 soru + cevap + puan, oturum raporu)
dönem içinde     → /isletim    (haftalık)
```

## Agent'lar

`.claude/agents/` altında, `/juri` oturumunun üç rolü:

| Agent | Rolü |
|---|---|
| `kod-denetcisi` | sistemin gerçekte ne yaptığını `dosya:satır` kanıtıyla doğrular |
| `juri-uyesi` | davranışsal müdahale literatüründen 5 soru üretir, cevapları puanlar |
| `tez-savunucusu` | tez sahibi adına cevaplar; kod davranışını `kod-denetcisi`'ne sorar |

Tek başlarına da çağrılabilirler: "şu eşik gerçekte kaç?" → `kod-denetcisi`.

Proje kuralları ve yürürlükteki kararlar: `../../CLAUDE.md`
