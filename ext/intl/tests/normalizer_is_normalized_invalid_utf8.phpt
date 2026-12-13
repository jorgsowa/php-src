--TEST--
normalizer_is_normalized() with invalid UTF-8
--EXTENSIONS--
intl
--FILE--
<?php
$strings = [
    "\xFF",
    "abc\x80",
    "caf\xC3",
    "\xC0\xAF",
    "\xED\xA0\x80",
    "\xF4\x90\x80\x80",
    "\u{E9}\xFF",
    "\u{FFFF}\u{10FFFF}",
    "e\u{301}",
];

foreach ($strings as $s) {
    foreach ([Normalizer::FORM_C, Normalizer::FORM_D, Normalizer::FORM_KC_CF] as $form) {
        $result = normalizer_is_normalized($s, $form);
        printf("%s %d: %s %d %s\n", bin2hex($s), $form, var_export($result, true), intl_get_error_code(), intl_get_error_message());
    }
}

try {
    normalizer_is_normalized("\u{E9}", 99);
} catch (ValueError $e) {
    echo $e::class, ': ', $e->getMessage(), "\n";
}
?>
--EXPECT--
ff 16: false 10 normalizer_is_normalized(): Error converting string to UTF-16.: U_INVALID_CHAR_FOUND
ff 4: false 10 normalizer_is_normalized(): Error converting string to UTF-16.: U_INVALID_CHAR_FOUND
ff 48: false 10 normalizer_is_normalized(): Error converting string to UTF-16.: U_INVALID_CHAR_FOUND
61626380 16: false 10 normalizer_is_normalized(): Error converting string to UTF-16.: U_INVALID_CHAR_FOUND
61626380 4: false 10 normalizer_is_normalized(): Error converting string to UTF-16.: U_INVALID_CHAR_FOUND
61626380 48: false 10 normalizer_is_normalized(): Error converting string to UTF-16.: U_INVALID_CHAR_FOUND
636166c3 16: false 10 normalizer_is_normalized(): Error converting string to UTF-16.: U_INVALID_CHAR_FOUND
636166c3 4: false 10 normalizer_is_normalized(): Error converting string to UTF-16.: U_INVALID_CHAR_FOUND
636166c3 48: false 10 normalizer_is_normalized(): Error converting string to UTF-16.: U_INVALID_CHAR_FOUND
c0af 16: false 10 normalizer_is_normalized(): Error converting string to UTF-16.: U_INVALID_CHAR_FOUND
c0af 4: false 10 normalizer_is_normalized(): Error converting string to UTF-16.: U_INVALID_CHAR_FOUND
c0af 48: false 10 normalizer_is_normalized(): Error converting string to UTF-16.: U_INVALID_CHAR_FOUND
eda080 16: false 10 normalizer_is_normalized(): Error converting string to UTF-16.: U_INVALID_CHAR_FOUND
eda080 4: false 10 normalizer_is_normalized(): Error converting string to UTF-16.: U_INVALID_CHAR_FOUND
eda080 48: false 10 normalizer_is_normalized(): Error converting string to UTF-16.: U_INVALID_CHAR_FOUND
f4908080 16: false 10 normalizer_is_normalized(): Error converting string to UTF-16.: U_INVALID_CHAR_FOUND
f4908080 4: false 10 normalizer_is_normalized(): Error converting string to UTF-16.: U_INVALID_CHAR_FOUND
f4908080 48: false 10 normalizer_is_normalized(): Error converting string to UTF-16.: U_INVALID_CHAR_FOUND
c3a9ff 16: false 10 normalizer_is_normalized(): Error converting string to UTF-16.: U_INVALID_CHAR_FOUND
c3a9ff 4: false 10 normalizer_is_normalized(): Error converting string to UTF-16.: U_INVALID_CHAR_FOUND
c3a9ff 48: false 10 normalizer_is_normalized(): Error converting string to UTF-16.: U_INVALID_CHAR_FOUND
efbfbff48fbfbf 16: true 0 U_ZERO_ERROR
efbfbff48fbfbf 4: true 0 U_ZERO_ERROR
efbfbff48fbfbf 48: true 0 U_ZERO_ERROR
65cc81 16: false 0 U_ZERO_ERROR
65cc81 4: true 0 U_ZERO_ERROR
65cc81 48: false 0 U_ZERO_ERROR
ValueError: normalizer_is_normalized(): Argument #2 ($form) must be a valid normalization form
