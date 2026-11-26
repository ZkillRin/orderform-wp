<?php

if (!defined('ABSPATH')) {
    exit;
}

class BPF_Activator
{
    public static function activate()
    {
        BPF_Database::install();

        BPF_Public::register_rewrite_rules();

        flush_rewrite_rules();

        BPF_Reconciler::schedule();
    }
}