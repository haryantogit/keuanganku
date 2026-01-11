<?php

if (!function_exists('formatRupiah')) {
    function formatRupiah($value): string
    {
        return 'Rp ' . number_format($value, 0, ',', '.');
    }
}

if (!function_exists('getBulanTahun')) {
    function getBulanTahun(\Carbon\Carbon $date): string
    {
        return $date->format('Y-m');
    }
}
