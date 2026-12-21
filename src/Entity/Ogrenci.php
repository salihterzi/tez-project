<?php

namespace App\Entity;

use App\Enum\Cinsiyet;
use App\Repository\OgrenciRepository;
use Doctrine\ORM\Mapping as ORM;

/**
 * Bir açık öğretim/uzaktan eğitim öğrencisinin demografik kaydı.
 *
 * `ogrenciNo` bu tablonun birincil anahtarıdır ve auto-increment DEĞİLDİR — öğrenci
 * numarası dışarıdan (öğrenci bilgi sisteminden/örnek veriden) atanır ve LoginLog,
 * MateryalErisimLog, SinavSonucu tablolarında ortak yabancı anahtar olarak kullanılır.
 *
 * `ad`/`soyad`/`telefonNumarasi`: mesaj metinlerindeki `{ad}` yer tutucusunu doldurmak ve
 * gerçek WhatsApp gönderimini (telefon numarası <-> öğrenci eşlemesi) mümkün kılmak için
 * eklendi — örnek veri setinde bu alanlar yok (Demografik sayfası yalnızca ogrenciNo/cinsiyet/
 * dogumTarihi içeriyor), bu yüzden nullable: mevcut 53k öğrenci için boş, elle/ayrı bir
 * içe aktarımla doldurulmalı. `telefonNumarasi` WhatsApp'ın beklediği formatta tutulmalı
 * (ülke kodlu, yalnızca rakam, başında + olmadan — örn. "905455743041").
 */
#[ORM\Entity(repositoryClass: OgrenciRepository::class)]
#[ORM\Table(name: 'ogrenci')]
// İndeksler ENTITY'DE DE bildirilmeli (2026-12-19): yalnızca migration'a yazmak
// `doctrine:schema:validate`ı "DROP INDEX" önerir hâle getiriyor — şema ile eşleme
// sessizce ayrışır (CLAUDE.md'nin elle yazılmış dizgi/şema sapması kuralının aynısı).
#[ORM\Index(name: 'idx_ogrenci_sinif', columns: ['sinif'])]
#[ORM\Index(name: 'idx_ogrenci_bolum_kodu', columns: ['bolum_kodu'])]
class Ogrenci
{
    #[ORM\Id]
    #[ORM\Column(name: 'ogrenci_no', type: 'integer')]
    private int $ogrenciNo;

    #[ORM\Column(length: 1, enumType: Cinsiyet::class)]
    private Cinsiyet $cinsiyet;

    /**
     * NULL OLABİLİR (2026-12-19): kurumsal çıkarım `dogum_tarihi` vermiyor, anlık `yas`
     * veriyor. Persona bundan sonra önce {@see self::$yas}'a bakıyor
     * ({@see \App\Service\PersonaResolver}); bu kolon mevcut 53.431 satır için korunuyor.
     */
    #[ORM\Column(name: 'dogum_tarihi', type: 'date_immutable', nullable: true)]
    private ?\DateTimeImmutable $dogumTarihi = null;

    #[ORM\Column(length: 100, nullable: true)]
    private ?string $ad = null;

    #[ORM\Column(length: 100, nullable: true)]
    private ?string $soyad = null;

    #[ORM\Column(name: 'telefon_numarasi', length: 20, nullable: true)]
    private ?string $telefonNumarasi = null;

    // --- Kurumsal çıkarımdan gelen alanlar (2026-12-19, kullanıcı kararı) -------------
    // Kaynak: `kym_db.ham.ogrenci`. Hepsi nullable — mevcut satırlarda karşılıkları yok.

    #[ORM\Column(name: 'bolum_kodu', length: 20, nullable: true)]
    private ?string $bolumKodu = null;

    #[ORM\Column(name: 'bolum_adi', length: 200, nullable: true)]
    private ?string $bolumAdi = null;

    #[ORM\Column(name: 'ogrenci_tipi', length: 50, nullable: true)]
    private ?string $ogrenciTipi = null;

    #[ORM\Column(name: 'kayit_turu', length: 50, nullable: true)]
    private ?string $kayitTuru = null;

    /** Resmî sınıf düzeyi — BİRİNCİL ÖRNEKLEM 3. sınıf (bkz. KARARLAR.md). */
    #[ORM\Column(type: 'smallint', nullable: true)]
    private ?int $sinif = null;

    #[ORM\Column(type: 'smallint', nullable: true)]
    private ?int $yariyil = null;

    /**
     * Çıkarım anındaki yaş — PERSONANIN BİRİNCİL KAYNAĞI (2026-12-19, kullanıcı kararı).
     *
     * Kaynak `dogum_tarihi` vermediği için persona artık buradan türetiliyor
     * ({@see \App\Service\PersonaResolver}). ANLIK GÖRÜNTÜDÜR: hangi tarihteki yaş
     * olduğu bu kolonda saklı değil, aktarımın alım defterinde durur. Dönem içinde
     * KAYMAZ — 2026-11-03 kararının "persona dönem boyunca sabit kalsın" amacı korunur.
     */
    #[ORM\Column(type: 'smallint', nullable: true)]
    private ?int $yas = null;

    public function __construct(
        int $ogrenciNo,
        Cinsiyet $cinsiyet,
        ?\DateTimeImmutable $dogumTarihi = null,
        ?string $ad = null,
        ?string $soyad = null,
        ?string $telefonNumarasi = null,
    ) {
        $this->ogrenciNo = $ogrenciNo;
        $this->cinsiyet = $cinsiyet;
        $this->dogumTarihi = $dogumTarihi;
        $this->ad = $ad;
        $this->soyad = $soyad;
        $this->telefonNumarasi = $telefonNumarasi;
    }

    public function getOgrenciNo(): int
    {
        return $this->ogrenciNo;
    }

    public function getCinsiyet(): Cinsiyet
    {
        return $this->cinsiyet;
    }

    public function setCinsiyet(Cinsiyet $cinsiyet): static
    {
        $this->cinsiyet = $cinsiyet;

        return $this;
    }

    public function getDogumTarihi(): ?\DateTimeImmutable
    {
        return $this->dogumTarihi;
    }

    public function setDogumTarihi(\DateTimeImmutable $dogumTarihi): static
    {
        $this->dogumTarihi = $dogumTarihi;

        return $this;
    }

    /**
     * Doğum tarihinden hesaplanan güncel yaş (tam yıl) — `dogum_tarihi` yoksa `null`.
     *
     * 2026-12-19'da `getYas()`ten AYRILDI: artık `yas` adında saklanan bir kolon var
     * (kurumsal çıkarımdan geliyor) ve ikisi farklı şeyler. Bu metot TÜRETİR, {@see
     * self::getYas()} SAKLANANI döndürür. `dogum_tarihi` nullable olduğu için eski
     * gövde ("->diff()" doğrudan) artık null'da ölümcül hata veriyordu.
     *
     * DİKKAT: "şimdi"yi doğrudan okuyor, {@see \App\Service\Saat} üzerinden DEĞİL —
     * yalnızca gösterim amaçlı olduğu için saat enjeksiyonu kapsamına alınmadı
     * (bkz. KARARLAR.md 2026-12-10, "KAPSAM" maddesi).
     */
    public function getHesaplananYas(): ?int
    {
        return $this->dogumTarihi?->diff(new \DateTimeImmutable())->y;
    }

    /**
     * Kullanılabilir yaş: kurumdan BİLDİRİLEN yaş varsa o, yoksa doğum tarihinden
     * hesaplanan. İkisi de yoksa `null`.
     *
     * Gösterim ve raporlama için; PERSONA bunu KULLANMAZ —
     * {@see \App\Service\PersonaResolver} eski satırlarda yaşı DÖNEM BAŞLANGICINA göre
     * hesaplamak zorunda (2026-11-03 kararı), bu metot ise "şimdi"ye göre hesaplıyor.
     */
    public function etkinYas(): ?int
    {
        return $this->yas ?? $this->getHesaplananYas();
    }

    public function getAd(): ?string
    {
        return $this->ad;
    }

    public function setAd(?string $ad): static
    {
        $this->ad = $ad;

        return $this;
    }

    public function getSoyad(): ?string
    {
        return $this->soyad;
    }

    public function setSoyad(?string $soyad): static
    {
        $this->soyad = $soyad;

        return $this;
    }

    public function getTelefonNumarasi(): ?string
    {
        return $this->telefonNumarasi;
    }

    public function setTelefonNumarasi(?string $telefonNumarasi): static
    {
        $this->telefonNumarasi = $telefonNumarasi;

        return $this;
    }

    public function getBolumKodu(): ?string
    {
        return $this->bolumKodu;
    }

    public function setBolumKodu(?string $bolumKodu): static
    {
        $this->bolumKodu = $bolumKodu;

        return $this;
    }

    public function getBolumAdi(): ?string
    {
        return $this->bolumAdi;
    }

    public function setBolumAdi(?string $bolumAdi): static
    {
        $this->bolumAdi = $bolumAdi;

        return $this;
    }

    public function getOgrenciTipi(): ?string
    {
        return $this->ogrenciTipi;
    }

    public function setOgrenciTipi(?string $ogrenciTipi): static
    {
        $this->ogrenciTipi = $ogrenciTipi;

        return $this;
    }

    public function getKayitTuru(): ?string
    {
        return $this->kayitTuru;
    }

    public function setKayitTuru(?string $kayitTuru): static
    {
        $this->kayitTuru = $kayitTuru;

        return $this;
    }

    public function getSinif(): ?int
    {
        return $this->sinif;
    }

    public function setSinif(?int $sinif): static
    {
        $this->sinif = $sinif;

        return $this;
    }

    public function getYariyil(): ?int
    {
        return $this->yariyil;
    }

    public function setYariyil(?int $yariyil): static
    {
        $this->yariyil = $yariyil;

        return $this;
    }

    public function getYas(): ?int
    {
        return $this->yas;
    }

    public function setYas(?int $yas): static
    {
        $this->yas = $yas;

        return $this;
    }
}
