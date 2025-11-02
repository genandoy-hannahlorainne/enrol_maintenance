<?php
require_once __DIR__ . '/BaseController.php';

class StudentController extends BaseController {
    public function __construct() {
        parent::__construct('tblstudent');
    }
}
