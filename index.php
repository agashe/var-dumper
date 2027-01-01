<?php

require 'vendor/autoload.php';

class User
{
    public ?Department $department = null;
}

class Department
{
    public ?User $manager = null;
}


// d($user, $department);

$array = [];

$array['self'] = &$array;

d($array);
