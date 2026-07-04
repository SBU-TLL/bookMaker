# syntax=docker/dockerfile:1
###############################################################################
# Production image — bookMaker (multi-"book" interactive viewer)
#
# Serves the book launcher (root index.html) + each book dir
# (IntroToECGInterpretation[_public], PHY132 - Week 1/2,
# BiophysicalAgentsInPhysicalTherapy, BookTemplate, blankBook) which share the
# engine in sourceFiles/. Each book's index.php bootstraps that engine.
#
# Tech stack : legacy PHP with short-open tags + a Slim 2 REST API (per book,
#              under sourceFiles/api/) + jQuery/HTML/CSS. No database.
#   !! PHP 7.4 is REQUIRED (Slim 2.x + short tags) and is END-OF-LIFE (no
#      upstream security fixes). This image pins php:7.4-apache for parity with
#      the running app; the real remediation for Azure is to upgrade Slim and
#      move to a supported PHP. Flagged, not changed here.
#
# Web server : Apache so (a) the per-dir .htaccess (Slim rewrite, Shibboleth
#              <IfModule mod_shib> guards, DirectoryIndex index.php first) are
#              honored, and (b) we can Alias the app's hardcoded production
#              asset paths (/resize, /bookMaker) — Alias is server-context only.
#
# Authentication: Shibboleth SSO (mod_shib) OR LTI launch. Shibboleth is
#   enforced at the ingress / reverse proxy (Ansible-managed); the .htaccess
#   `<IfModule mod_shib>` blocks are inert without mod_shib, so the proxy is the
#   gate and supplies $_SERVER mail/cn/sn/... The DDEV dev-auth mock lives under
#   .ddev/ and is NOT in this image (.dockerignore). No secrets are baked in;
#   the app has no API keys and no database (see .env.production.example).
#
# Runs non-root (www-data) on unprivileged port 8080.
###############################################################################
FROM php:7.4-apache

# --- Apache modules the app's .htaccess needs (rewrite for the Slim API,
#     headers for parity) ---
RUN set -eux; \
    a2enmod rewrite headers

# --- Legacy code uses PHP short-open tags (<? ... ?> and <?= ) ---
RUN set -eux; \
    printf 'short_open_tag = On\n' > /usr/local/etc/php/conf.d/zzz-app.ini

# --- Run as a non-root user on an unprivileged port (8080) ---
RUN set -eux; \
    sed -ri 's/^Listen 80$/Listen 8080/' /etc/apache2/ports.conf; \
    sed -ri 's/:80>/:8080>/' /etc/apache2/sites-available/000-default.conf

# --- Security hardening (suppress server tokens/signature, TRACE, ETag) ---
RUN set -eux; \
    { \
      echo 'ServerTokens Prod'; \
      echo 'ServerSignature Off'; \
      echo 'TraceEnable Off'; \
      echo 'FileETag None'; \
    } > /etc/apache2/conf-available/zzz-hardening.conf; \
    a2enconf zzz-hardening

# --- Resolve the app's hardcoded production-absolute asset paths to their
#     in-repo locations (same mapping used in DDEV). sourceFiles/index.php emits
#     <script src="/resize/resize.js"> (defines resizeWindow(), called by the
#     viewer) and /bookMaker/icon/* . On a dedicated subdomain those would 404
#     without these aliases. Alias is server-context only, so it goes here. ---
RUN set -eux; \
    { \
      echo 'Alias /resize /var/www/html/viewerFiles/js'; \
      echo 'Alias /bookMaker /var/www/html'; \
    } > /etc/apache2/conf-available/zzz-aliases.conf; \
    a2enconf zzz-aliases

# --- Docroot policy: parse .htaccess (AllowOverride All), no dir listing,
#     log to stdout/stderr for container log capture ---
RUN set -eux; \
    { \
      echo '<Directory /var/www/html>'; \
      echo '    Options -Indexes +FollowSymLinks'; \
      echo '    AllowOverride All'; \
      echo '    Require all granted'; \
      echo '</Directory>'; \
      echo 'ErrorLog /dev/stderr'; \
      echo 'CustomLog /dev/stdout combined'; \
    } > /etc/apache2/conf-available/zzz-docroot.conf; \
    a2enconf zzz-docroot

# --- Application code. .dockerignore excludes .ddev/, .git/, .env*, Dockerfile,
#     the legacy sourceFiles_old / dated engine copies, logs and OS junk. ---
COPY --chown=www-data:www-data . /var/www/html/

# --- Permissions: read-only app tree owned by www-data; make the runtime dirs
#     Apache needs writable by the non-root user so it can start ---
RUN set -eux; \
    find /var/www/html -type d -exec chmod 0755 {} +; \
    find /var/www/html -type f -exec chmod 0644 {} +; \
    chown -R www-data:www-data /var/run/apache2 /var/log/apache2 /var/lock; \
    chmod -R g=u /var/run/apache2 /var/log/apache2 /var/lock

USER www-data
EXPOSE 8080

# php:apache base CMD = apache2-foreground
