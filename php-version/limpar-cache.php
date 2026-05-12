<?php
if (function_exists('opcache_reset')) {
    opcache_reset();
    echo 'Cache limpo com sucesso.';
} else {
    echo 'OPcache nao esta ativo.';
}
