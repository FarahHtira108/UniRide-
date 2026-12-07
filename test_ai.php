<?php

require 'services/AIService.php';

$ai = new AIService();

$description = $ai->genererDescription(
    'Tunis',
    'ESPRIT',
    '2026-12-14'
);

echo $description;
