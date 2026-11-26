<?php

if (!defined('ABSPATH')) {
    exit;
}

class BPF_Deactivator
{
    public static function deactivate()
    {
        BPF_Reconciler::unschedule();

        flush_rewrite_rules();
    }
}