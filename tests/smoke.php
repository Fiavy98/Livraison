<?php

// Point d'entrée conservé : les tests utilisent désormais une base temporaire.
passthru('python ' . escapeshellarg(__DIR__ . '/integration.py'), $status);
exit($status);
