<?php

foreach (['auth', 'workspace', 'applications', 'loans', 'documents'] as $module) {
    require __DIR__ . '/'.$module.'.php';
}
