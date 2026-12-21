<?php
if (!defined('WP_UNINSTALL_PLUGIN')) exit;
// Deliberately retain CRM records, encryption-dependent settings and previous connector options.
// Owner must arrange a reviewed data erasure separately; never drop website data on uninstall.
