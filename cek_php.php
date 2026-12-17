<?php
echo "PHP Apache: " . PHP_VERSION . "<br>";
echo "mbstring: ";
var_dump(extension_loaded('mbstring'));
echo "<br>";
echo function_exists('mb_strlen') ? "mb_strlen tersedia" : "mb_strlen tidak tersedia";
