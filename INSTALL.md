# Installation Guide - LBAW Development Environment

This guide will help you install all required software to develop your LBAW project.

The Laravel application runs locally using PHP. PostgreSQL and pgAdmin run in Docker containers. You should not install PostgreSQL or pgAdmin directly on your computer.

## Required Software

You need to install four main components:

1. **Git** - Version control system used to manage the project source code
2. **PHP** - The programming language used by Laravel
3. **Composer** - PHP dependency manager
4. **Docker** - Container platform used to run PostgreSQL and pgAdmin

---

## Installation by Operating System

Choose your operating system:

- [Windows](#windows-installation)
- [macOS](#macos-installation)
- [Linux (Ubuntu/Debian)](#linux-installation)

---

## Windows Installation

#### Step 1: Install Git

1. Download and install Git from [git-scm.com](https://git-scm.com).
2. Use the default installation options.
3. Verify the installation:
    ```cmd
    git --version
    ```

#### Step 2: Install PHP

1. Download PHP for Windows from [windows.php.net/download](https://windows.php.net/download/)
    - Choose the **latest version available**
    - Select the **x64 Non-Thread Safe** zip file

2. Extract the zip file to `C:\php` (create this folder if it doesn't exist)

3. Add PHP to your PATH:
    - Open **System Properties** → **Environment Variables**
    - Under **System variables**, find `Path` and click **Edit**
    - Click **New** and add: `C:\php`
    - Click **OK** on all windows

4. Configure PHP:
    - Navigate to `C:\php`
    - Copy `php.ini-development` and rename it to `php.ini`
    - Open `php.ini` in a text editor
    - Find and uncomment the following extensions (remove the `;` at the start):
        ```ini
        extension=curl
        extension=fileinfo
        extension=mbstring
        extension=openssl
        extension=pdo_pgsql
        extension=pgsql
        ```

5. Verify installation:

    ```cmd
    php -v
    php -m
    ```

    Verify that PHP runs correctly and that the expected version is displayed.

    Verify that the required extensions, including mbstring, openssl, pdo_pgsql, pgsql, curl, fileinfo, dom, and xml, are available.

> **Note**: If you get an error about missing DLL files (like `VCRUNTIME140.dll`), you may need to install the [Visual C++ Redistributable](https://learn.microsoft.com/en-us/cpp/windows/latest-supported-vc-redist).

#### Step 3: Install Composer

1. Download Composer installer from [getcomposer.org/download](https://getcomposer.org/download/)
    - Use the **Composer-Setup.exe** for Windows

2. Run the installer
    - It should automatically detect your PHP installation
    - Use default settings and complete the installation

3. Verify installation:
    ```cmd
    composer --version
    ```
    Verify that Composer runs correctly and that the expected version is displayed.

#### Step 4: Install Docker Desktop

1. Download **Docker Desktop for Windows** from [docker.com/products/docker-desktop](https://www.docker.com/products/docker-desktop/)

2. Run the installer
    - Use default settings
    - Restart your computer if required

3. Start Docker Desktop from the Start menu

4. Verify installation:
    ```cmd
    docker --version
    docker compose version
    ```

---

## macOS Installation

#### Step 1: Install Homebrew (if not already installed)

Open Terminal and run:

```bash
/bin/bash -c "$(curl -fsSL https://raw.githubusercontent.com/Homebrew/install/HEAD/install.sh)"
```

Follow the on-screen instructions.

#### Step 2: Install Git, PHP and Composer

```bash
brew install git php composer
```

#### Step 3: Verify installations

```bash
git --version
php -v
composer --version

# Check if PostgreSQL extension is available
php -m | grep pgsql
```

You should see:

- The installed Git version
- The installed PHP version
- The installed Composer version
- `pgsql` and `pdo_pgsql` in the extensions list

#### Step 4: Install Docker Desktop

1. Download **Docker Desktop for Mac** from [docker.com/products/docker-desktop](https://www.docker.com/products/docker-desktop/)
    - Choose the version for your Mac (Apple silicon or Intel)

2. Open the `.dmg` file and drag Docker to Applications

3. Launch Docker from Applications

4. Verify installation:
    ```bash
    docker --version
    docker compose version
    ```

---

## Linux Installation

### Ubuntu / Debian

#### Step 1: Update package list

```bash
sudo apt update
```

#### Step 2: Install Git, PHP and required extensions

```bash
# Install Git, PHP and required extensions
sudo apt install -y git php php-cli php-mbstring php-xml \
                     php-pgsql php-curl php-zip php-gd \
                     php-intl php-bcmath unzip
```

#### Step 3: Install Composer

```bash
sudo apt install -y composer
```

#### Step 4: Verify installations

```bash
git --version
php -v
composer --version
```

#### Step 5: Install Docker

Install **Docker Engine** following the official instructions for your distribution:

- [Ubuntu](https://docs.docker.com/engine/install/ubuntu/)
- [Debian](https://docs.docker.com/engine/install/debian/)

Make sure that the **Docker Compose plugin** is also installed.

After installing Docker, add your user to the `docker` group to run Docker without `sudo`:

```bash
sudo usermod -aG docker $USER
```

**Important**: Log out and log back in for the group changes to take effect.

Verify Docker installation:

```bash
docker --version
docker compose version
```

---

## Verification Checklist

After installation, verify everything works:

```bash
# Check Git
git --version

# Check PHP
php -v

# Check Composer
composer --version

# Check Docker and Docker Compose
docker --version
docker compose version

# Check required PHP extensions
php -m
```

Verify that the required PHP extensions, including mbstring, openssl, pdo_pgsql, pgsql, curl, fileinfo, dom, and xml, are available.

All commands should run without errors.

---

## Local configuration

For local development, set these values in `.env` as needed.

- Set `APP_URL` to the URL you open in the browser. The example uses `http://localhost:8000`. Steam checks the callback host against this value.
- Registration, password resets and invitations require a working mail transport and access to its inbox. The example expects an SMTP server at `127.0.0.1:2525`. Docker Compose does not start one. Configure `MAIL_HOST`, `MAIL_PORT`, `MAIL_USERNAME` and `MAIL_PASSWORD` for your SMTP server. The app rejects the `log` and `array` mailers.
- For optional Steam imports, set `STEAM_CLIENT_SECRET` to a Steam Web API key and make your CS2 inventory public. Catalogue items need no Steam account.

To run the published image instead, follow [Running with Docker](README.md#running-with-docker). That command uses `http://localhost:8001` and the shared production database.
