<p align="center">
  <picture>
    <source media="(prefers-color-scheme: dark)" srcset="assets/logo-full-dark.png">
    <img src="assets/logo-full.png" alt="OpenFloat" width="400">
  </picture>
</p>

<h3 align="center">An open-source marketplace for Counter-Strike 2 items.</h3>

<p align="center">
  <img src="https://img.shields.io/badge/status-in%20development-orange" alt="Status: in development">
  <a href="LICENSE"><img src="https://img.shields.io/badge/license-MIT-green" alt="License: MIT"></a>
  <a href="https://github.com/getopenfloat/openfloat"><img src="https://img.shields.io/github/stars/getopenfloat/openfloat" alt="GitHub stars"></a>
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
  <em>Early design concept of the marketplace.</em>
</p>

## Why OpenFloat?

- **Open source:** A marketplace others can learn from and build on.
- **Made for collectors:** Find items by float, paint seed, exterior and more.

## Status

OpenFloat is in active development. It is not a live marketplace: trading uses test credit and no real money. Development continues as an open-source project. Star the repo to follow along.

Features:

- **Market:** full-text search, filters by float, paint seed, exterior and more, live listing updates and price history.
- **Trading:** auctions with deadline extensions and automatic bids, fixed-price sales and a test credit wallet with a PDF statement.
- **Inventory:** add items from the CS2 catalogue or import them from Steam, and list them for sale. Listings show stickers and charms.
- **Account:** follows, live notifications, seller ratings, and trade history with statistics.
- **Moderation:** an admin area for users, listings, rating comments and reports.

## Running with Docker

The image is published in the GitLab Container Registry and uses the production database:

```bash
docker run -d --name lbaw2621 -p 8001:80 gitlab.up.pt:5050/lbaw/lbaw2627/lbaw2621
```

- App: http://localhost:8001
- Admin area: http://localhost:8001/admin/login

## Demo accounts

All demo accounts use the password `openfloat`.

| Role          | Email                                  |
| ------------- | -------------------------------------- |
| Administrator | rodrigo.dias+admin@openfloat.rocks     |
| Administrator | slavik+admin@openfloat.rocks           |
| Administrator | rodrigo.teixeira+admin@openfloat.rocks |
| Administrator | pedro.meireles+admin@openfloat.rocks   |
| User          | rodrigo.dias@openfloat.rocks           |
| User          | slavik@openfloat.rocks                 |
| User          | rodrigo.teixeira@openfloat.rocks       |
| User          | pedro.meireles@openfloat.rocks         |
| Blocked user  | dustyspray@openfloat.rocks             |

Administrators sign in at `/admin/login`. Users sign in at `/login`.

## Team

Built for LBAW 2026/27 at FEUP and FCUP, University of Porto, by:

- Rodrigo Fernandes Teixeira
- Rodrigo Martins Dias
- Viacheslav-Illia Detsyk
- Pedro Miguel Malhão de Meireles

## License

[MIT](LICENSE)
