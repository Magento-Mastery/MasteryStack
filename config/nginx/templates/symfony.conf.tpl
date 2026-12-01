server {
    listen 80;
    server_name __DOMAIN__;

    set $php php__PHPV__:9000;
    root /var/www/__PROJECT__/public;
    index index.php;
    charset utf-8;

    location / {
        try_files $uri /index.php$is_args$args;
    }

    location ~ ^/index\.php(/|$) {
        fastcgi_pass $php;
        fastcgi_split_path_info ^(.+\.php)(/.*)$;
        include fastcgi_params;
        fastcgi_param SCRIPT_FILENAME $realpath_root$fastcgi_script_name;
        fastcgi_param DOCUMENT_ROOT $realpath_root;
        fastcgi_read_timeout __FASTCGI_READ_TIMEOUT__;
        fastcgi_connect_timeout __FASTCGI_CONNECT_TIMEOUT__;
        internal;
    }

    location ~ \.php$ { return 404; }

    location = /favicon.ico { access_log off; log_not_found off; }
    location = /robots.txt  { access_log off; log_not_found off; }

    location ~ /\.(?!well-known).* { deny all; }
}
