# Use Rocky Linux 8 + Apache 2.4 + PHP 7.4 as the base image
FROM rockylinux:8

ARG PHP_VERSION=7.4
ARG COMPOSER_MAJOR=2

# Set environment variable to avoid interactive prompts
ENV LANG=en_US.UTF-8
ENV TZ=America/Phoenix

## Update package lists
RUN dnf -y update && dnf install -y ca-certificates curl gcc autoconf libtool git tzdata unzip vim wget zip bison \
    && dnf clean all
    
# Install EPEL and enable PHP 7.4 AppStream module
RUN dnf -y update && dnf update -y ca-certificates && update-ca-trust force-enable && \
    dnf install -y epel-release && \
    dnf install -y https://rpms.remirepo.net/enterprise/remi-release-8.rpm && \
    dnf module reset -y php && \
    dnf module enable -y php:remi-${PHP_VERSION} && \
    dnf install -y php-pear php-devel libxml2-devel sqlite-devel openssl-devel libcurl-devel \
        bzip2-devel zlib-devel libpng-devel libwebp-devel libjpeg-turbo-devel libmcrypt-devel \
        libtidy-devel libzip-devel && \
    dnf install -y httpd php php-cli php-common \
        php-curl php-gd php-gmp php-intl php-mbstring php-mysqlnd \
        php-opcache php-readline php-tidy php-xdebug php-xml php-zip && \
    dnf clean all

RUN dnf -y install zlib zlib-devel mod_ssl xorg-x11-server-Xvfb

RUN curl -LO https://github.com/wkhtmltopdf/packaging/releases/download/0.12.6-1/wkhtmltox-0.12.6-1.centos8.x86_64.rpm && \
    dnf install -y ./wkhtmltox-0.12.6-1.centos8.x86_64.rpm && \
    rm -f wkhtmltox-0.12.6-1.centos8.x86_64.rpm && \
    dnf clean all


# Symfony likes to have a timezone configured
RUN sed -i 's/;date.timezone =/date.timezone = "America\/Phoenix"/' /etc/php.ini
RUN sed -i 's/upload_max_filesize = 2M/upload_max_filesize = 24M/' /etc/php.ini

# Some of our scripts have short open tags
RUN sed -i "s/short_open_tag = Off/short_open_tag = On/" /etc/php.ini

# Configure Xdebug for step-debugging with PhpStorm
RUN echo "xdebug.mode=debug" >> /etc/php.d/15-xdebug.ini && \
    echo "xdebug.client_host=host.docker.internal" >> /etc/php.d/15-xdebug.ini && \
    echo "xdebug.client_port=9003" >> /etc/php.d/15-xdebug.ini && \
    echo "xdebug.start_with_request=yes" >> /etc/php.d/15-xdebug.ini && \
    echo "xdebug.discover_client_host=false" >> /etc/php.d/15-xdebug.ini && \
    echo "xdebug.log=/tmp/xdebug.log" >> /etc/php.d/15-xdebug.ini && \
    echo "xdebug.log_level=7" >> /etc/php.d/15-xdebug.ini

### Uncomment the following line if you need to use the HTML->PDF features
## RUN dnf install --fix-missing -y wkhtmltopdf

# Install Composer
RUN php -r "copy('https://getcomposer.org/installer', 'composer-setup.php');" && php composer-setup.php --${COMPOSER_MAJOR}
RUN php -r "unlink('composer-setup.php');" && mv composer.phar /usr/local/bin/composer

RUN echo "ServerName mysite.localhost" >> /etc/httpd/conf/httpd.conf
COPY ./mysite.localhost.conf /etc/httpd/conf.d/00-mysite.conf

# Enable mod_rewrite for .htaccess support
RUN sed -i 's/LoadModule rewrite_module/LoadModule rewrite_module/' /etc/httpd/conf.modules.d/00-base.conf

# Configure Apache for prefork MPM and PHP
RUN echo "LoadModule mpm_prefork_module modules/mod_mpm_prefork.so" > /etc/httpd/conf.modules.d/00-mpm.conf 

# Bring in the symfomy console command for easier access
COPY ./symfony-console.sh /bin/symfony-console.sh
RUN sed -i 's/\r$//' /bin/symfony-console.sh && chmod -v +x /bin/symfony-console.sh
#COPY ./symfony-console.sh /bin/symfony-console.sh
#RUN chmod -v +x /bin/symfony-console.sh

# Install OpenSSL
RUN dnf install -y openssl
RUN openssl rand -writerand /root/.rnd
RUN mkdir -p /etc/pki/tls/certs && mkdir -p /etc/pki/tls/private && \
    openssl genrsa -des3 -passout pass:mysite.localhost -out server.pass.key 2048 && \
    openssl rsa -passin pass:mysite.localhost -in server.pass.key -out /etc/pki/tls/private/localhost.key && \
    rm server.pass.key && \
    openssl req -new -key /etc/pki/tls/private/localhost.key -out server.csr \
        -subj "/C=US/ST=Arizona/L=Gilbert/O=OrgName/OU=IT Department/CN=mysite.localhost" && \
    openssl x509 -req -days 365 -in server.csr -signkey /etc/pki/tls/private/localhost.key -out /etc/pki/tls/certs/localhost.crt

# Install Node.js 20 (via NodeSource) for building frontend theme assets
RUN curl -fsSL https://rpm.nodesource.com/setup_20.x | bash - && \
    dnf install -y nodejs && \
    dnf clean all

# Set the working directory to Apache's document root
WORKDIR /var/www/vhosts/mysite.localhost/htdocs

# Set permissions so Apache can serve files properly
RUN chown -R apache:apache /var/www/vhosts/mysite.localhost/htdocs && chmod -R 755 /var/www/vhosts/mysite.localhost/htdocs

RUN mkdir /var/www/vhosts/mysite.localhost/logs
RUN chown -R apache:apache /var/www/vhosts/mysite.localhost/logs && chmod -R 755 /var/www/vhosts/mysite.localhost/logs

RUN mv /etc/httpd/conf.d/welcome.conf /etc/httpd/conf.d/welcome.conf.disabled

# Expose Apache Port
EXPOSE 80
EXPOSE 443


ADD run-httpd.sh /run-httpd.sh
RUN sed -i 's/\r$//' /run-httpd.sh && chmod -v +x /run-httpd.sh
## Simple startup script to avoid some issues observed with container restart
#ADD run-httpd.sh /run-httpd.sh
#RUN chmod -v +x /run-httpd.sh

CMD ["/run-httpd.sh"]
