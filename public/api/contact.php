<?php
/* POST /api/contact — la logica è in server/core.php (fuori da public_html) */
require __DIR__ . '/../../server/bootstrap.php';

SitePloy\run('SitePloy\handle_contact');
