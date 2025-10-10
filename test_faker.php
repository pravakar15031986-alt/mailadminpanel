<?php
require 'vendor/autoload.php';

$faker = Faker\Factory::create();

echo "Name: " . $faker->name() . PHP_EOL;
echo "Email: " . $faker->email() . PHP_EOL;
echo "Address: " . $faker->address() . PHP_EOL;
