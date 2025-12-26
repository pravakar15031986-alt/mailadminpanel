# mail-admin-panel

1. Install composer (no need now as composer and php faker vendor is removed)
   #sudo apt install composer -y

   #sudo composer install

2. Check your php version (php -v) and accordingly install php-ldap and php-imap  and restart the service 
   #sudo apt install php8.1-ldap -y
   #sudo systemctl restart php8.1-fpm
   #sudo apt install php8.1-imap -y
   #sudo systemctl restart php8.1-fpm


3. update the env file according to your enviroment 

4. See the sample env file (common/env.sample) and accordingly congif the .env file


5. then create the database and create the table using this url (base_url/mail-admin-panel/common/all_script.php) or in cli (#php common/all_script.php)

6. if you want to add more table or to alter a table update the all_script.php accordingly 

7. for any error check error log (sudo tail -f /var/log/apache2/error.log) (sudo tail -f /var/log/nginix/error.log) 
   error are also displyed in logs section refresh to see the latest logs 

8. to see the existing ldap users run #php ../list_ldap_users.php 

(this is in root directory not inside  any folder)

9. to sync the existing users run -> #php ../sync_ldap.php 

(this is in root directory not inside  any folder)
                            then  -> #php ../sync_imap_quota.php

                            (this is in root directory not inside  any folder)


