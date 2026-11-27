<?php
//
session_start();

header('Content-Type: text/plain');

if (isset($_SESSION['id']) && isset($_SESSION['username']))
    echo 'yes';
else
    echo 'no';