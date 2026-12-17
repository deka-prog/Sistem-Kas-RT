<?php

namespace App\Support;

class SpreadsheetXml
{
    public static function cell(string $value, string $type = 'String'): string
    {
        $value = preg_match('/^[\s]*[=+\-@]/u', $value) ? "'".$value : $value;
        $escaped = htmlspecialchars($value, ENT_XML1 | ENT_QUOTES, 'UTF-8');

        return '<Cell><Data ss:Type="'.$type.'">'.$escaped.'</Data></Cell>';
    }
}
