<?php
/* GET / PATCH / DELETE /api/submissions — solo admin (vedi server/core.php) */
require __DIR__ . '/../../server/bootstrap.php';

SitePloy\run('SitePloy\handle_submissions');
