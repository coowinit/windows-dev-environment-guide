<?php

$product = "Composite Decking";
$price = 120;
$quantity = 2;

$total = $price * $quantity;

$discount = 20;

$finalPrice = $total - $discount;

echo "<h1>Xdebug Test</h1>";

echo "Product: " . $product . "<br>";
echo "Unit Price: " . $price . "<br>";
echo "Quantity: " . $quantity . "<br>";
echo "Total: " . $total . "<br>";
echo "Discount: " . $discount . "<br>";
echo "Final Price: " . $finalPrice . "<br>";

echo "<h2>PHP Debug Test OK</h2>";
