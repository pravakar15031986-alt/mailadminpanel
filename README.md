# mail-admin-panel

1. Install composer
   #sudo apt install composer -y

   #sudo composer install

2. Check your php version (php -v) and accordingly install php-ldap and php-imap  and restart the service 
   #sudo apt install php8.1-ldap -y
   #sudo systemctl restart php8.1-fpm
   #sudo apt install php8.1-imap -y
   #sudo systemctl restart php8.1-fpm


3. update the env file according to your enviroment 

4. update the file common/include/db.php according to your requirement 
     
    #private string $db_host = "localhost";
    #private string $db_user = "dbuser";
    #private string $db_pass = "Ben10@123";
    #private string $db_name = "mail_srv_db";
    #private int $db_port = 3306;


5. then create the database and create the table using this url (base_url/mail-admin-panel/common/all_script.php) or in cli (#php common/all_script.php)

6. if you want to add more table or to alter a table update the all_script.php accordingly 

7. for any error check error log (sudo tail -f /var/log/apache2/error.log)

8. to see the existing ldap users run #php list_ldap_users.php

9. to sync the existing users run -> #php sync_ldap.php 
                            then  -> #php sync_imap_quota.php


