<?php
require_once __DIR__ . '/BaseController.php';

class ProgramController extends BaseController {
    public function __construct() {
        parent::__construct('tblprogram');
    }
}
