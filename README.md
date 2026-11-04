<p align="center">
  <picture>
    <source media="(prefers-color-scheme: dark)" srcset="assets/logo-full-dark.svg">
    <img src="assets/logo-full.png" alt="OpenFloat" width="480">
  </picture>
</p>

<h3 align="center">An open-source marketplace for Counter-Strike 2 items.</h3>

<p align="center">
  <img src="https://img.shields.io/badge/status-early%20development-orange" alt="Status: early development">
  <a href="LICENSE"><img src="https://img.shields.io/badge/license-MIT-green" alt="License: MIT"></a>
  <a href="https://github.com/getopenfloat/openfloat/stargazers"><img src="https://img.shields.io/github/stars/getopenfloat/openfloat" alt="GitHub stars"></a>
  <br>
  <a href="https://www.php.net/"><img src="https://img.shields.io/badge/PHP-777BB4?logo=php&logoColor=white" alt="PHP"></a>
  <a href="https://laravel.com/"><img src="https://img.shields.io/badge/Laravel-FF2D20?logo=laravel&logoColor=white" alt="Laravel"></a>
  <a href="https://www.postgresql.org/"><img src="https://img.shields.io/badge/PostgreSQL-4169E1?logo=postgresql&logoColor=white" alt="PostgreSQL"></a>
  <a href="https://www.docker.com/"><img src="https://img.shields.io/badge/Docker-2496ED?logo=docker&logoColor=white" alt="Docker"></a>
</p>

<p align="center">Discover, buy, sell and auction CS2 skins on an open-source marketplace.</p>

<p align="center">
  <img src="assets/market-concept.svg" alt="Concept design for the OpenFloat marketplace" width="900">
  <br>
  <em>Early design concept. The marketplace is still in development.</em>
</p>

## Why OpenFloat?

- **Open source:** A marketplace others can learn from and build on.
- **Made for collectors:** Find items by float, paint seed, exterior and more.

## Status

OpenFloat is in early development. The marketplace is not live yet, and these features are planned. Star the repo to follow along.

## Team

Built for LBAW 2026/27 at FEUP and FCUP, University of Porto, by:

- Rodrigo Fernandes Teixeira
- Rodrigo Martins Dias
- Viacheslav-Illia Detsyk
- Pedro Miguel Malhão de Meireles

## Development and deployment

Use `composer install` to install the locked dependencies. Composer targets PHP 8.3, matching the Docker image.

For production, copy `.env.example` to `.env.production`, set `APP_ENV=production`, `APP_DEBUG=false`, and `DB_SCHEMA`, `DB_DATABASE` and `DB_USERNAME` to `lbaw2621`. Fill in the course database host and password. Keep `.env.production` out of Git.

Generate the group's production key once:

```sh
php artisan key:generate --env=production --force
```

Share the production environment securely with the team and keep the same key across deployments. `upload_image.sh` clears local caches before building; the container rebuilds them with the production environment.

## License

[MIT](LICENSE)
