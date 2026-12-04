# Docker DNS, so nginx still starts if a php container is stopped
resolver 127.0.0.11 valid=10s ipv6=off;

# Defaults
client_max_body_size __NGINX_CLIENT_MAX_BODY_SIZE__;
fastcgi_read_timeout __NGINX_FASTCGI_READ_TIMEOUT__;
fastcgi_connect_timeout __NGINX_FASTCGI_CONNECT_TIMEOUT__;
server_tokens off;

# Default dashboard for localhost. Named site vhosts still match their own domains first.
server {
    listen 80;
    server_name localhost 127.0.0.1;

    set $php dashboard:9000;
    root /var/www-dashboard;
    index index.php index.html;
    charset utf-8;

    location / {
        try_files $uri $uri/ /index.php?$query_string;
    }

    location ~ \.php$ {
        try_files $uri =404;
        fastcgi_pass $php;
        fastcgi_index index.php;
        include fastcgi_params;
        fastcgi_param SCRIPT_FILENAME $realpath_root$fastcgi_script_name;
        fastcgi_param DOCUMENT_ROOT $realpath_root;
        fastcgi_read_timeout __NGINX_FASTCGI_READ_TIMEOUT__;
        fastcgi_connect_timeout __NGINX_FASTCGI_CONNECT_TIMEOUT__;
    }

    location ~ /\.(?!well-known).* { deny all; }
}

# Reject any other host that does not match the dashboard or a site vhost.
server {
    listen 80 default_server;
    server_name _;
    return 404;
}
