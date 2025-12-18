<?php

require_once(__DIR__ . "/../common/include/db.php");
require_once(__DIR__ . "/UserService.php");


/**
 * Create mail account using the SAME logic as users.php::createUser()
 */
/**
 * Create mail account using UserService::createUser()
 */
function createMailAccount(Database $db, array $app)
{
    /* -------------------------------------------------------
       1) Generate Unique Username 
    ------------------------------------------------------- */
    $baseUsername = strtolower($app['first_name'] . "." . $app['last_name']);
    $username = $baseUsername;
    $count = 1;

    while (ldap_user_exists($username) || db_user_exists($username)) {
        $username = $baseUsername . $count++;
    }

    /* -------------------------------------------------------
       2) Prepare data EXACTLY as createUser() expects
    ------------------------------------------------------- */
    $userData = [
        'givenName' => $app['first_name'],
        'surname'   => $app['last_name'],
        'cname'     => $app['common_name'],
        'userid'    => $username,
        'desig'     => $app['designation'] ?? '',
        'o'         => $app['department_name'] ?? '',
        'mnumber'   => $app['mobile'] ?? '',
        // 'password'  => generateStrongPassword()
        'password'  => generateStrongPassword(
        $app['first_name'],
        $app['mobile'] ?? ''
    )

    ];

    /* -------------------------------------------------------
       3) Call SERVICE 
    ------------------------------------------------------- */
    $result = createUser($userData, null, null, $db);

    if (empty($result['success'])) {
        return [
            'success' => false,
            'message' => $result['message'] ?? 'User creation failed'
        ];
    }

    /* -------------------------------------------------------
       4) Return result to controller
    ------------------------------------------------------- */
    return [
    'success'       => true,
    'created_email' => $username . getEnvValue("DOMAIN"),
    'uid'           => $username,
    'password'      => $result['password'] ?? null  
];

}


/**
 * Generate strong password
 */
// function generateStrongPassword()
// {
//     return bin2hex(random_bytes(4)) . 'A1!';
// }

function generateStrongPassword(string $firstName, string $mobile): string
{
    // Normalize first name (remove spaces, lowercase optional)
    $firstName = preg_replace('/\s+/', '', $firstName);

    // Extract last 4 digits of mobile safely
    $last4 = substr(preg_replace('/\D/', '', $mobile), -4);

    return $firstName . '@' . $last4;
}


// error_log("TEST USER {$username} PASSWORD: " . $userData['password']);
