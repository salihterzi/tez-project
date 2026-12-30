DC = docker compose
PHP = $(DC) exec php

.DEFAULT_GOAL := help
.PHONY: help build up down restart logs sh console composer test cache-clear migrate veri-up veri-down veri-sh veri-test veri-sql veri-sil veri-sema veri-gece veri-cron-baslat veri-log durum-kosum veri-tazelik olcum olcum-rapor olcum-metin denetim lint-all senaryolar

help: ## Komut listesi
	@grep -E '^[a-zA-Z_-]+:.*?## .*$$' $(MAKEFILE_LIST) | awk 'BEGIN {FS = ":.*?## "}; {printf "  \033[36m%-14s\033[0m %s\n", $$1, $$2}'

build: ## İmajları derle
	$(DC) build --pull --no-cache

up: ## Konteynerleri başlat (arka planda)
	$(DC) up -d --wait

down: ## Konteynerleri durdur ve kaldır
	$(DC) down --remove-orphans

restart: down up ## Yeniden başlat

logs: ## Logları izle (php + nginx)
	$(DC) logs -f php nginx

sh: ## php konteynerinde shell aç
	$(PHP) sh

console: ## Symfony console (ör: make console c='cache:clear')
	$(PHP) bin/console $(c)

composer: ## Composer çalıştır (ör: make composer c='require twig')
	$(PHP) composer $(c)

migrate: ## Doctrine migration'larını çalıştır
	$(PHP) bin/console doctrine:migrations:migrate --no-interaction

cache-clear: ## Cache temizle
	$(PHP) bin/console cache:clear

test: ## Testleri çalıştır (önce bir kez `make test-sema`)
	$(PHP) bin/phpunit

# 2026-11-26: testler AYRI bir şemada çalışıyor. Doctrine test ortamında DB adına `_test`
# ekliyor (config/packages/doctrine.yaml `when@test` → dbname_suffix), yani dev verisi
# etkilenmiyor — ama o şema elle oluşturulup `app` kullanıcısına yetki verilmeli, aksi halde
# testler "Access denied for user 'app' to database 'whatsapp_messenger_test'" ile düşer.
# Yeni migration eklendiğinde bu hedef TEKRAR çalıştırılmalı.
test-sema: ## Test şemasını oluştur/güncelle (whatsapp_messenger_test)
	docker compose exec -T database sh -c 'mysql --default-character-set=utf8mb4 -u root -p"$$MYSQL_ROOT_PASSWORD" -e "\
		CREATE DATABASE IF NOT EXISTS whatsapp_messenger_test DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci; \
		GRANT ALL PRIVILEGES ON whatsapp_messenger_test.* TO \"app\"@\"%\"; FLUSH PRIVILEGES;"'
	$(PHP) sh -c 'APP_ENV=test bin/console doctrine:migrations:migrate --no-interaction --all-or-nothing'

# 2026-12-11: `test-senaryolari/*.md` raporlarını Word'e çevirir. python-docx ANA MAKİNEDE
# kurulu (python konteynerinde yok) — `tez_iskeleti_olustur.py` de oradan koşuyor. Raporlar
# her test koşumunda yeniden üretildiği için bu hedef `make test`ten SONRA çalıştırılmalı.
test-raporu: ## test-senaryolari/*.md → Test_Raporu.docx (yatay; dikey için c='--dikey')
	python3 python/test_raporu_docx.py $(c)

# --- MSSQL ham veri sahanlığı (2026-12-19) ---
# 2026-12-20: `profiles: [veri]` KALDIRILDI (bkz. compose.override.yaml) — `mssql` ve
# `aktarim` artık çıplak `docker compose up` ile de kalkıyor. `DC_VERI` yine de duruyor
# çünkü aşağıdaki hedefler yalnızca bu iki servise dokunuyor; `--profile` bayrağı
# gereksizleştiği için çıkarıldı.
DC_VERI = $(DC)
MSSQL_DATABASE ?= kym_db

veri-up: ## MSSQL sahanlığını + aktarım konteynerini başlat
	$(DC_VERI) up -d --wait mssql aktarim

veri-down: ## Sahanlık konteynerlerini durdur (veri volume'da KALIR)
	$(DC_VERI) stop mssql aktarim

veri-sh: ## aktarim konteynerinde shell aç
	$(DC_VERI) exec aktarim bash

veri-test: ## Sahanlık bağlantısını + Türkçe karakter aktarımını doğrula
	$(DC_VERI) exec aktarim python test_connection_mssql.py

# İKİ TUZAK (2026-12-19, ikisi de çalıştırılarak bulundu):
# 1. `sh -c` ŞART: parola KONTEYNERİN ortamında duruyor. Doğrudan geçilirse
#    `$$MSSQL_SA_PASSWORD` ana makinenin kabuğunda genişler, boş gider ve sqlcmd
#    "Login failed for user 'sa'" der — sebebi görünmez.
# 2. Sorgu `-Q "..."` ile GÖMÜLMEZ, stdin'den geçer: T-SQL literalleri tek tırnak
#    kullanıyor (`DB_ID('sahanlik')`) ve bu, sarmalayıcı tek tırnağı kapatıp
#    sorguyu parçalıyordu ("Invalid column name 'sahanlik'"). stdin'de iç içe
#    tırnak sorunu yok. Sorgu verilmezse etkileşimli sqlcmd açılır.
veri-sql: ## Sahanlıkta sqlcmd (ör: make veri-sql q='SELECT @@VERSION'); q yoksa etkileşimli
	@if [ -n "$(q)" ]; then \
		printf '%s\n' "$(q)" | $(DC_VERI) exec -T mssql sh -c '/opt/mssql-tools18/bin/sqlcmd -S localhost -U sa -P "$$MSSQL_SA_PASSWORD" -C $(if $(db),-d $(db),)'; \
	else \
		$(DC_VERI) exec mssql sh -c '/opt/mssql-tools18/bin/sqlcmd -S localhost -U sa -P "$$MSSQL_SA_PASSWORD" -C $(if $(db),-d $(db),)'; \
	fi

# Sahanlık veritabanını oluşturur. TÜRKÇE HARMAN ŞART: varsayılan harmanda
# "İ/ı/ş/ğ" karşılaştırmaları yanlış sonuç verir (MySQL tarafındaki
# utf8mb4_unicode_ci'nin karşılığı). Kolonlar ayrıca NVARCHAR olmalı.
veri-sema: ## Sahanlık veritabanını oluştur (kym_db, Turkish_CI_AS)
	@printf '%s\n' "IF DB_ID(N'$(MSSQL_DATABASE)') IS NULL CREATE DATABASE [$(MSSQL_DATABASE)] COLLATE Turkish_CI_AS;" \
		| $(DC_VERI) exec -T mssql sh -c '/opt/mssql-tools18/bin/sqlcmd -S localhost -U sa -P "$$MSSQL_SA_PASSWORD" -C'
	@printf '%s\n' "SELECT name, collation_name FROM sys.databases WHERE name = N'$(MSSQL_DATABASE)';" \
		| $(DC_VERI) exec -T mssql sh -c '/opt/mssql-tools18/bin/sqlcmd -S localhost -U sa -P "$$MSSQL_SA_PASSWORD" -C'

# DİKKAT: volume'u de siler — sahanlıktaki ham veri GİDER. Kendi MySQL'imize
# aktarılmış veri etkilenmez (ayrı volume).
veri-sil: ## Sahanlığı tamamen kaldır (ham veri silinir!)
	$(DC_VERI) rm -sfv mssql aktarim

# Gece cron hattını BİREBİR koşturur — 01:00'ı beklemeden. Cron'un yaptığının aynısı:
# `cron.env`i source eder, /app'e geçer, aynı komutu çağırır. Böylece yalnızca betik
# değil, ORTAM AKTARIMI da sınanır (cron ortam değişkenlerini miras almaz; bu zincirin
# en kırılgan halkası `cron.env`dir).
veri-gece: ## Gece aktarım hattını elle koştur (cron satırlarının aynısı)
	$(DC_VERI) exec -T aktarim sh -c '. /app/cron.env; cd /app && python mssql_aktarim.py --dun'
	$(DC_VERI) exec -T aktarim sh -c '. /app/cron.env; cd /app && python mssql_aktarim.py --telafi 7'

# Gerçek cron'u dev konteynerinde başlatır. KALICI DEĞİL: konteyner yeniden
# başlayınca gider, çünkü dev'in komutu `sleep infinity`. Bilinçli — yerelde her gece
# kendiliğinden aktarım koşmasını istemiyoruz.
veri-cron-baslat: ## Dev'de gerçek cron'u başlat (geçici; 01:00/01:15'te tetiklenir)
	$(DC_VERI) exec -d aktarim cron -f -L 2
	@echo "cron başlatıldı. Günlük: make veri-log"

veri-log: ## Aktarım günlüğünü göster
	$(DC_VERI) exec -T aktarim sh -c 'tail -n 40 /app/var/log/aktarim.log 2>/dev/null || echo "(günlük henüz yok)"'

# Kaynak veri TAZE Mİ? Senaryo (C)'de kaynak bize yazıyor; yazmadığında hata
# oluşmuyor, veri sessizce eskiyor. Bu hedef her tablonun en son kaydını gösterir.
veri-tazelik: ## Sahanlıktaki verinin tazeliği (kaynak yazıyor mu)
	@printf '%s\n' "SELECT 'materyal_erisim' AS tablo, COUNT(*) AS satir, MAX(islem_zamani) AS son_kayit FROM dbo.materyal_erisim \
		UNION ALL SELECT 'deneme_sinav', COUNT(*), MAX(islem_zamani) FROM dbo.deneme_sinav \
		UNION ALL SELECT 'ogrenci', COUNT(*), NULL FROM dbo.ogrenci \
		UNION ALL SELECT 'ogrenci_aktiflik', COUNT(*), NULL FROM dbo.ogrenci_aktiflik;" \
		| $(DC_VERI) exec -T mssql sh -c '/opt/mssql-tools18/bin/sqlcmd -S localhost -U sa -P "$$MSSQL_SA_PASSWORD" -C -d $(MSSQL_DATABASE)'

# Operatör görünümü: "dün gece ne koştu, ne koşmadı". İki tablo iki soruyu cevaplıyor —
# kosum_gecmisi "iş koştu mu", aktarim_gecmisi "aktarım ne yaptı" (bkz. Version20261220120000).
durum-kosum: ## Zamanlanmış işlerin son koşumları + aktarım defteri
	@docker compose exec -T database sh -c 'mysql --default-character-set=utf8mb4 -uroot -p"$$MYSQL_ROOT_PASSWORD" -t whatsapp_messenger -e "\
		SELECT is_adi, MAX(baslangic_at) son_kosum, \
		       SUBSTRING_INDEX(GROUP_CONCAT(durum ORDER BY id DESC),\",\",1) son_durum, \
		       SUM(durum=\"hatali\") hatali, COUNT(*) toplam \
		FROM kosum_gecmisi GROUP BY is_adi ORDER BY son_kosum DESC; \
		SELECT \"--- asılı kalmış koşumlar (çökmüş olabilir) ---\" bilgi; \
		SELECT id, is_adi, baslangic_at FROM kosum_gecmisi \
		WHERE durum=\"calisiyor\" AND baslangic_at < NOW() - INTERVAL 2 HOUR; \
		SELECT \"--- son 10 aktarım ---\" bilgi; \
		SELECT tablo, kapsam_gun, silinen, eklenen, atlanan, durum \
		FROM aktarim_gecmisi ORDER BY id DESC LIMIT 10;"'

# --- Tez projesi denetim kısayolları (2026-11-11) ---
denetim: ## Doküman ↔ kod çelişki taraması
	python3 python/dokuman_denetimi.py

lint-all: ## php -l (tüm src) + lint:container
	docker compose exec -T php sh -c 'find /app/src -name "*.php" -exec php -l {} \;' | grep -v "No syntax errors" || echo "src temiz"
	docker compose exec -T php bin/console lint:container

# DİKKAT: bu hedef VERİ SİLER ve dönem içinde ÇALIŞTIRILMAMALIDIR. Betikler
# `DELETE FROM scheduled_message WHERE sent_at IS NULL` (TÜM öğrencilerin bekleyen kuyruğu) ve
# `UPDATE student_profile SET silence_until='2028-12-31' WHERE student_id<>2572` (herkesi
# susturur) çalıştırıyor. Dönem başlangıcı: 2027-02-23.
senaryolar: ## Senaryo süitlerini koştur (S3-S7) — DÖNEM İÇİNDE ÇALIŞTIRMA, veri siler
	sh test-senaryolari/s4.sh
	sh test-senaryolari/s5.sh
	sh test-senaryolari/s6.sh
	sh test-senaryolari/s7.sh
	sh test-senaryolari/s3.sh

olcum-metin: ## Metin kodlama ölçümünü yeniden üret (TABLO A-D)
	python3 python/metin_kodlama.py

# --- Dönem içi ölçüm (2026-12-27, jüri oturumu 01) -------------------------
# php BİLEREK kaldırılmıyor: entrypoint'i `crond -b` başlatıyor ve 15 dakikalık
# dispatcher kuyrukta zamanı gelmiş ne varsa GÖNDERİR. Ölçüm betikleri yalnızca
# okuduğu için php'ye ihtiyaç yok (2026-12-26'da daemon uyanınca bu yaşandı).
olcum: ## Ölçüm betiklerini koştur + olcum/hafta-NN raporunu üret (ör: c='--hafta 2')
	$(DC) up -d database python
	$(DC) exec -T python python ogrenci_haftalik_yuk.py $(c)
	$(DC) exec -T python python haftalik_yanit_orani.py $(c)
	$(DC) exec -T python python destek_talebi_orani.py $(c)
	$(DC) exec -T python python doz_degisikligi_raporu.py $(c)
	$(DC) exec -T python python olcum_raporu.py $(c)
	@echo
	@echo "Rapor: olcum/ — COMMIT EDİLMELİ (untracked dosyalar kayboluyor)."

olcum-rapor: ## Yalnızca raporu yeniden derle (betikleri koşturmadan)
	$(DC) up -d database python
	$(DC) exec -T python python olcum_raporu.py $(c)

# --- Prod (2026-11-23) -----------------------------------------------------
# DC_PROD compose.override.yaml'ı BİLİNÇLİ olarak dışarıda bırakır. Çıplak
# `docker compose` prod sunucusunda ASLA kullanılmamalı: override dosyası
# phpMyAdmin'i (:8081) ve MySQL'i (:3307) internete açar, bind mount ekler ve
# APP_ENV'i commit'li .env'den dev olarak okur.
DC_PROD = docker compose --env-file deploy/prod.env -f compose.yaml -f compose.prod.yaml
# TLS katmanı da eklenmiş hâli — sertifika ALINDIKTAN sonra kullanılır.
DC_PROD_TLS = $(DC_PROD) -f compose.tls.yaml

.PHONY: prod-check prod-build prod-up prod-up-tls prod-down prod-logs prod-ps prod-console prod-migrate prod-dogrula prod-yedek

prod-check: ## Prod: ortam dosyalarını ve birleşik compose çıktısını doğrula
	@test -f deploy/prod.env || { echo "EKSİK: deploy/prod.env (deploy/prod.env.example'dan kopyala)"; exit 1; }
	@test -f deploy/app-secrets.env || { echo "EKSİK: deploy/app-secrets.env (deploy/app-secrets.env.example'dan kopyala)"; exit 1; }
	@test -f deploy/veri.env || { echo "EKSİK: deploy/veri.env (deploy/veri.env.example'dan kopyala) — aktarim servisi onsuz başlamaz"; exit 1; }
	@grep -q "^MSSQL_HOST=$$" deploy/veri.env && echo "UYARI: deploy/veri.env'de MSSQL_HOST boş — gece aktarımı çalışmaz (diğer servisler etkilenmez)" || true
	@grep -q 'DEGISTIR' deploy/prod.env && { echo "deploy/prod.env'de DEĞİŞTİRİLMEMİŞ yer tutucu var"; exit 1; } || true
	@$(DC_PROD) config --quiet && echo "compose yapılandırması geçerli"

prod-build: prod-check ## Prod: imajları derle (php_prod + nginx_prod)
	$(DC_PROD) build --pull

# Derleme ve değiştirme AYRI adımlar (2026-11-24): `up -d --build` tek komutken
# başarısız bir derlemenin ardından elle `down` çalıştırmak kesintiye yol açtı.
# Önce derle — patlarsa çalışan konteynerlere hiç dokunulmaz, site ayakta kalır.
prod-up: prod-check ## Prod: HTTP olarak ayağa kaldır (sertifika almadan ÖNCE)
	$(DC_PROD) build
	$(DC_PROD) up -d --wait

prod-up-tls: prod-check ## Prod: TLS ile ayağa kaldır (sertifika ALINDIKTAN sonra)
	$(DC_PROD_TLS) build
	$(DC_PROD_TLS) up -d --wait

prod-down: ## Prod: durdur
	$(DC_PROD_TLS) down --remove-orphans

prod-logs: ## Prod: logları izle
	$(DC_PROD_TLS) logs -f php nginx

prod-ps: ## Prod: servis durumu
	$(DC_PROD_TLS) ps

prod-console: ## Prod: Symfony console (ör: make prod-console c='app:durum')
	$(DC_PROD) exec -e APP_ENV=prod php bin/console --no-debug $(c)

prod-migrate: ## Prod: migration'ları çalıştır (entrypoint de açılışta çalıştırır)
	$(DC_PROD) exec php bin/console --no-debug doctrine:migrations:migrate --no-interaction --all-or-nothing

prod-dogrula: ## Prod: ilk açılış duman testi (crond, saat, sırlar, DB)
	@echo "--- crond ayakta mı ---"
	@$(DC_PROD) exec -T php sh -c 'ps aux | grep -c "[c]rond"' | sed 's/^/crond süreç sayısı: /'
	@echo "--- cron (python) ayakta mı ---"
	@$(DC_PROD) exec -T python sh -c 'ps aux | grep -c "[c]ron"' | sed 's/^/cron süreç sayısı: /'
	@echo "--- saat dilimi (üç katman TRT olmalı) ---"
	@$(DC_PROD) exec -T php date
	@$(DC_PROD) exec -T php php -r 'echo "PHP: ", date("Y-m-d H:i T"), PHP_EOL;'
	@$(DC_PROD) exec -T php bin/console --no-debug dbal:run-sql "SELECT NOW() AS mysql_now, @@time_zone AS tz"
	@echo "--- APP_ENV ---"
	@$(DC_PROD) exec -T php php -r 'echo "APP_ENV=", getenv("APP_ENV") ?: "(boş)", " APP_DEBUG=", getenv("APP_DEBUG") ?: "(boş)", PHP_EOL;'
	@echo "--- sırlar ulaştı mı (değer yazdırmadan) ---"
	@$(DC_PROD) exec -T php sh -c 'for v in WHATSAPP_ACCESS_TOKEN WHATSAPP_PHONE_NUMBER_ID WHATSAPP_WABA_ID WHATSAPP_VERIFY_TOKEN META_APP_SECRET OPENAI_API_KEY; do eval "x=\$$$$v"; [ -n "$$x" ] && echo "$$v VAR" || echo "$$v YOK"; done'
	@echo "--- crond sırları görüyor mu (02:30 ve 15dk işleri buna bağlı) ---"
	@$(DC_PROD) exec -T php sh -c 'tr "\0" "\n" < /proc/$$(pgrep -x crond | head -1)/environ | grep -c "^WHATSAPP_ACCESS_TOKEN=."' \
		| sed 's/^1$$/crond ortamında token VAR (busybox crond bunu is süreçlerine aktarır)/; s/^0$$/UYARI: crond token GÖRMÜYOR — cron gönderimleri sessizce basarisiz olur/'
	@echo "--- var/ yazılabilir mi (oturum/CSRF için) ---"
	@$(DC_PROD) exec -T -u www-data php sh -c 'mkdir -p var/cache/prod/sessions && touch var/cache/prod/sessions/.yazma-testi && rm -f var/cache/prod/sessions/.yazma-testi && echo "var/ www-data için yazılabilir"'

prod-yedek: ## Prod: veritabanını /yedek dizinine al (dizin önceden oluşturulmalı)
	$(DC_PROD) exec -T database sh -c 'mysqldump -u root -p"$$MYSQL_ROOT_PASSWORD" --single-transaction --default-character-set=utf8mb4 whatsapp_messenger' \
		| gzip > yedek/db-$$(date +%F-%H%M).sql.gz
	@ls -lh yedek/ | tail -3
