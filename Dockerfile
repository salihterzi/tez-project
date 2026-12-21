#syntax=docker/dockerfile:1

# ---------------------------------------------------------------------------
# Ortak PHP-FPM tabanı
# ---------------------------------------------------------------------------
FROM php:8.4.28-fpm-alpine AS php_base

WORKDIR /app

RUN apk add --no-cache \
	acl \
	fcgi \
	file \
	gettext \
	git \
	tzdata \
	unzip

# PHP eklentileri
COPY --from=mlocati/php-extension-installer:latest /usr/bin/install-php-extensions /usr/local/bin/
RUN install-php-extensions \
	apcu \
	gd \
	intl \
	opcache \
	pdo_mysql \
	zip \
	pcntl

# Composer
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer
ENV COMPOSER_ALLOW_SUPERUSER=1

# İlk kurulumda otomatik iskele için entrypoint tarafından okunur
ENV SYMFONY_VERSION="" \
	STABILITY="stable"

COPY docker/php/conf.d/app.ini              $PHP_INI_DIR/conf.d/00-app.ini
COPY docker/php/php-fpm.d/zz-app.conf       /usr/local/etc/php-fpm.d/zz-app.conf
COPY --chmod=600 docker/php/crontab          /etc/crontabs/root
COPY --chmod=755 docker/php/docker-entrypoint.sh   /usr/local/bin/docker-entrypoint
COPY --chmod=755 docker/php/php-fpm-healthcheck    /usr/local/bin/php-fpm-healthcheck

ENTRYPOINT ["docker-entrypoint"]
HEALTHCHECK --start-period=60s --interval=10s --timeout=5s --retries=6 \
	CMD php-fpm-healthcheck || exit 1
CMD ["php-fpm"]

# ---------------------------------------------------------------------------
# Geliştirme (php-fpm + xdebug)
# ---------------------------------------------------------------------------
FROM php_base AS php_dev

ENV APP_ENV=dev XDEBUG_MODE=off
RUN cp "$PHP_INI_DIR/php.ini-development" "$PHP_INI_DIR/php.ini"
RUN install-php-extensions xdebug
COPY docker/php/conf.d/app.dev.ini $PHP_INI_DIR/conf.d/20-app.dev.ini

# ---------------------------------------------------------------------------
# Prod (uygulama kodu imaja gömülü)
# ---------------------------------------------------------------------------
FROM php_base AS php_prod

ENV APP_ENV=prod
RUN cp "$PHP_INI_DIR/php.ini-production" "$PHP_INI_DIR/php.ini"
COPY docker/php/conf.d/app.prod.ini $PHP_INI_DIR/conf.d/20-app.prod.ini

COPY composer.* symfony.* ./
RUN composer install --no-cache --prefer-dist --no-dev --no-autoloader --no-scripts --no-progress

COPY . ./

# Son adımdaki `chown var` şart (2026-11-23): php-fpm işçileri www-data olarak
# çalışıyor (zz-app.conf'ta `user` ayarı yok, imajın varsayılanı geçerli) ve
# Symfony oturumları `var/cache/prod/sessions`a yazılıyor. Bu RUN bloğu root
# altında koştuğu için var/ root'a ait kalıyor; entrypoint'teki setfacl adımı
# ise APP_ENV=prod'da atlanıyor. Düzeltilmezse oturuma dokunan her istek
# (ör. /outbound/start formu, CSRF) 500 veriyor.
RUN set -eux; \
	rm -rf docker/ python/ .dockerignore; \
	mkdir -p var/cache var/log; \
	composer dump-autoload --classmap-authoritative --no-dev; \
	composer dump-env prod; \
	composer run-script --no-dev post-install-cmd; \
	chmod +x bin/console; \
	chown -R www-data:www-data var

# ---------------------------------------------------------------------------
# Python (MySQL veritabanına bağlanan veri/analiz betikleri için)
# ---------------------------------------------------------------------------
FROM python:3.12-slim AS python_base

WORKDIR /app

# TZ ortam değişkeninin işe yaraması için zoneinfo gerekli (slim imajda yok).
# cron: python veri hattını (erişim özeti + saat/gün tahmini) 01:30'da çalıştırır.
RUN apt-get update \
	&& apt-get install -y --no-install-recommends tzdata cron \
	&& rm -rf /var/lib/apt/lists/*

COPY python/requirements.txt ./
RUN pip install --no-cache-dir -r requirements.txt

COPY python/ ./
COPY --chmod=600 docker/python/crontab              /etc/cron.d/tez-proje
COPY --chmod=755 docker/python/docker-entrypoint.sh /usr/local/bin/docker-entrypoint

# /etc/cron.d dosyaları kullanıcı alanı ister; crontab'a root olarak yükle.
RUN crontab /etc/cron.d/tez-proje

# cron ön planda çalışır (2026-11-11). `docker compose exec python python <betik>.py`
# ile elle çalıştırma bundan etkilenmez.
ENTRYPOINT ["docker-entrypoint"]
CMD ["cron"]

# ---------------------------------------------------------------------------
# Python + MSSQL istemcisi (ham veri sahanlığından aktarım için)
# ---------------------------------------------------------------------------
#
# NİYE AYRI HEDEF (2026-12-19): `python` servisi PROD'A DA gidiyor
# (compose.prod.yaml'da override'ı var) ve orada gece veri hattını koşturuyor.
# ODBC yığını ~120 MB ve prod'un ona hiç ihtiyacı yok; `python_base`e eklemek
# prod imajını hiç kullanılmayan bir MSSQL istemcisiyle şişirirdi.
#
# AYRI İMAJ ETİKETİ DE ŞART: compose.yaml `tez-proje-python` adını kullanıyor ve
# aynı adı iki hedefin paylaşması bu projede İKİ KEZ kesintiye yol açtı (php ve
# nginx, bkz. compose.prod.yaml yorumları) — etiketi en son hangi hedef derlediyse
# o kapıyor. Bu yüzden servis `tez-proje-aktarim` adıyla ayrı bir imaj kullanıyor.
#
# MİMARİ: msodbcsql18'in arm64 Debian paketi var, yani BU konteyner Apple
# Silicon'da yerel koşar. Emülasyon gereken tek yer `mssql` sunucu konteyneri
# (compose.override.yaml).
#
# NİYE `python_base`DEN TÜREMİYOR ve NİYE `-bookworm` SABİTLİ (2026-12-19,
# DERLEYEREK bulundu): `python:3.12-slim` artık Debian 13 (trixie) ve trixie'nin
# apt'si OpenPGP doğrulamasını `sqv` ile yapıp **SHA1 imzaları reddediyor**
# (2026-02-01'den beri). Microsoft'un depo anahtarı SHA1 kullandığı için
# packages.microsoft.com trixie üzerinde HİÇ kurulamıyor:
#
#   Signing key on BC5286...29CF is not bound: No binding signature
#   because: SHA1 is not considered secure since 2026-02-01
#   E: The repository '.../prod bookworm' is not signed.
#
# `python_base`i bookworm'a çekmek ÇÖZÜM DEĞİL: o imaj prod'a gidiyor ve gece
# veri hattını koşturuyor — MSSQL yüzünden prod'un taban dağıtımı geriye
# çekilemez. Bu yüzden OS ayrımı burada, yalnızca bu araç konteynerinde.
#
# KABUL EDİLEN BEDEL: aktarım konteyneri bookworm, analiz konteyneri trixie.
# Sayısal sonuç etkilenmez (ikisinde de aynı pandas/numpy tekerlekleri kurulu);
# aktarım zaten yalnızca MSSQL'den okuyup MySQL'e yazıyor, hesap yapmıyor.
FROM python:3.12-slim-bookworm AS python_mssql

WORKDIR /app

# `python_base`den türemediği için onun katmanları burada TEKRARLANIYOR
# (tzdata: TZ ortam değişkeninin işe yaraması için zoneinfo gerekli).
#
# cron EKLENDİ (2026-12-19, kullanıcı kararı: gece aktarımı PROD SUNUCUDA koşacak).
# Dev'de de imajda duruyor ama BAŞLAMIYOR — compose.override.yaml `command: sleep
# infinity` veriyor, yani yerelde kazara gece aktarımı tetiklenmez. Tek imaj, iki
# davranış; farkı komut belirliyor.
RUN apt-get update \
	&& apt-get install -y --no-install-recommends tzdata cron \
	&& rm -rf /var/lib/apt/lists/*

# Microsoft ODBC deposu. `packages-microsoft-prod.deb` hem depo tanımını hem GPG
# anahtarını kuruyor — anahtarı elle dearmor etmekten daha az kırılgan.
# ACCEPT_EULA msodbcsql18 için ZORUNLU; olmadan apt etkileşimli soruda takılır.
RUN set -eux; \
	apt-get update; \
	apt-get install -y --no-install-recommends ca-certificates curl gnupg; \
	curl -fsSL -o /tmp/packages-microsoft-prod.deb \
		"https://packages.microsoft.com/config/debian/12/packages-microsoft-prod.deb"; \
	dpkg -i /tmp/packages-microsoft-prod.deb; \
	rm -f /tmp/packages-microsoft-prod.deb; \
	apt-get update; \
	ACCEPT_EULA=Y apt-get install -y --no-install-recommends msodbcsql18 mssql-tools18 unixodbc; \
	apt-get purge -y --auto-remove curl gnupg; \
	rm -rf /var/lib/apt/lists/*

# `sqlcmd`/`bcp` yolu (tools18 kendi dizinine kuruluyor, PATH'e girmiyor).
ENV PATH="/opt/mssql-tools18/bin:${PATH}"

# İKİ requirements: ortak analiz bağımlılıkları (`python_base` ile AYNI dosya,
# sürümler ayrışmasın diye) + yalnızca buraya ait pyodbc. pyodbc'nin ayrı dosyada
# olmasının sebebi: `requirements.txt`e eklenirse `python_base` de kurar ve prod
# imajına sızar — orada libodbc yok, ImportError ile gece işleri düşer.
COPY python/requirements.txt python/requirements-mssql.txt ./
RUN pip install --no-cache-dir -r requirements.txt -r requirements-mssql.txt

COPY python/ ./

COPY --chmod=600 docker/aktarim/crontab              /etc/cron.d/tez-proje-aktarim
COPY --chmod=755 docker/aktarim/docker-entrypoint.sh /usr/local/bin/docker-entrypoint

# /etc/cron.d dosyaları kullanıcı alanı ister; crontab'a root olarak yükle
# (`python_base`deki aynı adım).
RUN crontab /etc/cron.d/tez-proje-aktarim

ENTRYPOINT ["docker-entrypoint"]
# PROD'DA cron (compose.prod.yaml bunu kullanır), DEV'de `sleep infinity`
# (compose.override.yaml ezer) — yerelde gece aktarımı kazara koşmasın diye.
CMD ["cron"]

# ---------------------------------------------------------------------------
# nginx
# ---------------------------------------------------------------------------
FROM nginx:1.27-alpine AS nginx_base
COPY docker/nginx/default.conf /etc/nginx/conf.d/default.conf

# Prod: statik dosyalar için public/ dizinini imaja koy
FROM nginx_base AS nginx_prod
COPY --from=php_prod /app/public /app/public
