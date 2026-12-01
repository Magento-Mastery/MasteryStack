server {
    listen 80;
    server_name __DOMAIN__;

    set $php php__PHPV__:9000;
    root /var/www/__PROJECT__;
    index index.php index.html;
    charset utf-8;

    location / {
        try_files $uri $uri/ /index.php?$args;
    }

    location = /favicon.ico { access_log off; log_not_found off; }
    location = /robots.txt  { access_log off; log_not_found off; }

    location ~* /(?:uploads|files)/.*\.php$ { deny all; }
    location ~* ^/wp-content/uploads/.*\.(html|htm|shtml|php|js|swf)$ { deny all; }

    location ~ \.php$ {
        try_files $uri =404;
        fastcgi_pass $php;
        fastcgi_index index.php;
        include fastcgi_params;
        fastcgi_param SCRIPT_FILENAME $realpath_root$fastcgi_script_name;
        fastcgi_param DOCUMENT_ROOT $realpath_root;
        fastcgi_read_timeout __FASTCGI_READ_TIMEOUT__;
        fastcgi_connect_timeout __FASTCGI_CONNECT_TIMEOUT__;
    }

    location ~* \.(js|css|png|jpg|jpeg|gif|ico|svg|webp|woff|woff2|ttf|eot)$ {
        expires max;
        log_not_found off;
        access_log off;
    }

    location ~ /\.(?!well-known).* { deny all; }
    location ~* /(?:\.(?:htaccess|htpasswd|ini|log|sh|sql|conf)|composer\.(json|lock)|package(-lock)?\.json)$ { deny all; }
}
