<?php
if (function_exists('opcache_reset')) {
    opcache_reset();
    echo "OPcache reset success.";
} else {
    echo "OPcache not enabled.";
}
