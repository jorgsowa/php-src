--TEST--
BcMath\Number construct from small and power-of-ten integers
--EXTENSIONS--
bcmath
--FILE--
<?php
use BcMath\Number;

foreach ([0, 1, -1, 9, 10, -10, 99999999, 100000000, -100000000, 2147483647, -2147483647 - 1] as $int) {
    echo new Number($int), "\n";
}
var_dump((string) new Number(PHP_INT_MAX) === (string) PHP_INT_MAX);
var_dump((string) new Number(PHP_INT_MIN) === (string) PHP_INT_MIN);
echo new Number('0.5') + 99999999, "\n";
?>
--EXPECT--
0
1
-1
9
10
-10
99999999
100000000
-100000000
2147483647
-2147483648
bool(true)
bool(true)
99999999.5
