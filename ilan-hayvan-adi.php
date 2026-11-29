<?php

function ilan_hayvan_adi_gecerli(string $ad): bool
{
    return mb_strlen($ad, "UTF-8") <= 50
        && preg_match('/\A\p{L}[\p{L}\p{M} ]*\z/u', $ad) === 1;
}
