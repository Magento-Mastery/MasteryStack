# Docker DNS, so nginx still starts if a php container is stopped
resolver 127.0.0.11 valid=10s ipv6=off;

# Defaults
client_max_body_size __NGINX_CLIENT_MAX_BODY_SIZE__;
fastcgi_read_timeout __NGINX_FASTCGI_READ_TIMEOUT__;
fastcgi_connect_timeout __NGINX_FASTCGI_CONNECT_TIMEOUT__;
server_tokens off;

# Unknown hosts
server {
    listen 80 default_server;
    server_name _;
    return 404;
}
