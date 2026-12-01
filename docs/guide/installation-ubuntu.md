# Installation Guide (Ubuntu)

## Requirements

- Ubuntu 22.04+ (or compatible Linux)
- Docker Engine + Docker Compose v2 (`docker compose`)
- Git
- `sudo` access for `/etc/hosts` site entries
- Free ports as configured in `.env` (default HTTP 80)

## Install Docker

Follow official Docker Engine docs for Ubuntu: https://docs.docker.com/engine/install/ubuntu/

Verify:

```bash
docker --version
docker compose version
docker info
```

## Install MasteryStack

```bash
git clone https://github.com/magento-mastery/masterystack.git
cd masterystack
./masterystack install
./masterystack start
```

`install` checks dependencies, creates `.env` from `.env.example` if missing, and builds core images.

## Optional: make CLI global

```bash
sudo ln -s "$PWD/masterystack" /usr/local/bin/masterystack
```

## First checks

```bash
./masterystack validate
./masterystack status
```

Open:
- Mailpit: http://localhost:8025
- phpMyAdmin: http://localhost:8080
- Portainer: https://localhost:9443

## Update

```bash
git pull
./masterystack install
./masterystack start
```
