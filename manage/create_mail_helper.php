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
   1) Generate Username based on email_type
------------------------------------------------------- */
    $emailType = trim($app['email_type'] ?? '');

    if ($emailType === 'Designation Based') {

        $officialEmail = trim($app['official_email1'] ?? '');

        if (empty($officialEmail) || !filter_var($officialEmail, FILTER_VALIDATE_EMAIL)) {
            return [
                'success' => false,
                'message' => 'Designation based email selected but official_email1 is missing or invalid'
            ];
        }
        $username = strtolower(explode('@', $officialEmail)[0]);

    } else {
 
        $username = strtolower($app['first_name'] . "." . $app['last_name']);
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
        $app['dob'] ?? null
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
    'created_email' => $result['email'],
    'uid'           => $result['uid'],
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

function generateStrongPassword(string $firstName, ?string $dob): string
{
    
    $firstName = preg_replace('/\s+/', '', $firstName);

    $dobPart = '0000'; 

    if (!empty($dob)) {
        
        $parts = explode('-', $dob);

        if (count($parts) === 3) {
            $day   = $parts[2];
            $month = $parts[1];

            if (ctype_digit($day) && ctype_digit($month)) {
                $dobPart = $day . $month; 
            }
        }
    }

    return $firstName . '@' . $dobPart;
}



// error_log("TEST USER {$username} PASSWORD: " . $userData['password']);
