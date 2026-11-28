<?php
declare(strict_types=1);
// Dan en ny datanøgle til config.php: php bin/noegle.php
echo base64_encode(random_bytes(SODIUM_CRYPTO_SECRETBOX_KEYBYTES)) . "\n";
