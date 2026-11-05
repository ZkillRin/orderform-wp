<?php

if (!defined('ABSPATH')) {
    exit;
}

class BPF_Deactivator
{
    public static function deactivate()
    {
        flush_rewrite_rules();
    }
}
