# Guía de instalación y operación (TDR 5.1.2)

Objetivo: VPS Ubuntu Server 24.04 LTS, 3 GB RAM / 2 vCPU / 75 GB SSD (mínimo TDR 5.1.4). Todos los comandos como `root` salvo indicación.

## 1. Sistema base y endurecimiento
```bash
apt update && apt -y full-upgrade
timedatectl set-timezone America/Lima
adduser deploy && usermod -aG sudo deploy           # acceso SSH solo con llave
# /etc/ssh/sshd_config: PermitRootLogin no · PasswordAuthentication no
systemctl restart ssh
apt -y install ufw fail2ban unattended-upgrades
ufw default deny incoming && ufw allow OpenSSH && ufw allow 'Nginx Full' && ufw enable
dpkg-reconfigure -plow unattended-upgrades          # parches de seguridad automáticos
fallocate -l 2G /swapfile && chmod 600 /swapfile && mkswap /swapfile && swapon /swapfile && echo '/swapfile none swap sw 0 0' >> /etc/fstab
```

## 2. Paquetes
```bash
apt -y install nginx mariadb-server certbot python3-certbot-nginx supervisor git unzip gnupg rclone mailutils \
  php8.3-fpm php8.3-cli php8.3-mysql php8.3-mbstring php8.3-xml php8.3-curl php8.3-zip php8.3-gd php8.3-intl php8.3-bcmath php8.3-opcache
curl -sS https://getcomposer.org/installer | php -- --install-dir=/usr/local/bin --filename=composer
sed -i 's/^expose_php.*/expose_php = Off/' /etc/php/8.3/fpm/php.ini /etc/php/8.3/cli/php.ini
```

## 3. Base de datos
```bash
mariadb-secure-installation                          # quitar usuarios anónimos, BD test, root remoto
cp deploy/mariadb-iestp.cnf /etc/mysql/mariadb.conf.d/60-iestp.cnf && systemctl restart mariadb
DBPASS=$(openssl rand -base64 32)
mariadb -e "CREATE DATABASE iestp CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
  CREATE USER 'iestp'@'localhost' IDENTIFIED BY '$DBPASS';
  GRANT SELECT,INSERT,UPDATE,DELETE,CREATE,ALTER,INDEX,DROP,REFERENCES,LOCK TABLES,TRIGGER,EVENT,SHOW VIEW ON iestp.* TO 'iestp'@'localhost';"
echo "$DBPASS"   # copiar a .env (DB_PASSWORD)
```

## 4. Aplicación
```bash
mkdir -p /var/www/plataforma-iestp && cd /var/www/plataforma-iestp
# Copiar el código (git clone o descomprimir el paquete) en releases/<fecha> y enlazar:
mkdir -p releases shared/storage && unzip /tmp/plataforma-iestp.zip -d releases/v1
ln -sfn releases/v1 current && cd current
composer install --no-dev --optimize-autoloader --no-interaction
cp .env.example .env && nano .env                  # dominio, BD, SMTP
php artisan key:generate
chown -R root:www-data . && chmod 640 .env
chown -R www-data:www-data storage bootstrap/cache
php artisan migrate --force
php artisan db:seed --force                        # roles, 8 IESTP, cuentas iniciales → ANOTAR contraseñas mostradas
php artisan optimize                               # config/route/view cache
```
> Guarde una copia del `APP_KEY` fuera del servidor: sin ella no se pueden descifrar sesiones ni datos cifrados de un backup.

## 5. Nginx, PHP-FPM, TLS
```bash
cp deploy/php-fpm-iestp.conf /etc/php/8.3/fpm/pool.d/iestp.conf && rm /etc/php/8.3/fpm/pool.d/www.conf && systemctl restart php8.3-fpm
sed 's/plataforma.example.edu.pe/<SU-DOMINIO>/g' deploy/nginx-iestp.conf > /etc/nginx/sites-available/iestp
# Primero emitir certificado con un server block HTTP temporal, o:
certbot certonly --nginx -d <SU-DOMINIO> --agree-tos -m <correo-soporte> --no-eff-email
ln -s /etc/nginx/sites-available/iestp /etc/nginx/sites-enabled/ && rm -f /etc/nginx/sites-enabled/default
nginx -t && systemctl reload nginx
systemctl list-timers | grep certbot               # renovación automática
```

## 6. Colas, tareas programadas, backups, vulnerabilidades
```bash
cp deploy/supervisor-iestp.conf /etc/supervisor/conf.d/iestp.conf && supervisorctl reread && supervisorctl update
mkdir -p /etc/iestp && openssl rand -base64 48 > /etc/iestp/backup.pass && chmod 600 /etc/iestp/backup.pass
#   ¡Guardar esa frase en un gestor de secretos de la entidad! Sin ella los backups no se pueden restaurar.
rclone config                                       # remoto externo (S3, Google Drive institucional, etc.) → BACKUP_RCLONE_REMOTE en .env
crontab deploy/crontab                              # editar dominio y correo antes
/var/www/plataforma-iestp/current/scripts/backup.sh # primera ejecución manual
/var/www/plataforma-iestp/current/scripts/security-check.sh https://<SU-DOMINIO>
```
| Tarea | Frecuencia | Retención |
|---|---|---|
| Backup BD + archivos + .env (cifrado AES-256) | Diario 02:15 | 14 diarios · 8 semanales · 12 mensuales + copia externa |
| Escaneo de vulnerabilidades (composer audit, apt, config) | Semanal lunes 06:00 | Correo al soporte |
| Limpieza de tokens móviles vencidos | Diario 03:30 | — |
| Simulacro de restauración en staging | Mensual (manual) | Acta en el informe mensual de soporte |

## 7. Despliegue de nuevas versiones
```bash
cd /var/www/plataforma-iestp && unzip nueva.zip -d releases/v2 && cd releases/v2
cp ../../current/.env . && ln -sfn ../../shared/storage storage   # (si se usa storage compartido)
composer install --no-dev --optimize-autoloader && php artisan migrate --force && php artisan optimize
ln -sfn releases/v2 /var/www/plataforma-iestp/current && systemctl reload php8.3-fpm && supervisorctl restart iestp-queue
```
Rollback: re-apuntar `current` a la versión anterior y recargar PHP-FPM (las migraciones deben ser compatibles hacia atrás).

## 8. Capacidad (TDR 5.1.10)
- 3 104 estudiantes + 254 docentes. Pico realista: matrícula o publicación de notas, ~150–250 usuarios concurrentes, ~10–20 peticiones/s.
- PHP-FPM 14 workers × ~70 MB ≈ 1 GB; MariaDB buffer pool 768 MB; SO + Nginx + OPcache ≈ 600 MB. Cabe en 3 GB con swap de respaldo.
- **Riesgo**: el almacenamiento de 75 GB se consume principalmente por videos del aula virtual. Recomendado: limitar video a 50 MB (configuración IESTP), preferir enlaces a YouTube/Drive institucional para videos largos y monitorear `df -h` (alerta al 80 %). Si se supera, ampliar disco o mover `storage/app/private` a object storage.
- Si el monitoreo muestra CPU >70 % sostenido en periodos de matrícula, escalar a 4 vCPU / 6 GB antes que optimizar prematuramente.

## 9. Monitoreo mínimo recomendado
- Disponibilidad: monitor HTTP externo cada 1 min a `/login` (UptimeRobot u otro) con alerta al equipo de soporte 24x7.
- Logs: `storage/logs/laravel-*.log`, `/var/log/nginx/iestp.*.log`, `/var/log/iestp-backup.log`, `fail2ban-client status`.
- Auditoría funcional: Administración › Auditoría (accesos fallidos, bloqueos, cambios de permisos).

## 10. App móvil
Ver `mobile/README.md`: `flutter build appbundle --release --dart-define=API_BASE_URL=https://<SU-DOMINIO>` y publicación en la cuenta Google Play de la entidad.
