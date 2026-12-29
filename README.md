# Paw & Shine

Paw & Shine is a Laravel pet grooming booking application. Customers can manage their profiles and pets, browse grooming services and book appointments. Administrators manage the studio's bookings, customers and services.

## Run a fresh clone on Windows

You need Git, Composer 2, PHP 8.2 or newer with the PDO MySQL extension, and MySQL or MariaDB. The steps below use XAMPP and PowerShell.

### 1. Clone the project and prepare the environment

```powershell
git clone https://github.com/Denn03/paw-and-shine.git
cd paw-and-shine
Copy-Item .env.example .env
composer install
php artisan key:generate
```

Run these commands from the folder containing `artisan`. Keep `.env` on your machine. Laravel stores the generated application key and your database credentials there.

### 2. Create the database

Start **MySQL** and **Apache** in the XAMPP Control Panel so you can open [phpMyAdmin](http://localhost/phpmyadmin/). Open the **Databases** tab and create an empty database named `paw_shine_demo_v2` with the `utf8mb4_unicode_ci` collation.

### 3. Configure the database connection

Open `.env` in the project folder and edit the existing database variables. These values assume the default XAMPP port and a local `root` account with a blank password. Use your own credentials and port if your setup differs.

```dotenv
APP_URL=http://127.0.0.1:8000
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=paw_shine_demo_v2
DB_USERNAME=root
DB_PASSWORD=
```

### 4. Run the migrations and seed the services

```powershell
php artisan migrate --seed
php artisan migrate:status
```

Laravel creates the tables from the files in `database/migrations`. The included seeder adds seven sample grooming services. Check that the migrations show **Ran**. A fresh clone needs an empty database and these migrations to build its schema. No SQL export is required.

### 5. Create an administrator account

```powershell
php artisan paw:create-admin
```

Enter a name, an unused email address and a password of at least 12 characters, then confirm the password. The terminal hides what you type in the password prompts. Use this email and password to sign in as an administrator. The website's **Register** form creates customer accounts.

### 6. Start the app

```powershell
php artisan serve --host=127.0.0.1 --port=8000
```

Leave PowerShell running and open [Paw & Shine](http://127.0.0.1:8000). For the admin demo, open [Log in](http://127.0.0.1:8000/login) and sign in with the administrator account you created.




