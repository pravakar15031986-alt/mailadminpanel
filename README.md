# mail-admin-panel
0. Project Setup
   # git clone https://gitlab.secuodsoft.com/root/mail-admin-panel.git
   # cd mail-admin-panel
   # git fetch origin pravash-development (stable and latest development Branch)
   # git checkout pravash-development 
1. Install composer (Required for PHP Mailer)

   # sudo composer install

2. Check your php version (php -v) and accordingly install php-ldap and php-imap  and restart the service 
   # sudo apt install php8.1-ldap -y
   # sudo systemctl restart php8.1-fpm
   # sudo apt install php8.1-imap -y
   # sudo systemctl restart php8.1-fpm

3. Create a DB and it's DBUser using following commands
   # mysql -u root -p 
   # > password: USE_ROOT_PASSWORD
```
   > CREATE DATABASE admindb CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
   > CREATE USER 'admindb_user'@'%' IDENTIFIED BY 'cntx@123';
   > GRANT ALL PRIVILEGES ON admindb.* TO 'admindb_user'@'%';
   > FLUSH PRIVILEGES;
```


3. Create the env file by copying the common/env.sample file
   # cp common/env.sample common/.env

4. Update Credentials / Configuration in the .env File 
   # vi common/.env

5. Migrate the DB Tables
   # php common/all_script.php
6. Sync LDAP Users
   # php sync_ldap.php
7. Sync IMAP Quota For Users
   # php sync_imap_quota.php




