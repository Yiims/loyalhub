<?php

if (!function_exists('customer_active')) {
    function customer_active($path)
    {
        return request()->is($path) ? 'active' : '';
    }
}
